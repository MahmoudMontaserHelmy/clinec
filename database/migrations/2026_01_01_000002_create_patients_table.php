<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientsTable extends Migration
{
    public function up()
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->string('patient_code', 30)->unique();
            $table->string('full_name', 150);
            $table->string('phone', 30);
            $table->string('secondary_phone', 30)->nullable();
            $table->string('national_id', 30)->nullable();
            $table->enum('gender', ['male', 'female']);
            $table->date('birth_date')->nullable();
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'unknown'])->default('unknown');
            $table->string('address', 255)->nullable();
            $table->text('allergies')->nullable();
            $table->text('chronic_diseases')->nullable();
            $table->text('medical_history_notes')->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'full_name'], 'idx_patients_search_name');
            $table->index(['clinic_id', 'phone'], 'idx_patients_search_phone');
            $table->index('national_id', 'idx_patients_national_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('patients');
    }
}
