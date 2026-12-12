<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Models\InventoryStock;
use App\Models\Medication;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrescriptionController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Prescription::class);
        $filters = $request->validate([
            'encounter_id' => ['nullable', 'integer', 'exists:encounters,id'],
            'status' => ['nullable', Rule::in(['DRAFT', 'FINALIZED', 'DISPENSED', 'CANCELLED'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $user = $request->user();
        $isPharmacist = $user->hasRole('Pharmacist');
        $doctorId = $isPharmacist ? null : $user->doctorProfile()->where('is_active', true)->value('id');

        $prescriptions = Prescription::query()
            ->with(['encounter.patient:id,medical_record_number,full_name', 'prescribedBy:id,name', 'items.medication:id,code,name,dosage_form,unit'])
            ->when($isPharmacist, fn (Builder $query) => $query->whereIn('status', ['FINALIZED', 'DISPENSED']))
            ->when(! $isPharmacist, fn (Builder $query) => $query->whereHas(
                'encounter',
                fn (Builder $encounters) => $encounters->where('doctor_id', $doctorId),
            ))
            ->when($filters['encounter_id'] ?? null, fn (Builder $query, int $id) => $query->where('encounter_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($prescriptions->items() as $prescription) {
            $auditLogger->record($request, 'prescription', 'read', $prescription);
        }

        return $this->collectionResponse(
            $prescriptions,
            'Daftar resep berhasil diambil.',
            fn (Prescription $prescription) => $this->prescriptionArray($prescription),
        );
    }

    public function store(Request $request, Encounter $encounter, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('createPrescription', $encounter);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.medication_id' => ['required', 'integer', 'distinct', 'exists:medications,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'items.*.dosage_instruction' => ['nullable', 'string', 'max:255'],
            'items.*.frequency' => ['nullable', 'string', 'max:100'],
            'items.*.duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $prescription = DB::transaction(function () use ($validated, $request, $encounter, $auditLogger) {
            $lockedEncounter = Encounter::query()->lockForUpdate()->findOrFail($encounter->id);
            abort_unless($request->user()->can('createPrescription', $lockedEncounter), 403);
            abort_if($lockedEncounter->status === 'COMPLETED', 409, 'Encounter sudah selesai.');
            $this->ensureActiveMedications(collect($validated['items'])->pluck('medication_id')->all());

            $prescription = $lockedEncounter->prescriptions()->create([
                'prescription_number' => 'RX-'.Str::upper((string) Str::ulid()),
                'status' => 'DRAFT',
                'notes' => $validated['notes'] ?? null,
                'prescribed_by' => $request->user()->id,
            ]);
            $prescription->items()->createMany($validated['items']);
            $auditLogger->record(
                $request,
                'prescription',
                'created',
                $prescription,
                null,
                ['encounter_id' => $lockedEncounter->id, 'status' => 'DRAFT'],
            );

            return $prescription->load($this->prescriptionRelations());
        });

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil disimpan sebagai draft.',
            'data' => $this->prescriptionArray($prescription),
            'meta' => null,
        ], 201);
    }

    public function show(Request $request, Prescription $prescription, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $prescription);
        $auditLogger->record($request, 'prescription', 'read', $prescription);
        $prescription->load($this->prescriptionRelations());

        return response()->json([
            'success' => true,
            'message' => 'Detail resep berhasil diambil.',
            'data' => $this->prescriptionArray($prescription),
            'meta' => null,
        ]);
    }

    public function update(Request $request, Prescription $prescription, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('update', $prescription);
        $validated = $request->validate([
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'items' => ['sometimes', 'array', 'min:1', 'max:100'],
            'items.*.medication_id' => ['required_with:items', 'integer', 'distinct', 'exists:medications,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'items.*.dosage_instruction' => ['nullable', 'string', 'max:255'],
            'items.*.frequency' => ['nullable', 'string', 'max:100'],
            'items.*.duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if($validated === [], 422, 'Setidaknya satu data resep harus diperbarui.');

        $prescription = DB::transaction(function () use ($validated, $request, $prescription, $auditLogger) {
            $locked = Prescription::query()->lockForUpdate()->findOrFail($prescription->id);
            $this->authorize('update', $locked);
            abort_if($locked->status !== 'DRAFT', 409, 'Hanya resep draft yang dapat diperbarui.');

            if (array_key_exists('items', $validated)) {
                $this->ensureActiveMedications(collect($validated['items'])->pluck('medication_id')->all());
                $locked->items()->delete();
                $locked->items()->createMany($validated['items']);
            }

            if (array_key_exists('notes', $validated)) {
                $locked->update(['notes' => $validated['notes']]);
            }

            $auditLogger->record(
                $request,
                'prescription',
                'updated',
                $locked,
                ['status' => 'DRAFT'],
                ['status' => 'DRAFT', 'items_changed' => array_key_exists('items', $validated)],
            );

            return $locked->refresh()->load($this->prescriptionRelations());
        });

        return response()->json([
            'success' => true,
            'message' => 'Draft resep berhasil diperbarui.',
            'data' => $this->prescriptionArray($prescription),
            'meta' => null,
        ]);
    }

    public function finalize(Request $request, Prescription $prescription, AuditLogger $auditLogger): JsonResponse
    {
        $prescription = DB::transaction(function () use ($request, $prescription, $auditLogger) {
            $locked = Prescription::query()->lockForUpdate()->findOrFail($prescription->id);
            $this->authorize('finalize', $locked);
            abort_if($locked->status !== 'DRAFT', 409, 'Hanya resep draft yang dapat difinalisasi.');
            abort_if(! $locked->items()->exists(), 422, 'Resep harus memiliki minimal satu item obat.');

            $medicationIds = $locked->items()->pluck('medication_id')->all();
            $this->ensureActiveMedications($medicationIds);
            $locked->update(['status' => 'FINALIZED', 'finalized_at' => now()]);
            $auditLogger->record(
                $request,
                'prescription',
                'finalized',
                $locked,
                ['status' => 'DRAFT'],
                ['status' => 'FINALIZED'],
            );

            return $locked->refresh()->load($this->prescriptionRelations());
        });

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil difinalisasi.',
            'data' => $this->prescriptionArray($prescription),
            'meta' => null,
        ]);
    }

    public function cancel(Request $request, Prescription $prescription, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('cancel', $prescription);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $prescription = DB::transaction(function () use ($validated, $request, $prescription, $auditLogger) {
            $locked = Prescription::query()->lockForUpdate()->findOrFail($prescription->id);
            $this->authorize('cancel', $locked);
            abort_if($locked->status !== 'FINALIZED', 409, 'Hanya resep finalized yang belum didispensing dapat dibatalkan.');
            $locked->update([
                'status' => 'CANCELLED',
                'cancelled_at' => now(),
                'cancelled_by' => $request->user()->id,
                'cancellation_reason' => $validated['reason'],
            ]);
            $auditLogger->record(
                $request,
                'prescription',
                'cancelled',
                $locked,
                ['status' => 'FINALIZED'],
                ['status' => 'CANCELLED'],
            );

            return $locked->refresh()->load($this->prescriptionRelations());
        });

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil dibatalkan.',
            'data' => $this->prescriptionArray($prescription),
            'meta' => null,
        ]);
    }

    public function dispense(Request $request, Prescription $prescription, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('dispense', $prescription);
        $prescription = DB::transaction(function () use ($request, $prescription, $auditLogger) {
            $locked = Prescription::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($prescription->id);
            $this->authorize('dispense', $locked);
            abort_if($locked->status !== 'FINALIZED', 409, 'Hanya resep finalized yang dapat didispensing.');
            abort_if($locked->items->isEmpty(), 422, 'Resep tidak memiliki item obat.');

            $medicationIds = $locked->items->pluck('medication_id')->sort()->values();
            $stocks = InventoryStock::query()
                ->whereIn('medication_id', $medicationIds)
                ->orderBy('medication_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('medication_id');

            foreach ($locked->items as $item) {
                $stock = $stocks->get($item->medication_id);
                abort_if($stock === null, 409, 'Saldo stok obat tidak tersedia.');
                $updated = DB::table('inventory_stocks')
                    ->where('id', $stock->id)
                    ->where('quantity_on_hand', '>=', $item->quantity)
                    ->decrement('quantity_on_hand', $item->quantity, ['updated_at' => now()]);

                abort_if($updated !== 1, 409, 'Stok obat tidak mencukupi untuk menyelesaikan dispensing.');
                StockMovement::create([
                    'medication_id' => $item->medication_id,
                    'prescription_id' => $locked->id,
                    'movement_type' => 'DISPENSE',
                    'quantity' => $item->quantity,
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                ]);
            }

            $locked->update(['status' => 'DISPENSED', 'dispensed_at' => now()]);
            $auditLogger->record(
                $request,
                'prescription',
                'dispensed',
                $locked,
                ['status' => 'FINALIZED'],
                ['status' => 'DISPENSED'],
            );

            return $locked->refresh()->load($this->prescriptionRelations());
        });

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil diserahkan dan stok diperbarui.',
            'data' => $this->prescriptionArray($prescription),
            'meta' => null,
        ]);
    }

    private function ensureActiveMedications(array $medicationIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $medicationIds)));
        $medications = Medication::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'is_active']);

        if ($medications->count() !== count($ids) || $medications->contains(fn (Medication $medication) => ! $medication->is_active)) {
            throw ValidationException::withMessages([
                'items' => 'Semua obat pada resep harus tersedia dan berstatus aktif.',
            ]);
        }
    }

    private function prescriptionRelations(): array
    {
        return [
            'encounter.patient:id,medical_record_number,full_name',
            'prescribedBy:id,name',
            'cancelledBy:id,name',
            'items.medication:id,code,name,dosage_form,unit',
        ];
    }

    private function prescriptionArray(Prescription $prescription): array
    {
        return [
            'id' => $prescription->id,
            'prescription_number' => $prescription->prescription_number,
            'status' => $prescription->status,
            'notes' => $prescription->notes,
            'prescribed_by' => $prescription->prescribedBy->name,
            'finalized_at' => $prescription->finalized_at?->toISOString(),
            'dispensed_at' => $prescription->dispensed_at?->toISOString(),
            'cancelled_at' => $prescription->cancelled_at?->toISOString(),
            'cancelled_by' => $prescription->cancelledBy?->name,
            'cancellation_reason' => $prescription->cancellation_reason,
            'encounter' => [
                'id' => $prescription->encounter->id,
                'patient' => [
                    'medical_record_number' => $prescription->encounter->patient->medical_record_number,
                    'full_name' => $prescription->encounter->patient->full_name,
                ],
            ],
            'items' => $prescription->items->map(fn (PrescriptionItem $item) => [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'dosage_instruction' => $item->dosage_instruction,
                'frequency' => $item->frequency,
                'duration_days' => $item->duration_days,
                'notes' => $item->notes,
                'medication' => [
                    'id' => $item->medication->id,
                    'code' => $item->medication->code,
                    'name' => $item->medication->name,
                    'dosage_form' => $item->medication->dosage_form,
                    'unit' => $item->medication->unit,
                ],
            ])->values(),
            'created_at' => $prescription->created_at->toISOString(),
        ];
    }

    private function collectionResponse(LengthAwarePaginator $paginator, string $message, callable $transform): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => collect($paginator->items())->map($transform),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}
