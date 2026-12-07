<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAppointmentsAndVisitsTables extends Migration
{
    public function up()
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->string('appointment_code', 40)->unique();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->enum('visit_type', ['examination', 'consultation', 'followup'])->default('examination');
            $table->enum('booking_mode', ['scheduled', 'walk_in'])->default('scheduled');
            $table->date('queue_date');
            $table->unsignedInteger('queue_number');
            $table->dateTime('scheduled_at')->nullable();
            $table->enum('status', [
                'booked',
                'waiting',
                'vitals_ready',
                'in_consultation',
                'completed',
                'cancelled',
                'no_show',
            ])->default('booked');
            $table->decimal('price', 10, 2)->default(0.00);
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('vitals_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['doctor_id', 'queue_date', 'queue_number'], 'uq_doctor_daily_queue');
            $table->index(['clinic_id', 'doctor_id', 'queue_date', 'status', 'queue_number'], 'idx_appt_doctor_queue');
            $table->index(['doctor_id', 'scheduled_at', 'status'], 'idx_appt_slot_conflict');
            $table->index(['patient_id', 'queue_date'], 'idx_appt_patient');
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->foreignId('appointment_id')->unique()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->text('chief_complaint')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->longText('prescription_text')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->enum('status', ['open', 'completed'])->default('open');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'started_at'], 'idx_visits_patient_timeline');
            $table->index(['doctor_id', 'started_at'], 'idx_visits_doctor_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('visits');
        Schema::dropIfExists('appointments');
    }
}
