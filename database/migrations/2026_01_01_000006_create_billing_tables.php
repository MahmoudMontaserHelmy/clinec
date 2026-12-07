<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBillingTables extends Migration
{
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->decimal('subtotal', 10, 2)->default(0.00);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('balance_due', 10, 2)->default(0.00);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'refunded', 'void'])->default('unpaid');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'status', 'created_at'], 'idx_inv_status_date');
            $table->index(['doctor_id', 'created_at'], 'idx_inv_doctor_date');
            $table->index('patient_id', 'idx_inv_patient');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('description', 200);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 10, 2);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['cash', 'card', 'bank_transfer', 'wallet'])->default('cash');
            $table->string('reference_no', 80)->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at')->useCurrent();
            $table->string('notes', 255)->nullable();

            $table->index(['clinic_id', 'paid_at'], 'idx_pay_date');
            $table->index('invoice_id', 'idx_pay_invoice');
        });

        Schema::create('daily_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->restrictOnDelete();
            $table->date('closure_date');
            $table->decimal('total_cash', 10, 2)->default(0.00);
            $table->decimal('total_card', 10, 2)->default(0.00);
            $table->decimal('total_transfer', 10, 2)->default(0.00);
            $table->decimal('total_revenue', 10, 2)->default(0.00);
            $table->decimal('total_expenses', 10, 2)->default(0.00);
            $table->decimal('net_amount', 10, 2)->default(0.00);
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamp('closed_at')->useCurrent();

            $table->unique(['clinic_id', 'closure_date'], 'uq_clinic_closure_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_closures');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
}
