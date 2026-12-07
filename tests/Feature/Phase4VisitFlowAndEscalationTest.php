<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicNotification;
use App\Models\Doctor;
use App\Models\NotificationEscalation;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4VisitFlowAndEscalationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicDemoSeeder::class);
    }

    public function test_full_visit_completion_next_patient_idempotency_escalation_and_empty_queue()
    {
        $reception = User::where('email', 'reception@clinic.local')->firstOrFail();
        $nurse = User::where('email', 'nurse1@clinic.local')->firstOrFail();
        $drKarim = Doctor::whereHas('user', fn ($q) => $q->where('email', 'karim@clinic.local'))->firstOrFail();
        $patients = Patient::take(2)->get();

        // 1. Book two walk-in patients.
        $this->actingAs($reception)->post(route('appointments.store'), [
            'patient_id' => $patients[0]->id,
            'doctor_id' => $drKarim->id,
            'visit_type' => 'examination',
            'booking_mode' => 'walk_in',
        ]);
        $this->actingAs($reception)->post(route('appointments.store'), [
            'patient_id' => $patients[1]->id,
            'doctor_id' => $drKarim->id,
            'visit_type' => 'followup',
            'booking_mode' => 'walk_in',
        ]);

        $appt1 = Appointment::where('queue_number', 1)->firstOrFail();
        $appt2 = Appointment::where('queue_number', 2)->firstOrFail();

        // 2. Nurse records vitals for patient 1 & calls in.
        $this->actingAs($nurse)->post(route('nurse.vitals.store', $appt1), [
            'bp_systolic' => 120,
            'bp_diastolic' => 80,
            'temperature' => 37.1,
            'pulse' => 76,
            'weight' => 75,
        ])->assertSessionHasNoErrors();
        $this->assertEquals('vitals_ready', $appt1->fresh()->status);

        $this->actingAs($nurse)->post(route('nurse.call-in', $appt1))->assertSessionHasNoErrors();
        $this->assertEquals('in_consultation', $appt1->fresh()->status);
        $visit1 = Visit::where('appointment_id', $appt1->id)->firstOrFail();

        // 3. Doctor completes visit 1 twice (double-click idempotency check).
        $payload = [
            'chief_complaint' => 'صداع مستمر',
            'diagnosis' => 'ارتفاع ضغط بسيط',
            'prescription_text' => 'قرص يومياً بعد الغداء',
            'idempotency_key' => 'end-visit-1-key',
        ];
        $this->actingAs($drKarim->user)->postJson(route('doctor.visits.complete', $visit1), $payload)->assertOk();
        $this->actingAs($drKarim->user)->postJson(route('doctor.visits.complete', $visit1), $payload)
            ->assertOk()
            ->assertJson(['idempotent_replay' => true]);

        $this->assertEquals('completed', $visit1->fresh()->status);
        $this->assertNotNull($visit1->fresh()->ended_at);
        $this->assertEquals(1, ClinicNotification::where('recipient_user_id', $nurse->id)->where('type', 'visit.ended.next_patient')->count());

        // 4. Simulate nurse delay -> trigger escalation check.
        $escalation = NotificationEscalation::where('completed_visit_id', $visit1->id)->firstOrFail();
        $escalation->update(['next_trigger_at' => now()->subSeconds(5)]);
        $this->artisan('clinic:check-escalations')->assertExitCode(0);

        $this->assertEquals(1, $escalation->fresh()->attempts);
        $this->assertEquals(1, ClinicNotification::where('recipient_user_id', $nurse->id)->where('type', 'nurse.escalation_reminder')->count());

        // 5. Nurse calls in patient 2 -> escalation acknowledged & doctor notified.
        $this->actingAs($nurse)->post(route('nurse.call-in', $appt2))->assertSessionHasNoErrors();
        $this->assertEquals('acknowledged', $escalation->fresh()->status);
        $this->assertEquals('in_consultation', $appt2->fresh()->status);

        $visit2 = Visit::where('appointment_id', $appt2->id)->firstOrFail();

        // 6. Doctor completes visit 2 -> empty queue notification sent to nurses.
        $this->actingAs($drKarim->user)->postJson(route('doctor.visits.complete', $visit2), [
            'diagnosis' => 'تحسن ملحوظ',
        ])->assertOk();

        $this->assertEquals(1, ClinicNotification::where('recipient_user_id', $nurse->id)->where('type', 'visit.ended.queue_empty')->count());
    }
}
