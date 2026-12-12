<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryStock;
use App\Models\Medication;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MedicationController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Medication::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', Rule::in(['true', 'false'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $canManage = $request->user()->hasRole('Pharmacist');

        $medications = Medication::query()
            ->when(! $canManage, fn (Builder $query) => $query->where('is_active', true))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                ->where(fn (Builder $match) => $match
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
            ->when($canManage && isset($filters['active']), fn (Builder $query) => $query
                ->where('is_active', $filters['active'] === 'true'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($medications->items() as $medication) {
            $auditLogger->record($request, 'medication', 'read', $medication);
        }

        return $this->collectionResponse(
            $medications,
            'Daftar obat berhasil diambil.',
            fn (Medication $medication) => $this->medicationArray($medication, $canManage),
        );
    }

    public function store(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('create', Medication::class);
        $validated = $this->validatedMedicationData($request, true);

        $medication = DB::transaction(function () use ($validated, $request, $auditLogger) {
            $medication = Medication::create([
                ...$validated,
                'unit_price' => $validated['unit_price'] ?? 0,
                'is_active' => $validated['is_active'] ?? true,
            ]);
            InventoryStock::create([
                'medication_id' => $medication->id,
                'quantity_on_hand' => 0,
                'minimum_stock' => 0,
                'updated_at' => now(),
            ]);
            $auditLogger->record(
                $request,
                'medication',
                'created',
                $medication,
                null,
                $medication->only(['code', 'name', 'dosage_form', 'unit', 'unit_price', 'is_active']),
            );

            return $medication->refresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Obat berhasil ditambahkan.',
            'data' => $this->medicationArray($medication, true),
            'meta' => null,
        ], 201);
    }

    public function show(Request $request, Medication $medication, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $medication);
        $canViewPrice = $request->user()->hasRole('Pharmacist');
        $auditLogger->record($request, 'medication', 'read', $medication);

        return response()->json([
            'success' => true,
            'message' => 'Data obat berhasil diambil.',
            'data' => $this->medicationArray($medication, $canViewPrice),
            'meta' => null,
        ]);
    }

    public function update(Request $request, Medication $medication, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('update', $medication);
        $validated = $this->validatedMedicationData($request);
        abort_if($validated === [], 422, 'Setidaknya satu data obat harus diperbarui.');
        $oldValues = $medication->only(array_keys($validated));

        $medication = DB::transaction(function () use ($medication, $validated, $oldValues, $request, $auditLogger) {
            $locked = Medication::query()->lockForUpdate()->findOrFail($medication->id);
            $locked->update($validated);
            $auditLogger->record(
                $request,
                'medication',
                'updated',
                $locked,
                $oldValues,
                $locked->only(array_keys($validated)),
            );

            return $locked->refresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Data obat berhasil diperbarui.',
            'data' => $this->medicationArray($medication, true),
            'meta' => null,
        ]);
    }

    public function stocks(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewInventory', Medication::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'low_stock' => ['nullable', Rule::in(['true', 'false'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $stocks = InventoryStock::query()
            ->select('inventory_stocks.*')
            ->selectRaw('quantity_on_hand <= minimum_stock as is_low_stock')
            ->with('medication:id,code,name,dosage_form,unit,is_active')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                ->whereHas('medication', fn (Builder $medications) => $medications
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
            ->when(isset($filters['low_stock']), fn (Builder $query) => $filters['low_stock'] === 'true'
                ? $query->whereColumn('quantity_on_hand', '<=', 'minimum_stock')
                : $query->whereColumn('quantity_on_hand', '>', 'minimum_stock'))
            ->orderBy('medication_id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($stocks->items() as $stock) {
            $auditLogger->record($request, 'inventory', 'read', $stock);
        }

        return $this->collectionResponse($stocks, 'Daftar stok berhasil diambil.', fn (InventoryStock $stock) => $this->stockArray($stock));
    }

    public function stockIn(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('stockIn', Medication::class);
        $validated = $request->validate([
            'medication_id' => ['required', 'integer', 'exists:medications,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        [$stock, $movement] = DB::transaction(function () use ($validated, $request, $auditLogger) {
            $medication = Medication::query()->lockForUpdate()->findOrFail($validated['medication_id']);
            $stock = InventoryStock::query()
                ->where('medication_id', $medication->id)
                ->lockForUpdate()
                ->firstOrFail();
            $oldQuantity = $stock->quantity_on_hand;
            $updated = DB::table('inventory_stocks')
                ->where('id', $stock->id)
                ->whereRaw('quantity_on_hand <= ? - ?', ['9999999999.99', $validated['quantity']])
                ->increment('quantity_on_hand', $validated['quantity'], ['updated_at' => now()]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah stok melebihi kapasitas penyimpanan.',
                ]);
            }

            $stock->refresh();
            $movement = StockMovement::create([
                'medication_id' => $medication->id,
                'movement_type' => 'STOCK_IN',
                'quantity' => $validated['quantity'],
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);
            $auditLogger->record(
                $request,
                'inventory',
                'stock_in',
                $movement,
                ['quantity_on_hand' => $oldQuantity],
                ['quantity_on_hand' => $stock->quantity_on_hand, 'quantity_received' => $movement->quantity],
            );

            return [$stock, $movement];
        });

        $stock->load('medication:id,code,name,dosage_form,unit,is_active');
        $stock->setAttribute('is_low_stock', (bool) DB::table('inventory_stocks')
            ->where('id', $stock->id)
            ->whereRaw('quantity_on_hand <= minimum_stock')
            ->exists());
        $movement->load('medication:id,code,name', 'createdBy:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Penerimaan stok berhasil dicatat.',
            'data' => [
                'stock' => $this->stockArray($stock),
                'movement' => $this->movementArray($movement),
            ],
            'meta' => null,
        ], 201);
    }

    public function stockMovements(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewStockMovements', Medication::class);
        $filters = $request->validate([
            'medication_id' => ['nullable', 'integer', 'exists:medications,id'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $movements = StockMovement::query()
            ->with(['medication:id,code,name,unit', 'createdBy:id,name'])
            ->when($filters['medication_id'] ?? null, fn (Builder $query, int $id) => $query
                ->where('medication_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($movements->items() as $movement) {
            $auditLogger->record($request, 'inventory', 'movement_read', $movement);
        }

        return $this->collectionResponse(
            $movements,
            'Riwayat pergerakan stok berhasil diambil.',
            fn (StockMovement $movement) => $this->movementArray($movement),
        );
    }

    private function validatedMedicationData(Request $request, bool $creating = false): array
    {
        $rules = [
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('medications', 'code')->ignore($request->route('medication'))],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'dosage_form' => ['sometimes', 'nullable', 'string', 'max:50'],
            'unit' => ['sometimes', 'required', 'string', 'max:30'],
            'unit_price' => ['sometimes', 'required', 'integer', 'min:0', 'max:9223372036854775807'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];

        if ($creating) {
            $rules['code'] = ['required', 'string', 'max:50', Rule::unique('medications', 'code')];
            $rules['name'] = ['required', 'string', 'max:150'];
            $rules['unit'] = ['required', 'string', 'max:30'];
        }

        return $request->validate($rules);
    }

    private function medicationArray(Medication $medication, bool $includePrice): array
    {
        return [
            'id' => $medication->id,
            'code' => $medication->code,
            'name' => $medication->name,
            'dosage_form' => $medication->dosage_form,
            'unit' => $medication->unit,
            ...($includePrice ? ['unit_price' => $medication->unit_price] : []),
            'is_active' => $medication->is_active,
        ];
    }

    private function stockArray(InventoryStock $stock): array
    {
        return [
            'id' => $stock->id,
            'quantity_on_hand' => $stock->quantity_on_hand,
            'minimum_stock' => $stock->minimum_stock,
            'is_low_stock' => (bool) $stock->is_low_stock,
            'updated_at' => $stock->updated_at?->toISOString(),
            'medication' => [
                'id' => $stock->medication->id,
                'code' => $stock->medication->code,
                'name' => $stock->medication->name,
                'dosage_form' => $stock->medication->dosage_form,
                'unit' => $stock->medication->unit,
                'is_active' => $stock->medication->is_active,
            ],
        ];
    }

    private function movementArray(StockMovement $movement): array
    {
        return [
            'id' => $movement->id,
            'movement_type' => $movement->movement_type,
            'quantity' => $movement->quantity,
            'reference_number' => $movement->reference_number,
            'notes' => $movement->notes,
            'created_at' => $movement->created_at->toISOString(),
            'created_by' => $movement->createdBy->name,
            'medication' => [
                'id' => $movement->medication->id,
                'code' => $movement->medication->code,
                'name' => $movement->medication->name,
                'unit' => $movement->medication->unit,
            ],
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
