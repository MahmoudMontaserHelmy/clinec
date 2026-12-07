<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDoctorsAndServicesTables extends Migration
{
    public function up()
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('specialty', 120);
            $table->string('room_number', 30)->nullable();
            $table->decimal('consultation_fee', 10, 2)->default(0.00);
            $table->decimal('followup_fee', 10, 2)->default(0.00);
            $table->unsignedSmallInteger('consultation_slot_minutes')->default(20);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['clinic_id', 'is_available'], 'idx_doctors_clinic');
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->string('name', 150);
            $table->enum('category', ['consultation', 'followup', 'review', 'procedure'])->default('consultation');
            $table->decimal('default_price', 10, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['clinic_id', 'is_active'], 'idx_services_clinic');
        });
    }

    public function down()
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('doctors');
    }
}
