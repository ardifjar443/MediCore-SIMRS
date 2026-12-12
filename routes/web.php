<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\EncounterController;
use App\Http\Controllers\Api\MedicationController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\QueueController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\EncounterPageController;
use App\Http\Controllers\OutpatientPageController;
use App\Http\Controllers\PatientPageController;
use App\Http\Controllers\PharmacyPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/', function (Request $request) {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::get('/patients', [PatientPageController::class, 'index'])->name('patients.index');
    Route::get('/patients/create', [PatientPageController::class, 'create'])->name('patients.create');
    Route::get('/patients/{patient}/edit', [PatientPageController::class, 'edit'])->name('patients.edit');
    Route::get('/patients/{patient}', [PatientPageController::class, 'show'])->name('patients.show');

    Route::get('/appointments', [OutpatientPageController::class, 'appointments'])->name('appointments.index');
    Route::get('/appointments/create', [OutpatientPageController::class, 'createAppointment'])->name('appointments.create');
    Route::get('/registrations', [OutpatientPageController::class, 'registrations'])->name('registrations.index');
    Route::get('/registrations/create', [OutpatientPageController::class, 'createRegistration'])->name('registrations.create');
    Route::get('/queues', [OutpatientPageController::class, 'queues'])->name('queues.index');
    Route::get('/encounters', [EncounterPageController::class, 'index'])->name('encounters.index');
    Route::get('/encounters/{encounter}', [EncounterPageController::class, 'show'])->name('encounters.show');
    Route::get('/medications', [PharmacyPageController::class, 'medications'])->name('medications.index');
    Route::get('/medications/create', [PharmacyPageController::class, 'createMedication'])->name('medications.create');
    Route::get('/medications/{medication}/edit', [PharmacyPageController::class, 'editMedication'])->name('medications.edit');
    Route::get('/inventory', [PharmacyPageController::class, 'inventory'])->name('inventory.index');
    Route::get('/prescriptions', [PharmacyPageController::class, 'prescriptions'])->name('prescriptions.index');

    Route::prefix('api/v1')->group(function () {
        Route::get('/encounters', [EncounterController::class, 'index']);
        Route::get('/encounters/{encounter}', [EncounterController::class, 'show']);
        Route::get('/encounters/{encounter}/vital-signs', [EncounterController::class, 'vitalSigns']);
        Route::post('/encounters/{encounter}/vital-signs', [EncounterController::class, 'storeVitalSigns']);
        Route::get('/encounters/{encounter}/nursing-notes', [EncounterController::class, 'nursingNotes']);
        Route::post('/encounters/{encounter}/nursing-notes', [EncounterController::class, 'storeNursingNote']);
        Route::get('/medications', [MedicationController::class, 'index']);
        Route::post('/medications', [MedicationController::class, 'store']);
        Route::get('/medications/{medication}', [MedicationController::class, 'show']);
        Route::patch('/medications/{medication}', [MedicationController::class, 'update']);
        Route::get('/inventory/stocks', [MedicationController::class, 'stocks']);
        Route::post('/inventory/stock-in', [MedicationController::class, 'stockIn']);
        Route::get('/inventory/stock-movements', [MedicationController::class, 'stockMovements']);
        Route::get('/prescriptions', [PrescriptionController::class, 'index']);
        Route::post('/encounters/{encounter}/prescriptions', [PrescriptionController::class, 'store']);
        Route::get('/prescriptions/{prescription}', [PrescriptionController::class, 'show']);
        Route::patch('/prescriptions/{prescription}', [PrescriptionController::class, 'update']);
        Route::post('/prescriptions/{prescription}/finalize', [PrescriptionController::class, 'finalize']);
        Route::post('/prescriptions/{prescription}/cancel', [PrescriptionController::class, 'cancel']);
        Route::post('/prescriptions/{prescription}/dispense', [PrescriptionController::class, 'dispense']);
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
        Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::post('/appointments/{appointment}/confirm', [AppointmentController::class, 'confirm']);
        Route::post('/appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn']);
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);
        Route::post('/appointments/{appointment}/mark-no-show', [AppointmentController::class, 'markNoShow']);

        Route::get('/registrations', [RegistrationController::class, 'index']);
        Route::post('/registrations', [RegistrationController::class, 'store']);
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show']);

        Route::get('/queues', [QueueController::class, 'index']);
        Route::get('/queues/{queue}', [QueueController::class, 'show']);
        Route::post('/queues/{queue}/call', [QueueController::class, 'call']);
        Route::post('/queues/{queue}/serve', [QueueController::class, 'serve']);
        Route::post('/queues/{queue}/skip', [QueueController::class, 'skip']);
        Route::post('/queues/{queue}/mark-no-show', [QueueController::class, 'markNoShow']);
        Route::post('/queues/{queue}/complete', [QueueController::class, 'complete']);
        Route::post('/queues/{queue}/reactivate', [QueueController::class, 'reactivate']);

        Route::get('/patients', [PatientController::class, 'index']);
        Route::post('/patients', [PatientController::class, 'store']);
        Route::get('/patients/{patient}', [PatientController::class, 'show']);
        Route::patch('/patients/{patient}', [PatientController::class, 'update']);
    });
});
