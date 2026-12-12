<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PharmacyPageController extends Controller
{
    public function medications(Request $request): Response
    {
        $this->authorize('viewAny', Medication::class);

        return Inertia::render('Medications/Index', [
            'canManage' => $request->user()->can('create', Medication::class),
        ]);
    }

    public function createMedication(): Response
    {
        $this->authorize('create', Medication::class);

        return Inertia::render('Medications/Create');
    }

    public function editMedication(Medication $medication): Response
    {
        $this->authorize('update', $medication);

        return Inertia::render('Medications/Edit', [
            'medication' => $medication->only(['id', 'code', 'name', 'dosage_form', 'unit', 'unit_price', 'is_active']),
        ]);
    }

    public function inventory(): Response
    {
        $this->authorize('viewInventory', Medication::class);

        return Inertia::render('Inventory/Index');
    }

    public function prescriptions(Request $request): Response
    {
        $this->authorize('viewAny', Prescription::class);

        return Inertia::render('Prescriptions/Index', [
            'isPharmacist' => $request->user()->hasRole('Pharmacist'),
        ]);
    }
}
