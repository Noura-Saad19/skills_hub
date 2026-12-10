<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One control that cuts off every API token an account holds, from the profile
 * page of a student and of an admin alike.
 */
class ApiTokenRevokeTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_the_student_profile_offers_it_and_says_how_many_are_live(): void
    {
        $student = $this->makeUser('student');
        $student->createToken('phone');
        $student->createToken('laptop');

        $page = $this->actingAs($student)->get('/profile')->assertOk();

        $page->assertSee('action="'.url('profile/tokens/revoke').'"', false);
        $page->assertSee(__('web.apiTokensRevoke'));
        $page->assertSee('2 active tokens');
    }

    public function test_the_admin_profile_offers_the_same_control(): void
    {
        $admin = $this->makeUser('admin');
        $admin->createToken('phone');

        $page = $this->actingAs($admin)->get('/dashboard/profile')->assertOk();

        $page->assertSee('action="'.url('profile/tokens/revoke').'"', false);
        $page->assertSee(__('admin.apiTokensRevoke', [], 'en'));
        $page->assertSee('1 active token');
    }

    public function test_revoking_ends_every_token_of_the_signed_in_account_only(): void
    {
        $student = $this->makeUser('student');
        $other = $this->makeUser('student');

        $student->createToken('phone');
        $student->createToken('laptop');
        $other->createToken('phone');

        $this->actingAs($student)->post('/profile/tokens/revoke')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $student->tokens()->count());
        $this->assertSame(1, $other->tokens()->count(), 'another account keeps its tokens');
    }

    public function test_a_revoked_token_stops_authenticating(): void
    {
        $student = $this->makeUser('student');
        $issued = $student->createToken('phone');

        $this->withHeader('Authorization', 'Bearer '.$issued->plainTextToken)
            ->getJson('/api/exams/show-questions/999999')
            ->assertNotFound();

        $this->actingAs($student)->post('/profile/tokens/revoke')->assertRedirect();

        // actingAs and the resolved guard outlive one request inside a test, so
        // let them go before asking the API whether the token still works
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$issued->plainTextToken)
            ->getJson('/api/exams/show-questions/999999')
            ->assertUnauthorized();
    }

    public function test_revoking_with_nothing_to_revoke_says_so(): void
    {
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/profile/tokens/revoke')
            ->assertRedirect()
            ->assertSessionHas('success', __('web.apiTokensNoneToRevoke'));
    }

    public function test_a_guest_cannot_revoke_anything(): void
    {
        $this->post('/profile/tokens/revoke')->assertRedirect('/login');
    }
}
