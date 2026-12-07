<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DailyClosure;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles clinic invoicing, partial/full payments, patient debts, and daily cash closure.
 */
class BillingService
{
    private AuditService $audit;

    public function __construct(AuditService $audit)
    {
        $this->audit = $audit;
    }

    public function createFromAppointment(Appointment $appointment, User $actor, float $discount = 0.0): Invoice
    {
        if ($existing = Invoice::where('appointment_id', $appointment->id)->first()) {
            return $existing;
        }

        $appointment->loadMissing(['service', 'doctor.user']);

        $invoice = DB::transaction(function () use ($appointment, $actor, $discount) {
            $subtotal = (float) $appointment->price;
            $appliedDiscount = max(0.0, min($subtotal, $discount));
            $total = max(0.0, $subtotal - $appliedDiscount);

            $invoice = Invoice::create([
                'clinic_id' => $appointment->clinic_id,
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $appointment->doctor_id,
                'subtotal' => $subtotal,
                'discount' => $appliedDiscount,
                'total_amount' => $total,
                'paid_amount' => 0,
                'balance_due' => $total,
                'status' => $total <= 0 ? 'paid' : 'unpaid',
                'created_by' => $actor->id,
            ]);

            $desc = $appointment->service
                ? $appointment->service->name
                : ($appointment->visit_type_label . ' — ' . ($appointment->doctor->user->name ?? ''));

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'service_id' => $appointment->service_id,
                'description' => $desc,
                'quantity' => 1,
                'unit_price' => $subtotal,
                'total_price' => $subtotal,
            ]);

            return $invoice;
        });

        $this->audit->log('invoice.create', 'Invoice', $invoice->id, null, [
            'total_amount' => $invoice->total_amount,
            'patient_id' => $invoice->patient_id,
        ], $actor);

        return $invoice;
    }

    public function recordPayment(Invoice $invoice, array $data, User $actor): Payment
    {
        $amount = (float) $data['amount'];

        $payment = DB::transaction(function () use ($invoice, $data, $actor, $amount) {
            $locked = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($amount <= 0 || $amount > ((float) $locked->balance_due + 0.001)) {
                throw ValidationException::withMessages([
                    'amount' => 'المبلغ المدفوع يجب أن يكون أكبر من 0 ولا يتجاوز المتبقي المستحق.',
                ]);
            }

            $payment = Payment::create([
                'clinic_id' => $locked->clinic_id,
                'invoice_id' => $locked->id,
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_no' => $data['reference_no'] ?? null,
                'received_by' => $actor->id,
                'paid_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaid = round((float) $locked->paid_amount + $amount, 2);
            $newBalance = max(0, round((float) $locked->total_amount - $newPaid, 2));
            $status = $newBalance <= 0.001 ? 'paid' : 'partial';

            $locked->update([
                'paid_amount' => $newPaid,
                'balance_due' => $newBalance,
                'status' => $status,
            ]);

            return $payment;
        });

        $this->audit->log('payment.record', 'Payment', $payment->id, null, [
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'method' => $payment->payment_method,
        ], $actor);

        return $payment;
    }

    public function closeDay(int $clinicId, string $date, float $expenses, ?string $notes, User $actor): DailyClosure
    {
        $payments = Payment::where('clinic_id', $clinicId)
            ->whereDate('paid_at', $date)
            ->get();

        $totalCash = (float) $payments->where('payment_method', 'cash')->sum('amount');
        $totalCard = (float) $payments->where('payment_method', 'card')->sum('amount');
        $totalTransfer = (float) $payments->whereIn('payment_method', ['bank_transfer', 'wallet'])->sum('amount');
        $totalRevenue = $totalCash + $totalCard + $totalTransfer;
        $netAmount = $totalRevenue - max(0.0, $expenses);

        $closure = DailyClosure::updateOrCreate(
            ['clinic_id' => $clinicId, 'closure_date' => $date],
            [
                'total_cash' => $totalCash,
                'total_card' => $totalCard,
                'total_transfer' => $totalTransfer,
                'total_revenue' => $totalRevenue,
                'total_expenses' => max(0.0, $expenses),
                'net_amount' => $netAmount,
                'closed_by' => $actor->id,
                'notes' => $notes,
                'closed_at' => now(),
            ]
        );

        $this->audit->log('closure.daily', 'DailyClosure', $closure->id, null, [
            'closure_date' => $date,
            'total_revenue' => $totalRevenue,
            'net_amount' => $netAmount,
        ], $actor);

        return $closure;
    }
}
