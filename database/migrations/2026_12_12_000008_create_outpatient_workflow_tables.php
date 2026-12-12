<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('registration_number', 50)->unique();
            $table->date('registration_date');
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('payment_category', 30);
            $table->string('registration_status', 30);
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['patient_id', 'registration_date']);
            $table->index(['registration_date', 'clinic_id']);
            $table->index(['doctor_id', 'registration_date']);
        });

        Schema::create('queue_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->date('queue_date');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['clinic_id', 'queue_date']);
        });

        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->restrictOnDelete();
            $table->string('queue_number', 30);
            $table->date('queue_date');
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->string('status', 30);
            $table->timestamp('called_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamp('reactivated_at')->nullable();
            $table->foreignId('reactivated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reactivation_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('managed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['clinic_id', 'queue_date', 'queue_number']);
            $table->index(['queue_date', 'clinic_id', 'status']);
        });

        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('nurse_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 30);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['doctor_id', 'status']);
            $table->index(['nurse_id', 'status']);
            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encounters');
        Schema::dropIfExists('queues');
        Schema::dropIfExists('queue_counters');
        Schema::dropIfExists('registrations');
    }
};
