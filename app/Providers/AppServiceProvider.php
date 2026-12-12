<?php

namespace App\Providers;

use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\Medication;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\Registration;
use App\Policies\AppointmentPolicy;
use App\Policies\EncounterPolicy;
use App\Policies\MedicationPolicy;
use App\Policies\PrescriptionPolicy;
use App\Policies\PatientPolicy;
use App\Policies\QueuePolicy;
use App\Policies\RegistrationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Registration::class, RegistrationPolicy::class);
        Gate::policy(Queue::class, QueuePolicy::class);
        Gate::policy(Encounter::class, EncounterPolicy::class);
        Gate::policy(Medication::class, MedicationPolicy::class);
        Gate::policy(Prescription::class, PrescriptionPolicy::class);
    }
}
