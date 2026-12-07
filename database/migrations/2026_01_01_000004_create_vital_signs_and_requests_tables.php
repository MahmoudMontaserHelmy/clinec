<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVitalSignsAndRequestsTables extends Migration
{
    public function up()
    {
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->decimal('blood_sugar', 5, 1)->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamp('recorded_at')->useCurrent();

            $table->index('appointment_id', 'idx_vitals_appt');
            $table->index(['patient_id', 'recorded_at'], 'idx_vitals_patient');
        });

        Schema::create('lab_radiology_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->enum('request_type', ['radiology', 'lab']);
            $table->string('title', 200);
            $table->text('instructions')->nullable();
            $table->enum('status', ['requested', 'uploaded', 'reviewed'])->default('requested');
            $table->timestamps();

            $table->index(['visit_id', 'status'], 'idx_req_visit');
            $table->index(['patient_id', 'created_at'], 'idx_req_patient');
        });
    }

    public function down()
    {
        Schema::dropIfExists('lab_radiology_requests');
        Schema::dropIfExists('vital_signs');
    }
}
