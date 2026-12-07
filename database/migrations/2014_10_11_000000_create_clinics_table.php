<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateClinicsTable extends Migration
{
    public function up()
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 30)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->string('setting_key', 100);
            $table->string('setting_value', 255);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->unique(['clinic_id', 'setting_key'], 'uq_clinic_setting');
        });
    }

    public function down()
    {
        Schema::dropIfExists('clinic_settings');
        Schema::dropIfExists('clinics');
    }
}
