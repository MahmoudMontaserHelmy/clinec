<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMedicalFilesTable extends Migration
{
    public function up()
    {
        Schema::create('medical_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->foreignId('request_id')->nullable()->constrained('lab_radiology_requests')->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->enum('category', ['radiology', 'lab', 'report', 'prescription', 'other'])->default('other');
            $table->string('original_name', 255);
            $table->string('stored_path', 500);
            $table->string('storage_disk', 50)->default('private_medical');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size_bytes');
            $table->char('sha256_hash', 64);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['patient_id', 'category', 'deleted_at'], 'idx_files_patient_cat');
            $table->index('visit_id', 'idx_files_visit');
        });
    }

    public function down()
    {
        Schema::dropIfExists('medical_files');
    }
}
