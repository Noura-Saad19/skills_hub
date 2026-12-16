<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What a signed-in visitor gets when they open the login page, sign out, or
 * follow a link that goes nowhere.
 *
 * The three were one bug in three places. /login sent a signed-in account to
 * /home, a route this app never had, so the page was a 404; that page ran no
 * route middleware, so it could not tell a signed-in visitor from a guest and
 * offered SIGN IN to someone already signed in; and the SIGN OUT item was an
 * anchor to /login that only worked while a script turned it into a form post.
 */
class SignedInNavigationTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_a_signed_in_student_lands_on_the_public_site_not_the_404_page(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student)
            ->get('/login')
            ->assertRedirect('/');
    }

    public function test_a_signed_in_admin_lands_on_the_dashboard(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    public function test_a_superadmin_lands_on_the_dashboard_too(): void
    {
        $this->actingAs($this->makeUser('superadmin'))
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    public function test_the_404_page_knows_a_signed_in_student(): void
    {
        $student = $this->makeUser('student');
        $this->makeSettings();

        $response = $this->actingAs($student)->get('/this-page-does-not-exist');

        $response->assertNotFound();
        // the signed-in menu, not the guest one
        $response->assertSee(url('/profile'), false);
        $response->assertDontSee('href="' . url('/login') . '"', false);
    }

    public function test_the_404_page_still_offers_sign_in_to_a_guest(): void
    {
        $this->makeSettings();

        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('href="' . url('/login') . '"', false);
    }

    public function test_signing_out_is_a_form_and_not_a_link_to_the_login_page(): void
    {
        $student = $this->makeUser('student');
        $this->makeSettings();

        $page = $this->actingAs($student)->get('/')->assertOk();

        $page->assertSee('action="' . url('logout') . '"', false);
        $page->assertDontSee('id="logout-link"', false);
        // the item is not an anchor pointing at /login any more
        $page->assertDontSee('href="' . url('/login') . '"', false);
    }

    public function test_signing_out_ends_the_session(): void
    {
        $student = $this->makeUser('student');
        $this->makeSettings();

        $this->actingAs($student)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/profile')->assertRedirect(url('/login'));
    }

    public function test_an_admin_signs_out_from_the_dashboard_with_the_same_form(): void
    {
        $admin = $this->makeUser('admin');

        $page = $this->actingAs($admin)->get('/dashboard')->assertOk();
        $page->assertSee('action="' . url('logout') . '"', false);
        $page->assertDontSee('logout-link', false);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
