<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DailyClosure;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $status = $request->input('status', 'all');
        $today = today()->toDateString();

        $invoices = Invoice::with(['patient', 'doctor.user', 'payments'])
            ->where('clinic_id', $clinicId)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->filled('invoice_id'), fn ($q) => $q->where('id', (int) $request->input('invoice_id')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'today_collected' => Payment::where('clinic_id', $clinicId)->whereDate('paid_at', $today)->sum('amount'),
            'total_debts' => Invoice::where('clinic_id', $clinicId)->whereIn('status', ['unpaid', 'partial'])->sum('balance_due'),
            'today_cash' => Payment::where('clinic_id', $clinicId)->whereDate('paid_at', $today)->where('payment_method', 'cash')->sum('amount'),
            'today_card' => Payment::where('clinic_id', $clinicId)->whereDate('paid_at', $today)->where('payment_method', 'card')->sum('amount'),
        ];

        $closures = DailyClosure::with('closedBy')
            ->where('clinic_id', $clinicId)
            ->orderByDesc('closure_date')
            ->limit(10)
            ->get();

        return view('billing.index', compact('invoices', 'summary', 'closures', 'status', 'today'));
    }

    public function createFromAppointment(Request $request, Appointment $appointment, BillingService $billing)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);
        $invoice = $billing->createFromAppointment($appointment, $request->user(), (float) $request->input('discount', 0));

        return redirect()->route('billing.index', ['invoice_id' => $invoice->id])
            ->with('success', "تم إنشاء الفاتورة رقم {$invoice->invoice_number}.");
    }

    public function storePayment(Request $request, Invoice $invoice, BillingService $billing)
    {
        abort_if((int) $invoice->clinic_id !== (int) $request->user()->clinic_id, 403);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,wallet'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $billing->recordPayment($invoice, $data, $request->user());

        return back()->with('success', 'تم تسجيل الدفعة وتحديث رصيد الفاتورة.');
    }

    public function closeDaily(Request $request, BillingService $billing)
    {
        $data = $request->validate([
            'closure_date' => ['required', 'date'],
            'total_expenses' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $billing->closeDay(
            $request->user()->clinic_id,
            $data['closure_date'],
            (float) ($data['total_expenses'] ?? 0),
            $data['notes'] ?? null,
            $request->user()
        );

        return back()->with('success', "تم إغلاق اليومية لتاريخ {$data['closure_date']} بنجاح.");
    }

    public function printInvoice(Request $request, Invoice $invoice)
    {
        abort_if((int) $invoice->clinic_id !== (int) $request->user()->clinic_id, 403);
        $invoice->load(['patient', 'doctor.user', 'doctor.clinic', 'items', 'payments']);

        return view('billing.print', compact('invoice'));
    }
}
