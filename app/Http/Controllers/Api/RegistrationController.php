<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Services\AuditLogger;
use App\Services\OutpatientRegistrationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Registration::class);
        $filters = $request->validate([
            'registration_date' => ['nullable', 'date'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);
        $registrations = Registration::query()
            ->with(['patient', 'clinic', 'queue', 'encounter'])
            ->when($filters['registration_date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('registration_date', $date))
            ->when($filters['patient_id'] ?? null, fn (Builder $query, int $id) => $query->where('patient_id', $id))
            ->when($filters['clinic_id'] ?? null, fn (Builder $query, int $id) => $query->where('clinic_id', $id))
            ->orderByDesc('registration_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($registrations->items() as $registration) {
            $auditLogger->record($request, 'registrations', 'read', $registration);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data registrasi berhasil diambil.',
            'data' => collect($registrations->items())->map(fn (Registration $registration) => $this->toArray($registration)),
            'meta' => [
                'current_page' => $registrations->currentPage(),
                'per_page' => $registrations->perPage(),
                'total' => $registrations->total(),
                'last_page' => $registrations->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, OutpatientRegistrationService $registrationService): JsonResponse
    {
        $this->authorize('create', Registration::class);
        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'clinic_id' => ['required', 'integer', Rule::exists('clinics', 'id')->where('is_active', true)],
            'doctor_id' => ['sometimes', 'nullable', 'integer', 'exists:doctors,id'],
            'nurse_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'payment_category' => ['required', Rule::in(['GENERAL', 'BPJS_SIMULATION'])],
        ]);
        $registration = $registrationService->registerWalkIn($validated, $request->user(), $request);

        return response()->json([
            'success' => true,
            'message' => 'Registrasi dan antrean berhasil dibuat.',
            'data' => $this->toArray($registration),
            'meta' => null,
        ], 201);
    }

    public function show(Request $request, Registration $registration, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $registration);
        $registration->load(['patient', 'clinic', 'queue', 'encounter']);
        $auditLogger->record($request, 'registrations', 'read', $registration);

        return response()->json([
            'success' => true,
            'message' => 'Data registrasi berhasil diambil.',
            'data' => $this->toArray($registration),
            'meta' => null,
        ]);
    }

    private function toArray(Registration $registration): array
    {
        return [
            'id' => $registration->id,
            'registration_number' => $registration->registration_number,
            'registration_date' => $registration->registration_date->toDateString(),
            'registration_status' => $registration->registration_status,
            'payment_category' => $registration->payment_category,
            'patient' => [
                'id' => $registration->patient->id,
                'medical_record_number' => $registration->patient->medical_record_number,
                'full_name' => $registration->patient->full_name,
            ],
            'clinic' => ['id' => $registration->clinic->id, 'code' => $registration->clinic->code, 'name' => $registration->clinic->name],
            'queue' => [
                'id' => $registration->queue->id,
                'queue_number' => $registration->queue->queue_number,
                'status' => $registration->queue->status,
            ],
            'encounter' => ['id' => $registration->encounter->id, 'status' => $registration->encounter->status],
            'created_at' => $registration->created_at?->toISOString(),
        ];
    }
}
