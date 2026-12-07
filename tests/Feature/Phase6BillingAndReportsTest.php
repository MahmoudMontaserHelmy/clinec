<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DailyClosure;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\ClinicDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6BillingAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicDemoSeeder::class);
    }

    public function test_invoice_partial_payment_daily_closure_and_reports()
    {
        $reception = User::where('email', 'reception@clinic.local')->firstOrFail();
        $admin = User::where('email', 'admin@clinic.local')->firstOrFail();
        $drKarim = Doctor::whereHas('user', fn ($q) => $q->where('email', 'karim@clinic.local'))->firstOrFail();
        $patient = Patient::firstOrFail();

        $this->actingAs($reception)->post(route('appointments.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $drKarim->id,
            'visit_type' => 'examination',
            'booking_mode' => 'walk_in',
            'price' => 300,
        ]);

        $appt = Appointment::firstOrFail();

        // Create invoice & record partial payment (100 of 300).
        $this->actingAs($reception)->post(route('billing.create-from-appointment', $appt))->assertRedirect();
        $invoice = Invoice::firstOrFail();
        $this->assertEquals(300.0, (float) $invoice->total_amount);

        $this->actingAs($reception)->post(route('billing.payments.store', $invoice), [
            'amount' => 100,
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertEquals('partial', $invoice->status);
        $this->assertEquals(200.0, (float) $invoice->balance_due);

        // Close daily cash with 20 expenses -> net 80.
        $this->actingAs($reception)->post(route('billing.close-daily'), [
            'closure_date' => today()->toDateString(),
            'total_expenses' => 20,
        ])->assertSessionHasNoErrors();

        $closure = DailyClosure::firstOrFail();
        $this->assertEquals(100.0, (float) $closure->total_cash);
        $this->assertEquals(80.0, (float) $closure->net_amount);

        // Admin can view reports; reception cannot (403).
        $this->actingAs($reception)->get(route('reports.index'))->assertStatus(403);
        $this->actingAs($admin)->get(route('reports.index'))->assertOk()->assertSee('تقرير الأداء والإيرادات لكل طبيب');
    }
}
