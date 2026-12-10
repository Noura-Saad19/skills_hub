<?php

namespace Tests\Feature;

use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_every_page_carries_the_headers_that_hold_a_frame_and_a_file_type(): void
    {
        $public = $this->get('/')->assertOk();

        $public->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $public->assertHeader('X-Content-Type-Options', 'nosniff');
        $public->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_the_dashboard_carries_them_too(): void
    {
        // the dashboard is where a framed page would do damage: a signed-in admin
        // clicking a button in a page they cannot see
        $response = $this->actingAs($this->makeUser('admin'))->get('/dashboard')->assertOk();

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_a_rejected_form_carries_them_as_well(): void
    {
        $response = $this->post('/contact/message/send', []);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
