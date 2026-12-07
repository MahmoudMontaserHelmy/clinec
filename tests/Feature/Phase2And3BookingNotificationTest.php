<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicNotification;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\ClinicDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2And3BookingNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicDemoSeeder::class);
    }

    public function test_reception_can_book_and_notify_only_target_doctor_with_conflict_protection()
    {
        $reception = User::where('email', 'reception@clinic.local')->firstOrFail();
        $drKarim = Doctor::whereHas('user', fn ($q) => $q->where('email', 'karim@clinic.local'))->firstOrFail();
        $drMona = Doctor::whereHas('user', fn ($q) => $q->where('email', 'mona@clinic.local'))->firstOrFail();
        $patient = Patient::firstOrFail();

        $slotTime = now()->addHours(2)->format('Y-m-d H:i:s');

        $this->actingAs($reception)->post(route('appointments.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $drKarim->id,
            'visit_type' => 'examination',
            'booking_mode' => 'scheduled',
            'scheduled_at' => $slotTime,
            'idempotency_key' => 'test-book-1',
        ])->assertSessionHasNoErrors();

        $appt = Appointment::firstOrFail();
        $this->assertEquals(1, $appt->queue_number);
        $this->assertEquals('booked', $appt->status);

        // Doctor Karim received 1 notification; Doctor Mona received 0.
        $this->assertEquals(1, ClinicNotification::where('recipient_user_id', $drKarim->user_id)->count());
        $this->assertEquals(0, ClinicNotification::where('recipient_user_id', $drMona->user_id)->count());

        // Overlapping appointment for same doctor is rejected.
        $this->actingAs($reception)->post(route('appointments.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $drKarim->id,
            'visit_type' => 'examination',
            'booking_mode' => 'scheduled',
            'scheduled_at' => $slotTime,
        ])->assertSessionHasErrors('scheduled_at');

        // Arrival triggers another notification for Doctor Karim.
        $this->actingAs($reception)->post(route('appointments.arrive', $appt))->assertSessionHasNoErrors();
        $this->assertEquals('waiting', $appt->fresh()->status);
        $this->assertEquals(2, ClinicNotification::where('recipient_user_id', $drKarim->user_id)->count());

        // Mute toggle persists on user.
        $this->actingAs($drKarim->user)
            ->patchJson('/api/v1/notifications/mute')
            ->assertOk()
            ->assertJson(['muted' => true]);
    }
}
