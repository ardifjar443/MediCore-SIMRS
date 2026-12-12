<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClinicalNursingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_assigned_nurse_can_read_only_their_active_encounters_and_clinical_history(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $nurse = $this->userWithRole('Nurse');
        $otherNurse = $this->userWithRole('Nurse');
        $clinic = $this->clinic();
        $assigned = $this->registerEncounter($staff, $clinic, $nurse->id);
        $unassigned = $this->registerEncounter($staff, $clinic, $otherNurse->id);

        $this->actingAs($nurse)
            ->getJson('/api/v1/encounters')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assigned->id)
            ->assertJsonMissingPath('data.0.patient.national_id');

        $this->getJson("/api/v1/encounters/{$assigned->id}")->assertOk();
        $this->getJson("/api/v1/encounters/{$unassigned->id}")->assertForbidden();
        $this->getJson("/api/v1/encounters/{$assigned->id}/vital-signs")->assertOk();
        $this->getJson("/api/v1/encounters/{$assigned->id}/nursing-notes")->assertOk();
        $this->get("/encounters/{$assigned->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Encounters/Show')
                ->where('canReadVitals', true)
                ->where('canReadNursingNotes', true)
                ->where('canRecordVitals', true)
                ->where('canRecordNursingNotes', true));
        $this->get("/encounters/{$unassigned->id}")->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $nurse->id,
            'module' => 'encounter',
            'action' => 'vital_signs.read',
            'entity_id' => $assigned->id,
            'new_values' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $nurse->id,
            'module' => 'encounter',
            'action' => 'nursing_notes.read',
            'entity_id' => $assigned->id,
            'new_values' => null,
        ]);
    }

    public function test_nurse_records_vitals_and_notes_and_starts_the_encounter_atomically(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $nurse = $this->userWithRole('Nurse');
        $clinic = $this->clinic();
        $encounter = $this->registerEncounter($staff, $clinic, $nurse->id);

        $this->actingAs($nurse)
            ->postJson("/api/v1/encounters/{$encounter->id}/vital-signs", [
                'systolic_pressure' => '120.00',
                'diastolic_pressure' => '80.00',
                'heart_rate' => '72',
                'body_temperature' => '36.50',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('vital_signs', [
            'encounter_id' => $encounter->id,
            'recorded_by' => $nurse->id,
            'systolic_pressure' => 120,
            'diastolic_pressure' => 80,
        ]);
        $this->assertSame('EXAMINING', $encounter->fresh()->status);
        $this->assertNotNull($encounter->fresh()->started_at);

        $noteText = 'Catatan sintetis untuk pengujian workflow.';
        $this->postJson("/api/v1/encounters/{$encounter->id}/nursing-notes", [
            'chief_complaint' => 'Keluhan sintetis',
            'nursing_note' => $noteText,
        ])->assertCreated()
            ->assertJsonPath('data.nursing_note', $noteText);

        $this->assertDatabaseHas('nursing_notes', [
            'encounter_id' => $encounter->id,
            'recorded_by' => $nurse->id,
            'nursing_note' => $noteText,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $nurse->id,
            'module' => 'encounter',
            'action' => 'vital_signs.created',
            'new_values' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $nurse->id,
            'module' => 'encounter',
            'action' => 'nursing_notes.created',
            'new_values' => null,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'user_id' => $nurse->id,
            'new_values' => json_encode(['nursing_note' => $noteText]),
        ]);
    }

    public function test_invalid_vital_values_and_empty_nursing_notes_are_rejected(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $nurse = $this->userWithRole('Nurse');
        $encounter = $this->registerEncounter($staff, $this->clinic(), $nurse->id);

        $this->actingAs($nurse)
            ->postJson("/api/v1/encounters/{$encounter->id}/vital-signs", [
                'heart_rate' => -1,
                'oxygen_saturation' => 1000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['heart_rate', 'oxygen_saturation']);

        $this->postJson("/api/v1/encounters/{$encounter->id}/vital-signs", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['systolic_pressure']);

        $this->postJson("/api/v1/encounters/{$encounter->id}/nursing-notes", [
            'nursing_note' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['nursing_note']);

        $this->assertDatabaseCount('vital_signs', 0);
        $this->assertDatabaseCount('nursing_notes', 0);
        $this->assertSame('REGISTERED', $encounter->fresh()->status);
    }

    public function test_completed_or_unassigned_encounters_cannot_be_read_or_updated_by_nurse(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $nurse = $this->userWithRole('Nurse');
        $clinic = $this->clinic();
        $assigned = $this->registerEncounter($staff, $clinic, $nurse->id);
        $unassigned = $this->registerEncounter($staff, $clinic);

        $this->actingAs($nurse)
            ->postJson("/api/v1/encounters/{$unassigned->id}/nursing-notes", [
                'nursing_note' => 'Tidak boleh tersimpan.',
            ])
            ->assertForbidden();

        $assigned->update(['status' => 'COMPLETED', 'completed_at' => now()]);
        $this->postJson("/api/v1/encounters/{$assigned->id}/vital-signs", [
            'heart_rate' => 72,
        ])->assertStatus(409);
        $this->getJson("/api/v1/encounters/{$assigned->id}/nursing-notes")->assertForbidden();

        $registrationStaff = $this->userWithRole('Registration Staff');
        $this->actingAs($registrationStaff)
            ->getJson('/api/v1/encounters')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.nursing_notes')
            ->assertJsonMissingPath('data.1.vital_signs');
        $this->getJson("/api/v1/encounters/{$unassigned->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.nursing_notes')
            ->assertJsonMissingPath('data.vital_signs');
        $this->get("/encounters/{$unassigned->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Encounters/Show')
                ->where('canReadVitals', false)
                ->where('canReadNursingNotes', false)
                ->where('canRecordVitals', false)
                ->where('canRecordNursingNotes', false));
        $this->getJson("/api/v1/encounters/{$unassigned->id}/vital-signs")
            ->assertForbidden();
        $this->get('/encounters')->assertOk();

        $superAdmin = $this->userWithRole('Super Admin');
        $this->actingAs($superAdmin)
            ->getJson('/api/v1/encounters')
            ->assertForbidden();
    }

    public function test_assigned_doctor_can_read_nursing_notes_but_cannot_create_them(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $nurse = $this->userWithRole('Nurse');
        $doctorUser = $this->userWithRole('Doctor');
        $doctor = Doctor::create(['user_id' => $doctorUser->id, 'is_active' => true]);
        $clinic = $this->clinic();
        $encounter = $this->registerEncounter($staff, $clinic, $nurse->id, $doctor);

        $this->actingAs($nurse)
            ->postJson("/api/v1/encounters/{$encounter->id}/nursing-notes", [
                'nursing_note' => 'Catatan untuk dibaca dokter.',
            ])
            ->assertCreated();

        $this->actingAs($doctorUser)
            ->getJson("/api/v1/encounters/{$encounter->id}/nursing-notes")
            ->assertOk()
            ->assertJsonPath('data.0.nursing_note', 'Catatan untuk dibaca dokter.');

        $this->postJson("/api/v1/encounters/{$encounter->id}/nursing-notes", [
            'nursing_note' => 'Dokter tidak dapat membuat catatan perawat.',
        ])->assertForbidden();
    }

    private function registerEncounter(User $staff, Clinic $clinic, ?int $nurseId = null, ?Doctor $doctor = null): Encounter
    {
        $response = $this->actingAs($staff)->postJson('/api/v1/registrations', [
            'patient_id' => Patient::factory()->create()->id,
            'clinic_id' => $clinic->id,
            'doctor_id' => $doctor?->id,
            'nurse_id' => $nurseId,
            'payment_category' => 'GENERAL',
        ])->assertCreated();

        return Encounter::findOrFail($response->json('data.encounter.id'));
    }

    private function clinic(): Clinic
    {
        return Clinic::create([
            'code' => 'CLINIC-'.fake()->unique()->numerify('####'),
            'name' => 'Poli Simulasi',
            'consultation_fee' => 0,
            'is_active' => true,
        ]);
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
