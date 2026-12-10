<?php

namespace Tests\Feature;

use App\Models\Cat;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMutationTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_admin_toggles_from_form_not_a_link(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
        $this->actingAs($this->makeUser('admin'));
        $this->get('/dashboard/categories')->assertOk()
            ->assertSee('method="post" action="'.url('/dashboard/categories/toggle/1').'"', false)
            ->assertSee('name="_token"', false);
        $this->get('/dashboard/categories/toggle/1')->assertStatus(405);
        $this->assertTrue((bool) Cat::findOrFail(1)->active);
        $this->post('/dashboard/categories/toggle/1')->assertRedirect();
        $this->assertFalse((bool) Cat::findOrFail(1)->active);
    }
}
