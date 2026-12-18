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
            'name' => 'Skills Hub Academy',
            'primary_color' => '#1e5aa8',
            'email' => 'site@example.test',
            'phone' => '',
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
            'name' => 'SkillsHub',
            'primary_color' => 'orange',
        ])->assertSessionHasErrors('primary_color');

        // the row keeps the colour the site shipped with
        $this->assertSame(Site::DEFAULT_COLOR, Setting::first()->primary_color);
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
     */
    public function test_the_reset_names_the_answers_among_the_tables_it_empties(): void
    {
        $tables = (new \ReflectionClassConstant(
            \App\Console\Commands\ResetDemo::class,
            'TABLES'
        ))->getValue();

        $this->assertContains('message_replies', $tables);
        $this->assertLessThan(
            array_search('messages', $tables, true),
            array_search('message_replies', $tables, true),
            'the answers are emptied before the messages they belong to'
        );
    }
}
