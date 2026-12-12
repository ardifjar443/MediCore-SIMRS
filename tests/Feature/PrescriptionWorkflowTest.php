<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\InventoryStock;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Registration;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrescriptionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_assigned_doctor_can_create_update_and_finalize_audited_prescription(): void
    {
        [$doctor, $encounter] = $this->doctorEncounter();
        $medication = $this->medication('RX-SIM-001', 'Obat resep sintetis');

        $this->actingAs($doctor)
            ->get("/encounters/{$encounter->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Encounters/Show')
                ->where('canReadPrescriptions', true)
                ->where('canCreatePrescription', true));
        $this->get('/prescriptions')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prescriptions/Index')
                ->where('isPharmacist', false));

        $created = $this->actingAs($doctor)
            ->postJson("/api/v1/encounters/{$encounter->id}/prescriptions", [
                'notes' => 'Catatan resep sintetis.',
                'items' => [[
                    'medication_id' => $medication->id,
                    'quantity' => '2.00',
                    'dosage_instruction' => 'Satu tablet',
                    'frequency' => 'Dua kali sehari',
                    'duration_days' => 3,
                ]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.items.0.quantity', '2.00');

        $prescriptionId = $created->json('data.id');
        $this->patchJson("/api/v1/prescriptions/{$prescriptionId}", [
            'notes' => 'Catatan diperbarui.',
        ])->assertOk()
            ->assertJsonPath('data.notes', 'Catatan diperbarui.');

        $this->postJson("/api/v1/prescriptions/{$prescriptionId}/finalize")
            ->assertOk()
            ->assertJsonPath('data.status', 'FINALIZED');
        $this->patchJson("/api/v1/prescriptions/{$prescriptionId}", [
            'notes' => 'Draft tidak boleh diedit setelah finalisasi.',
        ])->assertStatus(409);

        $this->getJson("/api/v1/prescriptions?encounter_id={$encounter->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $prescriptionId);
        $this->getJson("/api/v1/prescriptions/{$prescriptionId}")->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'module' => 'prescription',
            'action' => 'created',
            'entity_id' => $prescriptionId,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'module' => 'prescription',
            'action' => 'finalized',
            'entity_id' => $prescriptionId,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'module' => 'prescription',
            'action' => 'read',
            'entity_id' => $prescriptionId,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'user_id' => $doctor->id,
            'new_values' => json_encode(['notes' => 'Catatan diperbarui.']),
        ]);
    }

    public function test_only_assigned_doctor_can_create_or_read_prescription_and_pharmacist_cannot_read_drafts(): void
    {
        [$doctor, $encounter] = $this->doctorEncounter();
        [$otherDoctor, $otherEncounter] = $this->doctorEncounter();
        $medication = $this->medication('RX-SIM-002', 'Obat akses sintetis');
        $draft = $this->createPrescription($doctor, $encounter, $medication);

        $this->actingAs($otherDoctor)
            ->postJson("/api/v1/encounters/{$encounter->id}/prescriptions", [
                'items' => [['medication_id' => $medication->id, 'quantity' => 1]],
            ])
            ->assertForbidden();
        $this->getJson("/api/v1/prescriptions/{$draft->id}")->assertForbidden();

        $this->actingAs($doctor)
            ->getJson("/api/v1/prescriptions?encounter_id={$otherEncounter->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $pharmacist = $this->userWithRole('Pharmacist');
        $this->actingAs($pharmacist)
            ->getJson('/api/v1/prescriptions')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/prescriptions/{$draft->id}")->assertForbidden();
        $this->get('/prescriptions')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prescriptions/Index')
                ->where('isPharmacist', true));
    }

    public function test_prescription_cancellation_requires_reason_and_keeps_history(): void
    {
        [$doctor, $encounter] = $this->doctorEncounter();
        $medication = $this->medication('RX-SIM-003', 'Obat pembatalan sintetis');
        $prescription = $this->createPrescription($doctor, $encounter, $medication);
        $this->actingAs($doctor)
            ->postJson("/api/v1/prescriptions/{$prescription->id}/finalize")
            ->assertOk();

        $this->postJson("/api/v1/prescriptions/{$prescription->id}/cancel", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->postJson("/api/v1/prescriptions/{$prescription->id}/cancel", [
            'reason' => 'Perubahan instruksi dokter untuk data pengujian.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED')
            ->assertJsonPath('data.cancelled_by', $doctor->name);

        $this->assertDatabaseHas('prescriptions', [
            'id' => $prescription->id,
            'status' => 'CANCELLED',
            'cancelled_by' => $doctor->id,
            'cancellation_reason' => 'Perubahan instruksi dokter untuk data pengujian.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'module' => 'prescription',
            'action' => 'cancelled',
            'entity_id' => $prescription->id,
        ]);
        $this->assertSame(1, $prescription->items()->count());
        $this->postJson("/api/v1/prescriptions/{$prescription->id}/cancel", [
            'reason' => 'Pembatalan ulang.',
        ])->assertStatus(409);
        $this->actingAs($this->userWithRole('Pharmacist'))
            ->getJson('/api/v1/prescriptions')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_dispensing_is_atomic_on_insufficient_stock_and_records_successful_stock_movements(): void
    {
        [$doctor, $encounter] = $this->doctorEncounter();
        $pharmacist = $this->userWithRole('Pharmacist');
        $firstMedication = $this->medication('RX-SIM-004', 'Obat satu sintetis');
        $secondMedication = $this->medication('RX-SIM-005', 'Obat dua sintetis');
        $firstStock = $this->stock($firstMedication, 5);
        $secondStock = $this->stock($secondMedication, 1);
        $prescription = $this->createPrescription($doctor, $encounter, $firstMedication, 2);
        $prescription->items()->create([
            'medication_id' => $secondMedication->id,
            'quantity' => 2,
            'dosage_instruction' => 'Satu kapsul',
        ]);

        $this->actingAs($doctor)
            ->postJson("/api/v1/prescriptions/{$prescription->id}/finalize")
            ->assertOk();

        $this->actingAs($pharmacist)
            ->getJson('/api/v1/prescriptions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'FINALIZED');
        $this->postJson("/api/v1/prescriptions/{$prescription->id}/dispense")
            ->assertStatus(409);

        $this->assertSame('5.00', $firstStock->fresh()->quantity_on_hand);
        $this->assertSame('1.00', $secondStock->fresh()->quantity_on_hand);
        $this->assertSame('FINALIZED', $prescription->fresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);

        $secondStock->update(['quantity_on_hand' => 3]);
        $this->postJson("/api/v1/prescriptions/{$prescription->id}/dispense")
            ->assertOk()
            ->assertJsonPath('data.status', 'DISPENSED');

        $this->assertSame('3.00', $firstStock->fresh()->quantity_on_hand);
        $this->assertSame('1.00', $secondStock->fresh()->quantity_on_hand);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', [
            'prescription_id' => $prescription->id,
            'movement_type' => 'DISPENSE',
            'created_by' => $pharmacist->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pharmacist->id,
            'module' => 'prescription',
            'action' => 'dispensed',
            'entity_id' => $prescription->id,
        ]);
        $this->postJson("/api/v1/prescriptions/{$prescription->id}/dispense")
            ->assertStatus(409);
        $this->actingAs($doctor)->postJson("/api/v1/prescriptions/{$prescription->id}/cancel", [
            'reason' => 'Tidak boleh membatalkan resep yang sudah diserahkan.',
        ])->assertStatus(409);
    }

    public function test_prescription_rejects_inactive_medications_and_completed_encounters(): void
    {
        [$doctor, $encounter] = $this->doctorEncounter();
        $inactive = $this->medication('RX-SIM-006', 'Obat nonaktif sintetis', false);

        $this->actingAs($doctor)
            ->postJson("/api/v1/encounters/{$encounter->id}/prescriptions", [
                'items' => [['medication_id' => $inactive->id, 'quantity' => 1]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $encounter->update(['status' => 'COMPLETED']);
        $active = $this->medication('RX-SIM-007', 'Obat aktif sintetis');
        $this->postJson("/api/v1/encounters/{$encounter->id}/prescriptions", [
            'items' => [['medication_id' => $active->id, 'quantity' => 1]],
        ])->assertStatus(409);

        $this->assertDatabaseCount('prescriptions', 0);
    }

    private function doctorEncounter(): array
    {
        $doctorUser = $this->userWithRole('Doctor');
        $doctor = Doctor::create(['user_id' => $doctorUser->id, 'is_active' => true]);
        $patient = Patient::factory()->create();
        $clinic = Clinic::create([
            'code' => 'CLINIC-'.str_pad((string) $doctor->id, 4, '0', STR_PAD_LEFT),
            'name' => 'Poli simulasi '.$doctor->id,
            'consultation_fee' => 0,
            'is_active' => true,
        ]);
        $registration = Registration::create([
            'patient_id' => $patient->id,
            'registration_number' => 'REG-RX-'.$doctor->id,
            'registration_date' => now()->toDateString(),
            'clinic_id' => $clinic->id,
            'doctor_id' => $doctor->id,
            'payment_category' => 'UMUM',
            'registration_status' => 'REGISTERED',
            'registered_by' => $doctorUser->id,
        ]);
        $encounter = Encounter::create([
            'registration_id' => $registration->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'status' => 'EXAMINING',
            'started_at' => now(),
        ]);

        return [$doctorUser, $encounter];
    }

    private function createPrescription(User $doctor, Encounter $encounter, Medication $medication, int $quantity = 1): Prescription
    {
        $response = $this->actingAs($doctor)->postJson("/api/v1/encounters/{$encounter->id}/prescriptions", [
            'items' => [[
                'medication_id' => $medication->id,
                'quantity' => $quantity,
                'dosage_instruction' => 'Satu tablet',
            ]],
        ]);
        $response->assertCreated();

        return Prescription::findOrFail($response->json('data.id'));
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', $roleName)->value('id'), [
            'created_at' => now(),
        ]);

        return $user;
    }

    private function medication(string $code, string $name, bool $isActive = true): Medication
    {
        return Medication::create([
            'code' => $code,
            'name' => $name,
            'dosage_form' => 'Tablet',
            'unit' => 'tablet',
            'unit_price' => 1000,
            'is_active' => $isActive,
        ]);
    }

    private function stock(Medication $medication, int $quantity): InventoryStock
    {
        return InventoryStock::create([
            'medication_id' => $medication->id,
            'quantity_on_hand' => $quantity,
            'minimum_stock' => 0,
            'updated_at' => now(),
        ]);
    }
}
