<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PatientPageController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Patient::class);

        return Inertia::render('Patients/Index', [
            'canCreate' => $request->user()->can('create', Patient::class),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Patient::class);

        return Inertia::render('Patients/Create');
    }

    public function show(Patient $patient): Response
    {
        $this->authorize('view', $patient);

        return Inertia::render('Patients/Show', ['patientId' => $patient->id]);
    }

    public function edit(Patient $patient): Response
    {
        $this->authorize('update', $patient);

        return Inertia::render('Patients/Edit', ['patientId' => $patient->id]);
    }
}
