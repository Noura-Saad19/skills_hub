<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin pages looked up the admin and super admin roles and used the result
 * without checking it, so a database that only ever had the super admin role took
 * the admins page down with "Attempt to read property id on null".
 */
class AdminRoleLookupTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    private function breakTheMailer()
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.encryption' => null,
        ]);
    }

    public function test_the_admins_page_loads_when_the_admin_role_row_is_missing()
    {
        $superadmin = $this->makeUser('superadmin');
        $this->assertSame(['superadmin'], Role::orderBy('id')->pluck('name')->all());

        $this->actingAs($superadmin)->get('/dashboard/admins')->assertOk();

        $this->assertNotNull(Role::where('name', 'admin')->first());
    }

    public function test_creating_an_admin_works_when_the_mail_server_refuses_the_message()
    {
        $this->breakTheMailer();
        $superadmin = $this->makeUser('superadmin');
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        $this->actingAs($superadmin)->post('/dashboard/admins/store', [
            'name' => 'New Admin',
            'email' => 'new.admin@example.test',
            'password' => 'a-long-admin-password',
            'password_confirmation' => 'a-long-admin-password',
            'role_id' => $adminRole->id,
        ])->assertRedirect(url('dashboard/admins'));

        $this->assertDatabaseHas('users', ['email' => 'new.admin@example.test']);
    }

    public function test_promoting_and_demoting_keep_their_role_rows()
    {
        $superadmin = $this->makeUser('superadmin');
        $admin = $this->makeUser('admin');

        $this->actingAs($superadmin)->post('/dashboard/admins/promote/' . $admin->id)->assertRedirect();
        $this->assertSame('superadmin', $admin->fresh()->role->name);

        $this->actingAs($superadmin)->post('/dashboard/admins/demote/' . $admin->id)->assertRedirect();
        $this->assertSame('admin', $admin->fresh()->role->name);
    }
}
