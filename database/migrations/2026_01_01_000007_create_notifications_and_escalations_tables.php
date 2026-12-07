<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotificationsAndEscalationsTables extends Migration
{
    public function up()
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 80);
            $table->string('title', 200);
            $table->text('body');
            $table->json('data')->nullable();
            $table->string('action_url', 255)->nullable();
            $table->string('sound_type', 50)->default('default');
            $table->enum('priority', ['normal', 'high', 'urgent'])->default('normal');
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['recipient_user_id', 'read_at', 'created_at'], 'idx_notif_user_unread');
            $table->index(['clinic_id', 'type', 'created_at'], 'idx_notif_clinic_type');
        });

        Schema::create('notification_escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->foreignId('completed_visit_id')->unique()->constrained('visits')->cascadeOnDelete();
            $table->foreignId('next_appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->enum('status', ['pending', 'acknowledged', 'cancelled', 'max_attempts_reached'])->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(3);
            $table->unsignedSmallInteger('escalate_after_seconds')->default(120);
            $table->timestamp('next_trigger_at');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'next_trigger_at'], 'idx_esc_pending');
        });
    }

    public function down()
    {
        Schema::dropIfExists('notification_escalations');
        Schema::dropIfExists('notifications');
    }
}
