<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OutpatientPageController extends Controller
{
    public function appointments(Request $request): Response
    {
        $this->authorize('viewAny', Appointment::class);

        return Inertia::render('Appointments/Index', [
            'today' => today()->toDateString(),
            'canCreate' => $request->user()->can('create', Appointment::class),
            'canUpdate' => $request->user()->hasRole('Registration Staff')
                && $request->user()->hasPermission('appointments', 'update'),
        ]);
    }

    public function createAppointment(): Response
    {
        $this->authorize('create', Appointment::class);

        return Inertia::render('Appointments/Create', [
            ...$this->workflowOptions(),
            'today' => today()->toDateString(),
        ]);
    }

    public function registrations(Request $request): Response
    {
        $this->authorize('viewAny', Registration::class);

        return Inertia::render('Registrations/Index', [
            'today' => today()->toDateString(),
            'canCreate' => $request->user()->can('create', Registration::class),
        ]);
    }

    public function createRegistration(): Response
    {
        $this->authorize('create', Registration::class);

        return Inertia::render('Registrations/Create', $this->workflowOptions());
    }

    public function queues(Request $request): Response
    {
        $this->authorize('viewAny', Queue::class);

        return Inertia::render('Queues/Index', [
            'today' => today()->toDateString(),
            'canManage' => $request->user()->hasRole('Registration Staff')
                && $request->user()->hasPermission('queue', 'update'),
        ]);
    }

    private function workflowOptions(): array
    {
        $clinics = Clinic::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
        $doctors = Doctor::query()
            ->with('user:id,name')
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('roles', fn ($roles) => $roles->where('name', 'Doctor')))
            ->get()
            ->map(fn (Doctor $doctor) => ['id' => $doctor->id, 'name' => $doctor->user->name])
            ->values();
        $nurses = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'Nurse'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact('clinics', 'doctors', 'nurses');
    }
}
