<?php

namespace App\Http\Controllers;

use App\Models\Encounter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EncounterPageController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Encounter::class);

        return Inertia::render('Encounters/Index', [
            'isRegistrationStaff' => $request->user()->hasRole('Registration Staff'),
        ]);
    }

    public function show(Request $request, Encounter $encounter): Response
    {
        $this->authorize('view', $encounter);

        return Inertia::render('Encounters/Show', [
            'encounterId' => $encounter->id,
            'canReadVitals' => $request->user()->can('viewVitalSigns', $encounter),
            'canReadNursingNotes' => $request->user()->can('viewNursingNotes', $encounter),
            'canRecordVitals' => $encounter->status !== 'COMPLETED'
                && $request->user()->can('recordVitalSigns', $encounter),
            'canRecordNursingNotes' => $encounter->status !== 'COMPLETED'
                && $request->user()->can('recordNursingNote', $encounter),
            'canReadPrescriptions' => $request->user()->hasRole('Doctor')
                && $request->user()->hasPermission('prescription', 'read')
                && $request->user()->doctorProfile()
                    ->whereKey($encounter->doctor_id)
                    ->where('is_active', true)
                    ->exists(),
            'canCreatePrescription' => $encounter->status !== 'COMPLETED'
                && $request->user()->can('createPrescription', $encounter),
        ]);
    }
}
