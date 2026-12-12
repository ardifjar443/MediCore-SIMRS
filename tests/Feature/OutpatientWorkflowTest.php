<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OutpatientWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_walk_in_registration_atomically_creates_queue_and_encounter_with_sequential_numbers(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $patient = Patient::factory()->create(['national_id' => 'SYNTHETIC-OP-001']);
        $clinic = $this->clinic();

        $first = $this->actingAs($staff)->postJson('/api/v1/registrations', [
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'payment_category' => 'GENERAL',
        ])->assertCreated()
            ->assertJsonPath('data.registration_status', 'REGISTERED')
            ->assertJsonPath('data.queue.queue_number', '001')
            ->assertJsonPath('data.queue.status', 'WAITING')
            ->assertJsonPath('data.encounter.status', 'REGISTERED')
            ->assertJsonMissingPath('data.patient.national_id');

        DB::table('queue_counters')->update(['last_number' => 0]);
        $this->postJson('/api/v1/registrations', [
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'payment_category' => 'BPJS_SIMULATION',
        ])->assertCreated()->assertJsonPath('data.queue.queue_number', '002');

        $this->assertDatabaseCount('registrations', 2);
        $this->assertDatabaseCount('queues', 2);
        $this->assertDatabaseCount('encounters', 2);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'module' => 'registrations',
            'action' => 'created',
        ]);
        $this->assertSame(1, $first->json('data.id'));
    }

    public function test_confirmed_appointment_check_in_is_atomic_and_cannot_be_repeated(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $patient = Patient::factory()->create();
        $clinic = $this->clinic();

        $appointmentResponse = $this->actingAs($staff)->postJson('/api/v1/appointments', [
            'patient_id' => $patient->id,
            'appointment_date' => today()->addDay()->toDateString(),
            'appointment_time' => '08:30',
            'clinic_id' => $clinic->id,
        ])->assertCreated()->assertJsonPath('data.status', 'PLANNED');
        $appointment = Appointment::findOrFail($appointmentResponse->json('data.id'));

        $this->postJson("/api/v1/appointments/{$appointment->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'CONFIRMED');

        $checkIn = $this->postJson("/api/v1/appointments/{$appointment->id}/check-in", [
            'payment_category' => 'GENERAL',
        ])->assertCreated()
            ->assertJsonPath('data.queue.queue_number', '001');

        $this->assertSame('CHECKED_IN', $appointment->fresh()->status);
        $this->assertDatabaseHas('registrations', [
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
        ]);
        $this->assertDatabaseHas('encounters', [
            'registration_id' => $checkIn->json('data.id'),
            'status' => 'REGISTERED',
        ]);

        $this->postJson("/api/v1/appointments/{$appointment->id}/check-in", [
            'payment_category' => 'GENERAL',
        ])->assertStatus(409);

        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('queues', 1);
        $this->assertDatabaseCount('encounters', 1);
    }

    public function test_queue_lifecycle_audits_transitions_and_rejects_invalid_or_unresolved_actions(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $patient = Patient::factory()->create();
        $clinic = $this->clinic();
        $registrationResponse = $this->actingAs($staff)->postJson('/api/v1/registrations', [
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'payment_category' => 'GENERAL',
        ])->assertCreated();
        $queue = Queue::findOrFail($registrationResponse->json('data.queue.id'));

        $this->postJson("/api/v1/queues/{$queue->id}/call")
            ->assertOk()->assertJsonPath('data.status', 'CALLED');
        $this->postJson("/api/v1/queues/{$queue->id}/serve")
            ->assertOk()->assertJsonPath('data.status', 'SERVED');
        $this->postJson("/api/v1/queues/{$queue->id}/complete")
            ->assertOk()->assertJsonPath('data.status', 'COMPLETED');
        $this->postJson("/api/v1/queues/{$queue->id}/skip")->assertStatus(409);
        $this->postJson("/api/v1/queues/{$queue->id}/mark-no-show")->assertForbidden();
        $this->postJson("/api/v1/queues/{$queue->id}/reactivate")->assertForbidden();

        $this->assertSame('COMPLETED', $queue->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'module' => 'queue',
            'action' => 'completed',
        ]);
    }

    public function test_registration_workflow_is_denied_to_a_doctor_without_registration_staff_role(): void
    {
        $doctor = $this->userWithRole('Doctor');
        $patient = Patient::factory()->create();
        $clinic = $this->clinic();

        $this->actingAs($doctor)->postJson('/api/v1/registrations', [
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'payment_category' => 'GENERAL',
        ])->assertForbidden();

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_doctor_queue_reads_are_limited_to_active_assigned_encounters(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $doctorUser = $this->userWithRole('Doctor');
        $doctor = Doctor::create(['user_id' => $doctorUser->id, 'is_active' => true]);
        $clinic = $this->clinic();
        $assigned = $this->postAsStaff($staff, Patient::factory()->create(), $clinic, $doctor);
        $unassigned = $this->postAsStaff($staff, Patient::factory()->create(), $clinic);

        $this->actingAs($doctorUser)
            ->getJson('/api/v1/queues')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assigned->json('data.queue.id'));
        $this->getJson('/api/v1/queues/'.$assigned->json('data.queue.id'))->assertOk();
        $this->getJson('/api/v1/queues/'.$unassigned->json('data.queue.id'))->assertForbidden();

        $assignedQueue = Queue::findOrFail($assigned->json('data.queue.id'));
        $assignedQueue->registration->encounter->update(['status' => 'COMPLETED']);
        $this->getJson('/api/v1/queues/'.$assignedQueue->id)->assertForbidden();
    }

    public function test_nurse_queue_reads_are_limited_to_active_assigned_encounters(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $nurse = $this->userWithRole('Nurse');
        $clinic = $this->clinic();
        $assigned = $this->postAsStaff($staff, Patient::factory()->create(), $clinic, null, $nurse->id);
        $unassigned = $this->postAsStaff($staff, Patient::factory()->create(), $clinic);

        $this->actingAs($nurse)
            ->getJson('/api/v1/queues')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assigned->json('data.queue.id'));
        $this->getJson('/api/v1/queues/'.$assigned->json('data.queue.id'))->assertOk();
        $this->getJson('/api/v1/queues/'.$unassigned->json('data.queue.id'))->assertForbidden();
    }

    public function test_no_show_policy_for_appointments_remains_denied_by_default(): void
    {
        $staff = $this->userWithRole('Registration Staff');
        $appointment = Appointment::create([
            'patient_id' => Patient::factory()->create()->id,
            'appointment_number' => 'APT-TEST-1',
            'appointment_date' => today(),
            'clinic_id' => $this->clinic()->id,
            'status' => 'CONFIRMED',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->postJson("/api/v1/appointments/{$appointment->id}/mark-no-show")
            ->assertForbidden();

        $this->assertSame('CONFIRMED', $appointment->fresh()->status);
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

    private function postAsStaff(
        User $staff,
        Patient $patient,
        Clinic $clinic,
        ?Doctor $doctor = null,
        ?int $nurseId = null,
    ): TestResponse
    {
        return $this->actingAs($staff)->postJson('/api/v1/registrations', [
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'doctor_id' => $doctor?->id,
            'nurse_id' => $nurseId,
            'payment_category' => 'GENERAL',
        ])->assertCreated();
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
