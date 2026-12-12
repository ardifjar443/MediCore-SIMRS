<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OutpatientPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_registration_staff_sees_workflow_navigation_and_only_active_assignment_options(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $clinic = Clinic::create([
            'code' => 'POLI-AKTIF',
            'name' => 'Poli Simulasi Aktif',
            'consultation_fee' => 0,
            'is_active' => true,
        ]);
        Clinic::create([
            'code' => 'POLI-NONAKTIF',
            'name' => 'Poli Simulasi Nonaktif',
            'consultation_fee' => 0,
            'is_active' => false,
        ]);
        $doctorUser = $this->userWithRole('Doctor');
        $doctor = Doctor::create(['user_id' => $doctorUser->id, 'is_active' => true]);
        $this->userWithRole('Nurse');

        $this->actingAs($staff)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('navigation', 6)
                ->where('navigation.5.label', 'Pelayanan klinis')
                ->has('quickActions', 3));

        $this->get('/appointments/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Appointments/Create')
                ->has('clinics', 1)
                ->where('clinics.0.id', $clinic->id)
                ->has('doctors', 1)
                ->where('doctors.0.id', $doctor->id)
                ->has('nurses', 1));

        $this->get('/registrations/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Registrations/Create')
                ->has('clinics', 1));

        $this->get('/queues')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Queues/Index')
                ->where('canManage', true));
    }

    public function test_doctor_only_sees_areas_allowed_by_role_and_context(): void
    {
        $doctor = $this->userWithRole('Doctor');

        $this->actingAs($doctor)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('navigation', 3)
                ->where('navigation.1.href', '/queues')
                ->where('navigation.2.href', '/medications')
                ->has('quickActions', 0));

        $this->get('/queues')->assertOk();
        $this->get('/appointments')->assertForbidden();
        $this->get('/registrations')->assertForbidden();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', $roleName)->value('id'), [
            'created_at' => now(),
        ]);

        return $user;
    }
}
