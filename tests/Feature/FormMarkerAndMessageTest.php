<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The audit pass: a required field has to show the red marker, the marker has to
 * stay off optional fields, the browser's own validation message has to be in the
 * page's language, and a missing page has to land somewhere a person can leave.
 */
class FormMarkerAndMessageTest extends TestCase
{
    use RefreshDatabase, Support;

    private const MARKER = '<span class="text-danger" aria-hidden="true">*</span>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    public function test_registration_marks_its_required_fields_only()
    {
        $response = $this->get('/register');
        $response->assertOk();
        // all four are required in practice: an empty confirmation is rejected too
        $this->assertSame(4, substr_count($response->getContent(), self::MARKER));
        $response->assertSee('<label for="password_confirmation"', false);
    }

    public function test_contact_marks_its_required_fields_and_leaves_subject_alone()
    {
        $response = $this->get('/contact');
        $response->assertOk();
        $this->assertSame(3, substr_count($response->getContent(), self::MARKER));

        $body = $response->getContent();
        $subjectLabel = '<label for="contact-subject"';
        $this->assertStringContainsString($subjectLabel, $body);
        $afterSubject = substr($body, strpos($body, $subjectLabel), 160);
        $this->assertStringNotContainsString(self::MARKER, $afterSubject);
    }

    public function test_login_marks_both_fields_and_ties_the_remember_box_to_its_text()
    {
        $response = $this->get('/login');
        $response->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), self::MARKER));
        $response->assertSee('<input type="checkbox" name="remember" id="remember">', false);
        $response->assertSee('<label for="remember">', false);
    }

    public function test_browser_validation_messages_follow_the_page_language()
    {
        $english = $this->get('/register');
        $english->assertSee('data-msg-required="Please fill out this field."', false);
        $english->assertSee('data-msg-email="Please enter a valid email address."', false);

        $arabic = $this->from('/')->get('/lang/set/ar');
        $arabic->assertRedirect();
        $arabic->assertSessionHas('lang', 'ar');

        $page = $this->get('/register');
        $page->assertSee('data-msg-required="' . __('web.requiredField', [], 'ar') . '"', false);
        $this->assertNotSame('Please fill out this field.', __('web.requiredField', [], 'ar'));
    }

    public function test_a_missing_page_renders_the_site_404_with_a_way_home()
    {
        $response = $this->get('/this-page-does-not-exist');
        $response->assertNotFound();
        $response->assertSee(__('web.notFoundTitle', [], 'en'));
        $response->assertSee('href="' . url('/') . '"', false);
    }

    public function test_the_admin_forms_mark_their_required_fields()
    {
        $admin = $this->makeUser('admin');

        $cats = $this->actingAs($admin)->get('/dashboard/categories');
        $cats->assertOk();
        $this->assertSame(2, substr_count($cats->getContent(), self::MARKER));

        $superadmin = $this->makeUser('superadmin');
        $create = $this->actingAs($superadmin)->get('/dashboard/admins/create');
        $create->assertOk();
        $this->assertSame(4, substr_count($create->getContent(), self::MARKER));
    }
}
