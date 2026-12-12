<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_registration_staff_can_create_patient_with_generated_record_number(): void
    {
        $user = $this->userWithRole('Registration Staff');

        $response = $this->actingAs($user)->postJson('/api/v1/patients', [
            'full_name' => 'Pasien Simulasi',
            'national_id' => 'SIMULASI-001',
            'birth_date' => '1990-04-20',
            'gender' => 'Perempuan',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.full_name', 'Pasien Simulasi')
            ->assertJsonPath('data.medical_record_number', 'RM-000001')
            ->assertJsonMissingPath('data.national_id');

        $this->assertDatabaseHas('patients', [
            'medical_record_number' => 'RM-000001',
            'full_name' => 'Pasien Simulasi',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'created',
            'module' => 'patient_management',
        ]);

        $this->assertArrayNotHasKey('national_id', AuditLog::firstOrFail()->new_values);
    }

    public function test_registration_staff_patient_read_is_audited_without_disclosing_national_id(): void
    {
        $user = $this->userWithRole('Registration Staff');
        $patient = Patient::factory()->create(['national_id' => 'SIMULASI-002']);

        $this->actingAs($user)
            ->getJson("/api/v1/patients/{$patient->id}")
            ->assertOk()
            ->assertJsonPath('data.medical_record_number', $patient->medical_record_number)
            ->assertJsonMissingPath('data.national_id');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'read',
            'entity_id' => (string) $patient->id,
        ]);
    }

    public function test_patient_access_is_denied_to_a_user_without_registration_permission(): void
    {
        $user = $this->userWithRole('Doctor');

        $this->actingAs($user)
            ->getJson('/api/v1/patients')
            ->assertForbidden();
    }

    public function test_registration_staff_can_open_patient_pages_but_doctor_cannot(): void
    {
        $staff = $this->userWithRole('Registration Staff');

        $this->actingAs($staff)
            ->get('/patients')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Patients/Index'));

        $doctor = $this->userWithRole('Doctor');

        $this->actingAs($doctor)
            ->get('/patients')
            ->assertForbidden();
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
