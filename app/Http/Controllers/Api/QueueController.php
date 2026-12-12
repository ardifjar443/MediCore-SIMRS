<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Queue;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QueueController extends Controller
{
    public function index(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('viewAny', Queue::class);
        $filters = $request->validate([
            'queue_date' => ['nullable', 'date'],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
            'status' => ['nullable', Rule::in(['WAITING', 'CALLED', 'SERVED', 'SKIPPED', 'NO_SHOW', 'COMPLETED'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);
        $queues = Queue::query()
            ->with(['clinic', 'registration.patient'])
            ->when(
                $request->user()->hasRole('Doctor') && ! $request->user()->hasRole('Registration Staff'),
                function (Builder $query) use ($request) {
                    $doctorId = $request->user()->doctorProfile()->where('is_active', true)->value('id');
                    $query->whereHas('registration.encounter', fn (Builder $encounters) => $encounters
                        ->where('doctor_id', $doctorId ?? 0)
                        ->where('status', '!=', 'COMPLETED'));
                },
            )
            ->when(
                $request->user()->hasRole('Nurse') && ! $request->user()->hasRole('Registration Staff'),
                fn (Builder $query) => $query->whereHas('registration.encounter', fn (Builder $encounters) => $encounters
                    ->where('nurse_id', $request->user()->id)
                    ->where('status', '!=', 'COMPLETED')),
            )
            ->when($filters['queue_date'] ?? today()->toDateString(), fn (Builder $query, string $date) => $query->whereDate('queue_date', $date))
            ->when($filters['clinic_id'] ?? null, fn (Builder $query, int $id) => $query->where('clinic_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderBy('clinic_id')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        foreach ($queues->items() as $queue) {
            $auditLogger->record($request, 'queue', 'read', $queue);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data antrean berhasil diambil.',
            'data' => collect($queues->items())->map(fn (Queue $queue) => $this->toArray($queue)),
            'meta' => [
                'current_page' => $queues->currentPage(),
                'per_page' => $queues->perPage(),
                'total' => $queues->total(),
                'last_page' => $queues->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, Queue $queue, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('view', $queue);
        $queue->load(['clinic', 'registration.patient']);
        $auditLogger->record($request, 'queue', 'read', $queue);

        return response()->json([
            'success' => true,
            'message' => 'Data antrean berhasil diambil.',
            'data' => $this->toArray($queue),
            'meta' => null,
        ]);
    }

    public function call(Request $request, Queue $queue, AuditLogger $auditLogger): JsonResponse
    {
        return $this->transition($request, $queue, ['WAITING'], 'CALLED', 'called_at', $auditLogger);
    }

    public function serve(Request $request, Queue $queue, AuditLogger $auditLogger): JsonResponse
    {
        return $this->transition($request, $queue, ['CALLED'], 'SERVED', 'served_at', $auditLogger);
    }

    public function skip(Request $request, Queue $queue, AuditLogger $auditLogger): JsonResponse
    {
        return $this->transition($request, $queue, ['WAITING', 'CALLED'], 'SKIPPED', 'skipped_at', $auditLogger);
    }

    public function complete(Request $request, Queue $queue, AuditLogger $auditLogger): JsonResponse
    {
        return $this->transition($request, $queue, ['SERVED'], 'COMPLETED', 'completed_at', $auditLogger);
    }

    public function markNoShow(Request $request, Queue $queue): JsonResponse
    {
        $this->authorize('markNoShow', $queue);

        abort(403);
    }

    public function reactivate(Request $request, Queue $queue): JsonResponse
    {
        $this->authorize('reactivate', $queue);

        abort(403);
    }

    private function transition(
        Request $request,
        Queue $queue,
        array $allowedStatuses,
        string $newStatus,
        string $timestampColumn,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $this->authorize('update', $queue);
        $queue = DB::transaction(function () use ($request, $queue, $allowedStatuses, $newStatus, $timestampColumn, $auditLogger) {
            $locked = Queue::query()->lockForUpdate()->findOrFail($queue->id);
            if (! in_array($locked->status, $allowedStatuses, true)) {
                abort(409, "Transisi antrean dari {$locked->status} ke {$newStatus} tidak diizinkan.");
            }
            $oldStatus = $locked->status;
            $locked->update([
                'status' => $newStatus,
                $timestampColumn => now(),
                'managed_by' => $request->user()->id,
            ]);
            $auditLogger->record(
                $request,
                'queue',
                strtolower($newStatus),
                $locked,
                ['status' => $oldStatus],
                ['status' => $newStatus],
            );

            return $locked->refresh()->load(['clinic', 'registration.patient']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Status antrean berhasil diperbarui.',
            'data' => $this->toArray($queue),
            'meta' => null,
        ]);
    }

    private function toArray(Queue $queue): array
    {
        return [
            'id' => $queue->id,
            'queue_number' => $queue->queue_number,
            'queue_date' => $queue->queue_date->toDateString(),
            'status' => $queue->status,
            'called_at' => $queue->called_at?->toISOString(),
            'served_at' => $queue->served_at?->toISOString(),
            'skipped_at' => $queue->skipped_at?->toISOString(),
            'completed_at' => $queue->completed_at?->toISOString(),
            'clinic' => ['id' => $queue->clinic->id, 'code' => $queue->clinic->code, 'name' => $queue->clinic->name],
            'registration' => [
                'id' => $queue->registration->id,
                'registration_number' => $queue->registration->registration_number,
                'patient' => [
                    'id' => $queue->registration->patient->id,
                    'medical_record_number' => $queue->registration->patient->medical_record_number,
                    'full_name' => $queue->registration->patient->full_name,
                ],
            ],
        ];
    }
}
