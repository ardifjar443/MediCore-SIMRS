<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Registration;
use App\Services\AuditLogger;
use App\Services\OutpatientAssignments;
use App\Services\OutpatientRegistrationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);
        $filters = $request->validate([
            'appointment_date' => ['nullable', 'date'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
            'status' => ['nullable', Rule::in(['PLANNED', 'CONFIRMED', 'CHECKED_IN', 'CANCELLED', 'NO_SHOW'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);
        $appointments = Appointment::query()
            ->with(['patient', 'clinic', 'doctor.user'])
            ->when($filters['appointment_date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('appointment_date', $date))
            ->when($filters['patient_id'] ?? null, fn (Builder $query, int $id) => $query->where('patient_id', $id))
            ->when($filters['clinic_id'] ?? null, fn (Builder $query, int $id) => $query->where('clinic_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($appointments->items() as $appointment) {
            $auditLogger->record($request, 'appointments', 'read', $appointment);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data appointment berhasil diambil.',
            'data' => collect($appointments->items())->map(fn (Appointment $appointment) => $this->toArray($appointment)),
            'meta' => [
                'current_page' => $appointments->currentPage(),
                'per_page' => $appointments->perPage(),
                'total' => $appointments->total(),
                'last_page' => $appointments->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger, OutpatientAssignments $assignments): JsonResponse
    {
        $this->authorize('create', Appointment::class);
        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['nullable', 'date_format:H:i'],
            'clinic_id' => ['required', 'integer', Rule::exists('clinics', 'id')->where('is_active', true)],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $assignments->ensureActiveDoctor($validated['doctor_id'] ?? null);

        $appointment = DB::transaction(function () use ($validated, $request, $auditLogger) {
            Clinic::query()->whereKey($validated['clinic_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
            $appointment = Appointment::create([
                ...$validated,
                'appointment_number' => 'TEMP-'.Str::uuid(),
                'status' => 'PLANNED',
                'created_by' => $request->user()->id,
            ]);
            $appointment->update([
                'appointment_number' => 'APT-'.str_pad((string) $appointment->id, 6, '0', STR_PAD_LEFT),
            ]);
            $auditLogger->record(
                $request,
                'appointments',
                'created',
                $appointment,
                null,
                [
                    'appointment_number' => $appointment->appointment_number,
                    'appointment_date' => $appointment->appointment_date->toDateString(),
                    'clinic_id' => $appointment->clinic_id,
                    'doctor_id' => $appointment->doctor_id,
                    'status' => $appointment->status,
                ],
            );

            return $appointment->load(['patient', 'clinic', 'doctor.user']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Appointment berhasil dibuat.',
            'data' => $this->toArray($appointment),
            'meta' => null,
        ], 201);
    }

    public function show(Request $request, Appointment $appointment, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $appointment);
        $appointment->load(['patient', 'clinic', 'doctor.user']);
        $auditLogger->record($request, 'appointments', 'read', $appointment);

        return response()->json([
            'success' => true,
            'message' => 'Data appointment berhasil diambil.',
            'data' => $this->toArray($appointment),
            'meta' => null,
        ]);
    }

    public function update(
        Request $request,
        Appointment $appointment,
        AuditLogger $auditLogger,
        OutpatientAssignments $assignments,
    ): JsonResponse {
        $this->authorize('update', $appointment);
        $validated = $request->validate([
            'appointment_date' => ['sometimes', 'required', 'date'],
            'appointment_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'clinic_id' => ['sometimes', 'required', 'integer', Rule::exists('clinics', 'id')->where('is_active', true)],
            'doctor_id' => ['sometimes', 'nullable', 'integer', 'exists:doctors,id'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        if ($validated === []) {
            abort(422, 'Setidaknya satu data appointment harus diperbarui.');
        }
        $assignments->ensureActiveDoctor($validated['doctor_id'] ?? null);

        $appointment = DB::transaction(function () use ($appointment, $validated, $request, $auditLogger) {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if ($locked->status !== 'PLANNED') {
                abort(409, 'Hanya appointment PLANNED yang dapat diperbarui.');
            }
            if (isset($validated['clinic_id'])) {
                Clinic::query()->whereKey($validated['clinic_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
            }

            $oldValues = $locked->only(array_keys($validated));
            if (isset($oldValues['appointment_date'])) {
                $oldValues['appointment_date'] = $locked->appointment_date->toDateString();
            }
            $locked->update($validated);
            $auditLogger->record(
                $request,
                'appointments',
                'updated',
                $locked,
                $oldValues,
                $locked->only(array_keys($validated)),
            );

            return $locked->refresh()->load(['patient', 'clinic', 'doctor.user']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Appointment berhasil diperbarui.',
            'data' => $this->toArray($appointment),
            'meta' => null,
        ]);
    }

    public function confirm(Request $request, Appointment $appointment, AuditLogger $auditLogger): JsonResponse
    {
        return $this->transition($request, $appointment, ['PLANNED'], 'CONFIRMED', 'confirmed', $auditLogger);
    }

    public function cancel(Request $request, Appointment $appointment, AuditLogger $auditLogger): JsonResponse
    {
        return $this->transition($request, $appointment, ['PLANNED', 'CONFIRMED'], 'CANCELLED', 'cancelled', $auditLogger);
    }

    public function checkIn(
        Request $request,
        Appointment $appointment,
        OutpatientRegistrationService $registrationService,
    ): JsonResponse {
        $this->authorize('update', $appointment);
        $validated = $request->validate([
            'payment_category' => ['required', Rule::in(['GENERAL', 'BPJS_SIMULATION'])],
            'doctor_id' => ['sometimes', 'nullable', 'integer', 'exists:doctors,id'],
            'nurse_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ]);

        $registration = $registrationService->checkInAppointment(
            $appointment->id,
            $validated,
            $request->user(),
            $request,
        );

        return response()->json([
            'success' => true,
            'message' => 'Check-in berhasil.',
            'data' => $this->registrationSummary($registration),
            'meta' => null,
        ], 201);
    }

    public function markNoShow(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('markNoShow', $appointment);

        abort(403);
    }

    private function transition(
        Request $request,
        Appointment $appointment,
        array $allowedStatuses,
        string $newStatus,
        string $action,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $this->authorize('update', $appointment);

        $appointment = DB::transaction(function () use ($request, $appointment, $allowedStatuses, $newStatus, $action, $auditLogger) {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            if (! in_array($locked->status, $allowedStatuses, true)) {
                abort(409, "Transisi appointment dari {$locked->status} ke {$newStatus} tidak diizinkan.");
            }
            $oldStatus = $locked->status;
            $locked->update(['status' => $newStatus]);
            $auditLogger->record(
                $request,
                'appointments',
                $action,
                $locked,
                ['status' => $oldStatus],
                ['status' => $newStatus],
            );

            return $locked->refresh()->load(['patient', 'clinic', 'doctor.user']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Status appointment berhasil diperbarui.',
            'data' => $this->toArray($appointment),
            'meta' => null,
        ]);
    }

    private function toArray(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'appointment_number' => $appointment->appointment_number,
            'appointment_date' => $appointment->appointment_date->toDateString(),
            'appointment_time' => $appointment->appointment_time,
            'status' => $appointment->status,
            'notes' => $appointment->notes,
            'patient' => [
                'id' => $appointment->patient->id,
                'medical_record_number' => $appointment->patient->medical_record_number,
                'full_name' => $appointment->patient->full_name,
            ],
            'clinic' => ['id' => $appointment->clinic->id, 'code' => $appointment->clinic->code, 'name' => $appointment->clinic->name],
            'doctor' => $appointment->doctor ? [
                'id' => $appointment->doctor->id,
                'name' => $appointment->doctor->user->name,
            ] : null,
            'created_at' => $appointment->created_at?->toISOString(),
        ];
    }

    private function registrationSummary(Registration $registration): array
    {
        return [
            'id' => $registration->id,
            'registration_number' => $registration->registration_number,
            'registration_status' => $registration->registration_status,
            'queue' => ['id' => $registration->queue->id, 'queue_number' => $registration->queue->queue_number, 'status' => $registration->queue->status],
            'encounter' => ['id' => $registration->encounter->id, 'status' => $registration->encounter->status],
        ];
    }
}
