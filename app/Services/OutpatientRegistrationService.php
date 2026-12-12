<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Encounter;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OutpatientRegistrationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly OutpatientAssignments $assignments,
    ) {}

    public function registerWalkIn(array $data, User $user, Request $request): Registration
    {
        return DB::transaction(function () use ($data, $user, $request) {
            $clinic = Clinic::query()
                ->whereKey($data['clinic_id'])
                ->where('is_active', true)
                ->firstOrFail();

            $this->assignments->ensureActiveDoctor($data['doctor_id'] ?? null);
            $this->assignments->ensureActiveNurse($data['nurse_id'] ?? null);

            $registration = $this->createRegistration(
                patientId: (int) $data['patient_id'],
                appointmentId: null,
                clinicId: $clinic->id,
                doctorId: $data['doctor_id'] ?? null,
                nurseId: $data['nurse_id'] ?? null,
                paymentCategory: $data['payment_category'],
                user: $user,
                request: $request,
            );

            return $registration->load(['patient', 'clinic', 'queue', 'encounter']);
        }, attempts: 5);
    }

    public function checkInAppointment(int $appointmentId, array $data, User $user, Request $request): Registration
    {
        return DB::transaction(function () use ($appointmentId, $data, $user, $request) {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointmentId);

            if ($appointment->status !== 'CONFIRMED') {
                abort(409, 'Hanya appointment CONFIRMED yang dapat check-in.');
            }

            $clinic = Clinic::query()
                ->whereKey($appointment->clinic_id)
                ->where('is_active', true)
                ->firstOrFail();

            $doctorId = $data['doctor_id'] ?? $appointment->doctor_id;
            $this->assignments->ensureActiveDoctor($doctorId);
            $this->assignments->ensureActiveNurse($data['nurse_id'] ?? null);

            $appointment->update(['status' => 'CHECKED_IN']);

            $registration = $this->createRegistration(
                patientId: $appointment->patient_id,
                appointmentId: $appointment->id,
                clinicId: $clinic->id,
                doctorId: $doctorId,
                nurseId: $data['nurse_id'] ?? null,
                paymentCategory: $data['payment_category'],
                user: $user,
                request: $request,
            );

            $this->auditLogger->record(
                $request,
                'appointments',
                'checked_in',
                $appointment,
                ['status' => 'CONFIRMED'],
                ['status' => 'CHECKED_IN'],
            );

            return $registration->load(['patient', 'clinic', 'queue', 'encounter']);
        }, attempts: 5);
    }

    private function createRegistration(
        int $patientId,
        ?int $appointmentId,
        int $clinicId,
        ?int $doctorId,
        ?int $nurseId,
        string $paymentCategory,
        User $user,
        Request $request,
    ): Registration {
        $registration = Registration::create([
            'patient_id' => $patientId,
            'appointment_id' => $appointmentId,
            'registration_number' => 'TEMP-'.Str::uuid(),
            'registration_date' => today()->toDateString(),
            'clinic_id' => $clinicId,
            'doctor_id' => $doctorId,
            'payment_category' => $paymentCategory,
            'registration_status' => 'REGISTERED',
            'registered_by' => $user->id,
        ]);
        $registration->update([
            'registration_number' => 'REG-'.str_pad((string) $registration->id, 6, '0', STR_PAD_LEFT),
        ]);

        $queueDate = today()->toDateString();
        $queue = $this->createQueue($registration, $clinicId, $queueDate, $user->id);

        $encounter = Encounter::create([
            'registration_id' => $registration->id,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'nurse_id' => $nurseId,
            'status' => 'REGISTERED',
        ]);

        $this->auditLogger->record(
            $request,
            'registrations',
            'created',
            $registration,
            null,
            [
                'registration_number' => $registration->registration_number,
                'registration_date' => $registration->registration_date->toDateString(),
                'clinic_id' => $clinicId,
                'payment_category' => $paymentCategory,
            ],
        );
        $this->auditLogger->record(
            $request,
            'queue',
            'created',
            $queue,
            null,
            ['queue_number' => $queue->queue_number, 'status' => $queue->status],
        );
        $this->auditLogger->record(
            $request,
            'encounter',
            'created',
            $encounter,
            null,
            ['status' => $encounter->status, 'doctor_id' => $doctorId, 'nurse_id' => $nurseId],
        );

        return $registration;
    }

    private function createQueue(Registration $registration, int $clinicId, string $queueDate, int $userId): Queue
    {
        $now = now();
        try {
            DB::table('queue_counters')->insert([
                'clinic_id' => $clinicId,
                'queue_date' => $queueDate,
                'last_number' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $exception) {
            if (! str_contains(strtolower($exception->getMessage()), 'queue_counters_clinic_id_queue_date_unique')
                && ! str_contains(strtolower($exception->getMessage()), 'queue_counters.clinic_id, queue_counters.queue_date')) {
                throw $exception;
            }
        }

        $counter = DB::table('queue_counters')
            ->where('clinic_id', $clinicId)
            ->where('queue_date', $queueDate)
            ->lockForUpdate()
            ->first();
        $lastNumber = (int) $counter->last_number;

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $nextNumber = $lastNumber + 1;
            DB::table('queue_counters')
                ->where('id', $counter->id)
                ->update(['last_number' => $nextNumber, 'updated_at' => now()]);

            try {
                return Queue::create([
                    'registration_id' => $registration->id,
                    'queue_number' => str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT),
                    'queue_date' => $queueDate,
                    'clinic_id' => $clinicId,
                    'status' => 'WAITING',
                    'managed_by' => $userId,
                ]);
            } catch (QueryException $exception) {
                $message = strtolower($exception->getMessage());
                $isQueueNumberConflict = str_contains($message, 'queues_clinic_id_queue_date_queue_number_unique')
                    || str_contains($message, 'queues.clinic_id, queues.queue_date, queues.queue_number');

                if (! $isQueueNumberConflict || $attempt === 2) {
                    throw $exception;
                }

                $lastNumber = $nextNumber;
            }
        }

        throw new \LogicException('Queue number allocation retries exhausted.');
    }
}
