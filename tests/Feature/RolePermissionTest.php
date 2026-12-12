<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_roles_follow_documented_privilege_boundaries(): void
    {
        $this->seed();

        $superAdmin = Role::where('name', 'Super Admin')->firstOrFail();
        $itAdmin = Role::where('name', 'IT Administrator')->firstOrFail();
        $cashier = Role::where('name', 'Cashier')->firstOrFail();

        $this->assertFalse($superAdmin->permissions()
            ->whereIn('resource', ['patient_data', 'encounter', 'billing', 'payment'])
            ->exists());
        $this->assertFalse($itAdmin->permissions()
            ->whereIn('resource', ['patient_data', 'encounter', 'billing', 'payment'])
            ->exists());
        $this->assertFalse($cashier->permissions()
            ->whereIn('action', ['void', 'refund'])
            ->exists());
        $this->assertTrue($itAdmin->permissions()
            ->where('resource', 'users')
            ->where('action', 'create')
            ->exists());
    }

    public function test_user_permission_checks_follow_assigned_roles(): void
    {
        $this->seed();

        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'Registration Staff')->value('id'), [
            'created_at' => now(),
        ]);

        $this->assertTrue($user->hasRole('Registration Staff'));
        $this->assertTrue($user->hasPermission('patient_data', 'create'));
        $this->assertFalse($user->hasPermission('diagnosis', 'create'));
    }

    public function test_user_policy_only_allows_documented_user_administration(): void
    {
        $this->seed();

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'IT Administrator')->value('id'), [
            'created_at' => now(),
        ]);

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertFalse($admin->can('viewAny', Role::class));
    }
}
