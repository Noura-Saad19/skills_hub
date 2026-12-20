<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Setting;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The dashboard's settings page, and the reset that must not leave answers
 * behind.
 *
 * The page writes one row and every page reads it: the name in the title, the
 * colour in the stylesheet, the marks in the header. What it must never do is
 * accept a colour a browser cannot use, or let a student in.
 */
class AdminSiteSettingsTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_an_admin_saves_the_name_and_colour_and_the_site_uses_them(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'identity',
            'name' => 'Skills Hub Academy',
            'primary_color' => '#1e5aa8',
        ])->assertRedirect('/dashboard/settings');

        $this->assertSame('Skills Hub Academy', Site::name());

        // stored in one case, and written into the page's stylesheet
        $this->assertSame('#1E5AA8', Setting::first()->primary_color);

        $home = $this->get('/')->assertOk();
        $this->assertStringContainsString('Skills Hub Academy', $home->getContent());
        $this->assertStringContainsString('--brand:#1E5AA8', $home->getContent());
    }

    public function test_a_colour_that_is_not_a_hex_value_is_refused(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'identity',
            'name' => 'SkillsHub',
            'primary_color' => 'orange',
        ])->assertSessionHasErrors('primary_color');

        // the row keeps the colour the site shipped with
        $this->assertSame(Site::DEFAULT_COLOR, Setting::first()->primary_color);
    }

    /**
     * The page is two forms, and each one saves its own half.
     *
     * These are the tests for that: a save of one section must write that
     * section's fields and nothing else, a bad value in one section must not
     * stand in the way of the other, and a form must carry only the fields it
     * owns, so a file chosen in one section is never sent again by the other.
     */
    public function test_saving_the_site_details_leaves_the_contact_details_alone(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        Setting::first()->forceFill([
            'email' => 'keep@example.test',
            'phone' => '123',
            'facebook' => 'https://facebook.com/skillshub',
        ])->save();

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'identity',
            'name' => 'Skills Hub Academy',
            'primary_color' => '#1E5AA8',
            // a stale value the browser may still hold: this section does not own it
            'email' => 'someone-else@example.test',
        ])->assertRedirect('/dashboard/settings')
            ->assertSessionHas('settings_saved_section', 'identity');

        $settings = Setting::first();

        $this->assertSame('Skills Hub Academy', $settings->name);
        $this->assertSame('keep@example.test', $settings->email);
        $this->assertSame('123', $settings->phone);
        $this->assertSame('https://facebook.com/skillshub', $settings->facebook);
    }

    public function test_saving_the_contact_details_leaves_the_site_details_alone(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        Setting::first()->forceFill([
            'name' => 'SkillsHub',
            'primary_color' => '#FF6700',
            'logo' => 'kept-logo.png',
        ])->save();

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'contact',
            'email' => 'new@example.test',
            'phone' => '555',
            // none of these belong to this section, and a browser cannot send them
            'name' => 'Not This',
            'primary_color' => '#000000',
            'remove_logo' => '1',
        ])->assertRedirect('/dashboard/settings')
            ->assertSessionHas('settings_saved_section', 'contact');

        $settings = Setting::first();

        $this->assertSame('new@example.test', $settings->email);
        $this->assertSame('555', $settings->phone);
        $this->assertSame('SkillsHub', $settings->name);
        $this->assertSame('#FF6700', $settings->primary_color);
        $this->assertSame('kept-logo.png', $settings->logo, 'a contact save neither replaces nor removes a mark');
    }

    public function test_a_bad_email_does_not_stand_in_the_way_of_the_site_name(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'contact',
            'email' => 'not-an-address',
        ])->assertSessionHasErrors('email')
            ->assertSessionHas('settings_error_section', 'contact');

        $this->assertSame('site@example.test', Setting::first()->email);

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'identity',
            'name' => 'Skills Hub Academy',
            'primary_color' => '#FF6700',
            // the bad address is still in the browser; it is not this section's field
            'email' => 'not-an-address',
        ])->assertRedirect('/dashboard/settings');

        $this->assertSame('Skills Hub Academy', Setting::first()->name);
        $this->assertSame('site@example.test', Setting::first()->email);
    }

    public function test_a_bad_colour_stops_only_its_own_section(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'identity',
            'name' => 'Skills Hub Academy',
            'primary_color' => 'orange',
        ])->assertSessionHasErrors('primary_color')
            ->assertSessionHas('settings_error_section', 'identity');

        $settings = Setting::first();

        $this->assertSame(Site::DEFAULT_COLOR, $settings->primary_color);
        $this->assertNotSame('Skills Hub Academy', $settings->name, 'a section that failed saved nothing');

        // the other section still saves
        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'contact',
            'email' => 'new@example.test',
        ])->assertRedirect('/dashboard/settings');

        $this->assertSame('new@example.test', Setting::first()->email);
    }

    public function test_a_save_that_names_no_section_is_refused(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'section' => 'everything',
            'name' => 'Skills Hub Academy',
        ])->assertNotFound();

        $this->actingAs($admin)->post('/dashboard/settings/update', [
            'name' => 'Skills Hub Academy',
            'primary_color' => '#FF6700',
        ])->assertNotFound();

        $this->assertNotSame('Skills Hub Academy', Setting::first()->name);
    }

    public function test_the_page_is_one_form_per_section_each_with_its_own_button(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $html = $this->actingAs($admin)->get('/dashboard/settings')->assertOk()->getContent();

        preg_match_all('/<form\b[^>]*data-settings-form="(identity|contact)"[^>]*>.*?<\/form>/s', $html, $matches, PREG_SET_ORDER);

        $this->assertCount(2, $matches, 'one form per section');

        $forms = [];

        foreach ($matches as $match) {
            $forms[$match[1]] = $match[0];
        }

        $this->assertArrayHasKey('identity', $forms);
        $this->assertArrayHasKey('contact', $forms);

        foreach ($forms as $section => $form) {
            $this->assertSame(1, substr_count($form, 'name="_token"'), $section.' carries its own token');
            $this->assertSame(1, preg_match_all('/data-settings-submit[\s>]/', $form), $section.' has its own save button');
            $this->assertStringContainsString('name="section" value="'.$section.'"', $form, $section.' says which section it is');
        }

        // the two marks belong to the section that saves them, so the contact form
        // carries no file field and cannot send one
        $this->assertStringContainsString('enctype="multipart/form-data"', $forms['identity']);
        $this->assertStringNotContainsString('enctype="multipart/form-data"', $forms['contact']);
        $this->assertStringContainsString('name="logo"', $forms['identity']);
        $this->assertStringContainsString('name="favicon"', $forms['identity']);
        $this->assertStringNotContainsString('name="logo"', $forms['contact']);
        $this->assertStringNotContainsString('name="favicon"', $forms['contact']);
        $this->assertStringNotContainsString('name="email"', $forms['identity'], 'the site form does not carry a contact field');
        $this->assertStringNotContainsString('name="name"', $forms['contact'], 'the contact form does not carry the site name');
    }

    public function test_a_save_reports_in_its_own_section(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->followingRedirects()->post('/dashboard/settings/update', [
            'section' => 'identity',
            'name' => 'Skills Hub Academy',
            'primary_color' => '#FF6700',
        ])->assertOk();

        $page->assertSee(__('admin.settingsSavedIdentity'));
        $page->assertDontSee(__('admin.settingsSavedContact'));

        // the message sits in the section that was saved, above the other one
        $page->assertSeeInOrder([__('admin.settingsSavedIdentity'), 'data-settings-form="contact"']);
    }

    public function test_a_failed_save_reports_the_section_and_keeps_the_typed_value(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->followingRedirects()->post('/dashboard/settings/update', [
            'section' => 'contact',
            'email' => 'not-an-address',
            'phone' => '555',
        ])->assertOk();

        $page->assertSee(__('admin.settingsSectionError'));
        $page->assertSee('555', false);
        $page->assertDontSee(__('admin.settingsSavedContact'));
    }

    public function test_a_student_cannot_open_the_settings_page(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        // the wrong role gets 404 rather than a "not allowed" page, so nobody can
        // map the dashboard by asking for pages they may not see
        $this->actingAs($student)->get('/dashboard/settings')->assertNotFound();
    }

    public function test_the_demo_reset_empties_the_answers_as_well_as_the_messages(): void
    {
        config(['demo.enabled' => true]);
        Site::flush();

        $message = Message::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Hello',
            'body' => 'A question.',
        ]);

        \App\Models\MessageReply::create([
            'message_id' => $message->id,
            'body' => 'An answer to that question.',
        ]);

        // a notice about that message: it must go with it, or the bell opens a
        // page that no longer exists
        DB::table('notifications')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\\Notifications\\MessageReceived',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => 1,
            'data' => json_encode(['title' => ['en' => 'x', 'ar' => 'x']]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Artisan::call('skills-hub:demo-reset');

        $this->assertSame(0, DB::table('notifications')->count(), 'a notice goes with the content it points at');
        $this->assertSame(0, DB::table('messages')->count());
        $this->assertSame(0, DB::table('message_replies')->count(), 'an answer does not outlive its message');
    }

    /**
     * The reset empties the answers by name, and that is the point: the foreign
     * key would cascade on a database that enforces it, but the command turns the
     * checks off while it runs, so a list that named only the messages left every
     * answer in place. A message id that came round again then inherited them,
     * which is how a visitor read somebody else's answers on their own message.
     *
     * The list lives in App\Support\DemoBaseline now, because the cleanup has to
     * compare against exactly the tables the reset empties.
     */
    public function test_the_reset_names_the_answers_among_the_tables_it_empties(): void
    {
        $tables = \App\Support\DemoBaseline::TABLES;

        $this->assertContains('message_replies', $tables);
        $this->assertLessThan(
            array_search('messages', $tables, true),
            array_search('message_replies', $tables, true),
            'the answers are emptied before the messages they belong to'
        );
    }
}
