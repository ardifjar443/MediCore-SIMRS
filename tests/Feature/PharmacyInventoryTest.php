<?php

namespace Tests\Feature;

use App\Models\InventoryStock;
use App\Models\Medication;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pharmacist_can_manage_medications_and_changes_are_audited(): void
    {
        $pharmacist = $this->userWithRole('Pharmacist');

        $this->actingAs($pharmacist)
            ->postJson('/api/v1/medications', [
                'code' => 'MED-SIM-001',
                'name' => 'Obat Simulasi',
                'dosage_form' => 'Tablet',
                'unit' => 'tablet',
                'unit_price' => 1500,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'MED-SIM-001')
            ->assertJsonPath('data.unit_price', 1500);

        $medication = Medication::where('code', 'MED-SIM-001')->firstOrFail();
        $this->assertDatabaseHas('inventory_stocks', [
            'medication_id' => $medication->id,
            'quantity_on_hand' => 0,
            'minimum_stock' => 0,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pharmacist->id,
            'module' => 'medication',
            'action' => 'created',
            'entity_id' => $medication->id,
        ]);

        $this->patchJson("/api/v1/medications/{$medication->id}", [
            'unit_price' => 1750,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.unit_price', 1750)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pharmacist->id,
            'module' => 'medication',
            'action' => 'updated',
            'entity_id' => $medication->id,
        ]);
    }

    public function test_doctor_only_reads_active_medications_without_price_or_inventory_access(): void
    {
        $doctor = $this->userWithRole('Doctor');
        $active = $this->medication('MED-SIM-002', 'Obat Aktif');
        $inactive = $this->medication('MED-SIM-003', 'Obat Nonaktif', false);

        $this->actingAs($doctor)
            ->getJson('/api/v1/medications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonMissingPath('data.0.unit_price');

        $this->getJson("/api/v1/medications/{$inactive->id}")->assertForbidden();
        $this->getJson('/api/v1/inventory/stocks')->assertForbidden();
        $this->getJson('/api/v1/inventory/stock-movements')->assertForbidden();
        $this->postJson('/api/v1/inventory/stock-in', [
            'medication_id' => $active->id,
            'quantity' => 2,
        ])->assertForbidden();
        $this->get('/inventory')->assertForbidden();
    }

    public function test_pharmacist_stock_in_updates_balance_history_and_audit_atomically(): void
    {
        $pharmacist = $this->userWithRole('Pharmacist');
        $medication = $this->medication('MED-SIM-004', 'Obat Stok');
        $stock = InventoryStock::create([
            'medication_id' => $medication->id,
            'quantity_on_hand' => 3,
            'minimum_stock' => 5.5,
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($pharmacist)
            ->postJson('/api/v1/inventory/stock-in', [
                'medication_id' => $medication->id,
                'quantity' => '2.50',
                'reference_number' => 'TERIMA-SIM-001',
                'notes' => 'Data penerimaan sintetis untuk pengujian.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stock.quantity_on_hand', '5.50')
            ->assertJsonPath('data.stock.is_low_stock', true)
            ->assertJsonPath('data.movement.movement_type', 'STOCK_IN')
            ->assertJsonPath('data.movement.reference_number', 'TERIMA-SIM-001');

        $movementId = $response->json('data.movement.id');
        $this->assertSame('5.50', $stock->fresh()->quantity_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'id' => $movementId,
            'medication_id' => $medication->id,
            'movement_type' => 'STOCK_IN',
            'quantity' => 2.5,
            'created_by' => $pharmacist->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pharmacist->id,
            'module' => 'inventory',
            'action' => 'stock_in',
            'entity_id' => $movementId,
        ]);

        $this->getJson('/api/v1/inventory/stocks?low_stock=true')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/inventory/stock-movements')
            ->assertOk()
            ->assertJsonPath('data.0.id', $movementId);
    }

    public function test_balance_at_or_below_minimum_is_flagged_as_low(): void
    {
        $pharmacist = $this->userWithRole('Pharmacist');
        $medication = $this->medication('MED-SIM-006', 'Obat Ambang Nol');
        InventoryStock::create([
            'medication_id' => $medication->id,
            'quantity_on_hand' => 0,
            'minimum_stock' => 0,
            'updated_at' => now(),
        ]);

        $this->actingAs($pharmacist)
            ->getJson('/api/v1/inventory/stocks')
            ->assertOk()
            ->assertJsonPath('data.0.is_low_stock', true);

        $this->getJson('/api/v1/inventory/stocks?low_stock=true')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_invalid_or_overflow_stock_in_does_not_change_stock_or_create_history(): void
    {
        $pharmacist = $this->userWithRole('Pharmacist');
        $medication = $this->medication('MED-SIM-005', 'Obat Batas');
        $stock = InventoryStock::create([
            'medication_id' => $medication->id,
            'quantity_on_hand' => 0,
            'minimum_stock' => 0,
            'updated_at' => now(),
        ]);

        $this->actingAs($pharmacist)
            ->postJson('/api/v1/inventory/stock-in', [
                'medication_id' => $medication->id,
                'quantity' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $stock->update(['quantity_on_hand' => '9999999999.99']);
        $this->postJson('/api/v1/inventory/stock-in', [
            'medication_id' => $medication->id,
            'quantity' => '0.01',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertSame('9999999999.99', $stock->fresh()->quantity_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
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
}
