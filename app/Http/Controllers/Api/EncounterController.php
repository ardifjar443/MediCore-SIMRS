<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Models\NursingNote;
use App\Models\VitalSign;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EncounterController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Encounter::class);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['REGISTERED', 'EXAMINING', 'DIAGNOSED', 'COMPLETED'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $user = $request->user();
        $doctorId = $user->hasRole('Doctor')
            ? $user->doctorProfile()->where('is_active', true)->value('id')
            : null;
        $hasDoctorScope = $doctorId !== null && $user->hasPermission('encounter', 'read');
        $hasNurseScope = $user->hasRole('Nurse') && $user->hasPermission('encounter', 'read');
        $hasRegistrationScope = $user->hasRole('Registration Staff') && $user->hasPermission('encounter', 'read');

        $encounters = Encounter::query()
            ->with(['patient:id,medical_record_number,full_name', 'registration.clinic:id,code,name', 'registration.queue:id,registration_id,queue_number,status'])
            ->when(! $hasRegistrationScope, function (Builder $query) use ($user, $doctorId, $hasDoctorScope, $hasNurseScope) {
                $query->where(function (Builder $scope) use ($user, $doctorId, $hasDoctorScope, $hasNurseScope) {
                    if ($hasNurseScope) {
                        $scope->where(function (Builder $nurseScope) use ($user) {
                            $nurseScope->where('nurse_id', $user->id)
                                ->where('status', '!=', 'COMPLETED');
                        });

                        if ($hasDoctorScope) {
                            $scope->orWhere('doctor_id', $doctorId);
                        }

                        return;
                    }

                    $scope->where('doctor_id', $doctorId);
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($encounters->items() as $encounter) {
            $auditLogger->record($request, 'encounter', 'read', $encounter);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar encounter berhasil diambil.',
            'data' => collect($encounters->items())->map(fn (Encounter $encounter) => $this->encounterArray($encounter)),
            'meta' => [
                'current_page' => $encounters->currentPage(),
                'per_page' => $encounters->perPage(),
                'total' => $encounters->total(),
                'last_page' => $encounters->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, Encounter $encounter, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $encounter);
        $encounter->load(['patient:id,medical_record_number,full_name', 'registration.clinic:id,code,name', 'registration.queue:id,registration_id,queue_number,status']);
        $auditLogger->record($request, 'encounter', 'read', $encounter);

        return response()->json([
            'success' => true,
            'message' => 'Detail encounter berhasil diambil.',
            'data' => $this->encounterArray($encounter),
            'meta' => null,
        ]);
    }

    public function vitalSigns(Request $request, Encounter $encounter, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewVitalSigns', $encounter);
        $records = $encounter->vitalSigns()
            ->with('recordedBy:id,name')
            ->orderByDesc('recorded_at')
            ->paginate($this->perPage($request))
            ->withQueryString();
        $auditLogger->record($request, 'encounter', 'vital_signs.read', $encounter);

        return $this->collectionResponse($records, 'Tanda vital berhasil diambil.', fn (VitalSign $record) => [
            'id' => $record->id,
            'systolic_pressure' => $record->systolic_pressure,
            'diastolic_pressure' => $record->diastolic_pressure,
            'heart_rate' => $record->heart_rate,
            'body_temperature' => $record->body_temperature,
            'respiratory_rate' => $record->respiratory_rate,
            'oxygen_saturation' => $record->oxygen_saturation,
            'weight' => $record->weight,
            'height' => $record->height,
            'recorded_at' => $record->recorded_at->toISOString(),
            'recorded_by' => $record->recordedBy->name,
        ]);
    }

    public function storeVitalSigns(Request $request, Encounter $encounter, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('recordVitalSigns', $encounter);
        $validated = $request->validate([
            'systolic_pressure' => ['required_without_all:diastolic_pressure,heart_rate,body_temperature,respiratory_rate,oxygen_saturation,weight,height', 'nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'diastolic_pressure' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'heart_rate' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'body_temperature' => ['nullable', 'numeric', 'min:0', 'max:999.99', 'decimal:0,2'],
            'respiratory_rate' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'oxygen_saturation' => ['nullable', 'numeric', 'min:0', 'max:999.99', 'decimal:0,2'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
        ], [
            'systolic_pressure.required_without_all' => 'Isi setidaknya satu nilai tanda vital.',
        ]);

        $record = DB::transaction(function () use ($request, $encounter, $validated, $auditLogger) {
            $lockedEncounter = Encounter::query()->lockForUpdate()->findOrFail($encounter->id);
            abort_if($lockedEncounter->status === 'COMPLETED', 409, 'Encounter sudah selesai.');
            abort_unless($request->user()->can('recordVitalSigns', $lockedEncounter), 403);

            $record = $lockedEncounter->vitalSigns()->create([
                ...$validated,
                'recorded_by' => $request->user()->id,
                'recorded_at' => now(),
            ]);
            $this->startExamining($request, $lockedEncounter, $auditLogger);
            $auditLogger->record($request, 'encounter', 'vital_signs.created', $record);

            return $record;
        });

        return response()->json([
            'success' => true,
            'message' => 'Tanda vital berhasil disimpan.',
            'data' => $this->vitalSignArray($record->load('recordedBy:id,name')),
            'meta' => null,
        ], 201);
    }

    public function nursingNotes(Request $request, Encounter $encounter, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewNursingNotes', $encounter);
        $records = $encounter->nursingNotes()
            ->with('recordedBy:id,name')
            ->orderByDesc('recorded_at')
            ->paginate($this->perPage($request))
            ->withQueryString();
        $auditLogger->record($request, 'encounter', 'nursing_notes.read', $encounter);

        return $this->collectionResponse($records, 'Catatan keperawatan berhasil diambil.', fn (NursingNote $record) => $this->nursingNoteArray($record));
    }

    public function storeNursingNote(Request $request, Encounter $encounter, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('recordNursingNote', $encounter);
        $validated = $request->validate([
            'chief_complaint' => ['nullable', 'string', 'max:5000'],
            'nursing_note' => ['required', 'string', 'max:10000'],
        ]);

        $record = DB::transaction(function () use ($request, $encounter, $validated, $auditLogger) {
            $lockedEncounter = Encounter::query()->lockForUpdate()->findOrFail($encounter->id);
            abort_if($lockedEncounter->status === 'COMPLETED', 409, 'Encounter sudah selesai.');
            abort_unless($request->user()->can('recordNursingNote', $lockedEncounter), 403);

            $record = $lockedEncounter->nursingNotes()->create([
                ...$validated,
                'recorded_by' => $request->user()->id,
                'recorded_at' => now(),
            ]);
            $this->startExamining($request, $lockedEncounter, $auditLogger);
            $auditLogger->record($request, 'encounter', 'nursing_notes.created', $record);

            return $record;
        });

        return response()->json([
            'success' => true,
            'message' => 'Catatan keperawatan berhasil disimpan.',
            'data' => $this->nursingNoteArray($record->load('recordedBy:id,name')),
            'meta' => null,
        ], 201);
    }

    private function startExamining(Request $request, Encounter $encounter, AuditLogger $auditLogger): void
    {
        if ($encounter->status !== 'REGISTERED') {
            return;
        }

        $encounter->update(['status' => 'EXAMINING', 'started_at' => now()]);
        $auditLogger->record(
            $request,
            'encounter',
            'examine',
            $encounter,
            ['status' => 'REGISTERED'],
            ['status' => 'EXAMINING'],
        );
    }

    private function encounterArray(Encounter $encounter): array
    {
        return [
            'id' => $encounter->id,
            'status' => $encounter->status,
            'started_at' => $encounter->started_at?->toISOString(),
            'created_at' => $encounter->created_at->toISOString(),
            'patient' => [
                'id' => $encounter->patient->id,
                'medical_record_number' => $encounter->patient->medical_record_number,
                'full_name' => $encounter->patient->full_name,
            ],
            'registration' => [
                'id' => $encounter->registration->id,
                'registration_number' => $encounter->registration->registration_number,
                'clinic' => [
                    'id' => $encounter->registration->clinic->id,
                    'code' => $encounter->registration->clinic->code,
                    'name' => $encounter->registration->clinic->name,
                ],
                'queue' => $encounter->registration->queue ? [
                    'queue_number' => $encounter->registration->queue->queue_number,
                    'status' => $encounter->registration->queue->status,
                ] : null,
            ],
        ];
    }

    private function vitalSignArray(VitalSign $record): array
    {
        return [
            'id' => $record->id,
            'systolic_pressure' => $record->systolic_pressure,
            'diastolic_pressure' => $record->diastolic_pressure,
            'heart_rate' => $record->heart_rate,
            'body_temperature' => $record->body_temperature,
            'respiratory_rate' => $record->respiratory_rate,
            'oxygen_saturation' => $record->oxygen_saturation,
            'weight' => $record->weight,
            'height' => $record->height,
            'recorded_at' => $record->recorded_at->toISOString(),
            'recorded_by' => $record->recordedBy->name,
        ];
    }

    private function nursingNoteArray(NursingNote $record): array
    {
        return [
            'id' => $record->id,
            'chief_complaint' => $record->chief_complaint,
            'nursing_note' => $record->nursing_note,
            'recorded_at' => $record->recorded_at->toISOString(),
            'recorded_by' => $record->recordedBy->name,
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

    private function perPage(Request $request): int
    {
        return $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ])['per_page'] ?? 20;
    }
}
