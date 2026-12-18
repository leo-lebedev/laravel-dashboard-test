<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        // Remove the seeded admin so tests control the admin count.
        User::where('email', 'admin@example.com')->delete();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_user_without_permission_cannot_view_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('viewer');

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    }

    public function test_admin_can_change_another_users_role(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();
        $target->assignRole('viewer');

        $this->actingAs($admin)
            ->put(route('users.update', $target), ['role' => 'manager'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($target->fresh()->hasRole('manager'));
    }

    public function test_user_cannot_change_own_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('users.update', $admin), ['role' => 'viewer'])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->admin();
        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole('admin');

        // With two admins, demoting one is allowed.
        $this->actingAs($admin)
            ->put(route('users.update', $otherAdmin), ['role' => 'viewer'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($otherAdmin->fresh()->hasRole('viewer'));

        // Now $admin is the only admin left — demoting must fail.
        $manager = User::factory()->create();
        $manager->assignRole('manager');
        $manager->givePermissionTo(['users.view', 'users.edit']);

        $this->actingAs($manager)
            ->put(route('users.update', $admin), ['role' => 'viewer'])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }
}
