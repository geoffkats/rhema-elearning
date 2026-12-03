<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_staff_sign_in_to_their_role_dashboards(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.test']);
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
        $this->assertSame('active', $admin->fresh()->status);
        $staff = User::factory()->create(['email' => 'staff@example.test']);
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();

        $this->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        auth()->logout();

        $this->post(route('login.store'), [
            'email' => 'staff@example.test',
            'password' => 'password',
        ])->assertRedirect(route('staff.dashboard'));
    }

    public function test_all_roles_share_one_login_page_and_legacy_login_urls_redirect_to_it(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Students, staff and administrators use their assigned email and password here.');

        $this->get(route('admin.login'))->assertRedirect(route('login'));
        $this->get(route('staff.login'))->assertRedirect(route('login'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('>Sign in</a>', false)
            ->assertDontSee('Student sign in')
            ->assertDontSee('Staff sign in')
            ->assertDontSee('Admin sign in');
    }

    public function test_staff_cannot_open_administrator_pages(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_each_role_gets_the_workspace_sidebar_for_its_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertSee('Staff accounts')
            ->assertSee('College management');

        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();
        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertSee('Teaching')
            ->assertDontSee('College management');

        $student = User::factory()->create();
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Workspace navigation"', false)
            ->assertSee('My courses');
    }

    public function test_admin_can_create_staff_login_but_staff_cannot(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
        $this->assertSame('active', $admin->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.staff.store'), [
                'name' => 'College Staff',
                'email' => 'college.staff@example.test',
                'password' => 'SecureCampus2026',
                'password_confirmation' => 'SecureCampus2026',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'college.staff@example.test',
            'role' => User::ROLE_STAFF,
            'status' => 'active',
        ]);

        $staff = User::factory()->create();
        $staff->forceFill(['role' => User::ROLE_STAFF])->save();

        $this->actingAs($staff)
            ->post(route('admin.staff.store'), [
                'name' => 'Unauthorized Account',
                'email' => 'unauthorized@example.test',
                'password' => 'SecureCampus2026',
                'password_confirmation' => 'SecureCampus2026',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.test']);
    }

    public function test_public_registration_cannot_assign_an_admin_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Self Registered',
            'email' => 'learner@example.test',
            'password' => 'SecureStudent2026',
            'password_confirmation' => 'SecureStudent2026',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'learner@example.test',
            'role' => User::ROLE_STUDENT,
            'status' => 'active',
        ]);
    }
}
