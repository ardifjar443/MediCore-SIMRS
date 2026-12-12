<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    private const AUDITED_FIELDS = [
        'medical_record_number',
        'national_id',
        'full_name',
        'birth_date',
        'gender',
        'phone',
        'address',
    ];

    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Patient::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'medical_record_number' => ['nullable', 'string', 'max:50'],
            'full_name' => ['nullable', 'string', 'max:150'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);
        // shortcut: page size capped at 20 until API-OD-007 sets a maximum.
        $perPage = $filters['per_page'] ?? 20;

        $patients = Patient::query()
            ->select([
                'id',
                'medical_record_number',
                'full_name',
                'birth_date',
                'gender',
                'phone',
                'address',
                'created_at',
                'updated_at',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('medical_record_number', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->when($filters['medical_record_number'] ?? null, fn (Builder $query, string $number) => $query
                ->where('medical_record_number', 'like', "%{$number}%"))
            ->when($filters['full_name'] ?? null, fn (Builder $query, string $name) => $query
                ->where('full_name', 'like', "%{$name}%"))
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        foreach ($patients->items() as $patient) {
            $auditLogger->record($request, 'patient_management', 'read', $patient);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil diambil.',
            'data' => collect($patients->items())->map(fn (Patient $patient) => $this->toArray($patient)),
            'meta' => [
                'current_page' => $patients->currentPage(),
                'per_page' => $patients->perPage(),
                'total' => $patients->total(),
                'last_page' => $patients->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('create', Patient::class);
        $validated = $this->validatedData($request, true);

        $patient = DB::transaction(function () use ($validated, $request, $auditLogger) {
            $patient = Patient::create([
                ...$validated,
                'medical_record_number' => 'TEMP-'.Str::uuid(),
            ]);
            $patient->update([
                'medical_record_number' => 'RM-'.str_pad((string) $patient->id, 6, '0', STR_PAD_LEFT),
            ]);

            $auditLogger->record(
                $request,
                'patient_management',
                'created',
                $patient,
                null,
                $patient->only(self::AUDITED_FIELDS),
            );

            return $patient->refresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil didaftarkan.',
            'data' => $this->toArray($patient),
            'meta' => null,
        ], 201);
    }

    public function show(Request $request, Patient $patient, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $patient);
        $auditLogger->record($request, 'patient_management', 'read', $patient);

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil diambil.',
            'data' => $this->toArray($patient),
            'meta' => null,
        ]);
    }

    public function update(Request $request, Patient $patient, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('update', $patient);
        $validated = $this->validatedData($request);
        $oldValues = $patient->only(array_keys($validated));

        $patient = DB::transaction(function () use ($patient, $validated, $oldValues, $request, $auditLogger) {
            $patient->update($validated);
            $auditLogger->record(
                $request,
                'patient_management',
                'updated',
                $patient,
                $oldValues,
                $patient->only(array_keys($validated)),
            );

            return $patient->refresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil diperbarui.',
            'data' => $this->toArray($patient),
            'meta' => null,
        ]);
    }

    private function validatedData(Request $request, bool $creating = false): array
    {
        $rules = [
            'national_id' => ['sometimes', 'nullable', 'string', 'max:100'],
            'full_name' => ['sometimes', 'required', 'string', 'max:150'],
            'birth_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:20'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];

        if ($creating) {
            $rules['full_name'] = ['required', 'string', 'max:150'];
        }

        $validated = $request->validate($rules);

        if (! $creating && $validated === []) {
            abort(422, 'Setidaknya satu data pasien harus diperbarui.');
        }

        return $validated;
    }

    private function toArray(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'medical_record_number' => $patient->medical_record_number,
            'full_name' => $patient->full_name,
            'birth_date' => $patient->birth_date?->toDateString(),
            'gender' => $patient->gender,
            'phone' => $patient->phone,
            'address' => $patient->address,
            'created_at' => $patient->created_at?->toISOString(),
            'updated_at' => $patient->updated_at?->toISOString(),
        ];
    }
}
