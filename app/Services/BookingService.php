<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles appointment scheduling, conflict detection, daily queue numbering, and state transitions.
 */
class BookingService
{
    private AuditService $audit;
    private ?NotificationService $notifications;

    public function __construct(AuditService $audit, ?NotificationService $notifications = null)
    {
        $this->audit = $audit;
        $this->notifications = $notifications;
    }

    /**
     * Create a scheduled or walk-in appointment with slot conflict protection and atomic queue numbering.
     */
    public function createAppointment(array $data, User $actor): Appointment
    {
        $doctor = Doctor::with('user')->where('clinic_id', $actor->clinic_id)->findOrFail($data['doctor_id']);
        $patient = Patient::where('clinic_id', $actor->clinic_id)->findOrFail($data['patient_id']);
        $service = !empty($data['service_id'])
            ? Service::where('clinic_id', $actor->clinic_id)->find($data['service_id'])
            : null;

        $bookingMode = $data['booking_mode'] ?? 'scheduled';
        $scheduledAt = !empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : now();
        $queueDate = $scheduledAt->toDateString();

        $appointment = DB::transaction(function () use ($data, $actor, $doctor, $patient, $service, $bookingMode, $scheduledAt, $queueDate) {
            if ($bookingMode === 'scheduled') {
                $this->assertNoSlotConflict($doctor, $scheduledAt);
            }

            // Lock existing queue rows for this doctor and date so queue numbers never collide.
            $maxQueue = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('queue_date', $queueDate)
                ->lockForUpdate()
                ->max('queue_number');

            $nextQueueNumber = ((int) $maxQueue) + 1;

            $price = isset($data['price']) && $data['price'] !== ''
                ? (float) $data['price']
                : ($service ? (float) $service->default_price : (
                    ($data['visit_type'] ?? 'examination') === 'followup'
                        ? (float) $doctor->followup_fee
                        : (float) $doctor->consultation_fee
                ));

            $initialStatus = $bookingMode === 'walk_in'
                ? Appointment::STATUS_WAITING
                : Appointment::STATUS_BOOKED;

            return Appointment::create([
                'clinic_id' => $actor->clinic_id,
                'appointment_code' => 'APT-' . $scheduledAt->format('Ymd') . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'service_id' => $service ? $service->id : null,
                'visit_type' => $data['visit_type'] ?? 'examination',
                'booking_mode' => $bookingMode,
                'queue_date' => $queueDate,
                'queue_number' => $nextQueueNumber,
                'scheduled_at' => $bookingMode === 'scheduled' ? $scheduledAt : now(),
                'status' => $initialStatus,
                'price' => $price,
                'arrived_at' => $initialStatus === Appointment::STATUS_WAITING ? now() : null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
        });

        $appointment->load(['patient', 'doctor.user', 'service']);
        $this->audit->log('appointment.create', 'Appointment', $appointment->id, null, [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'queue_number' => $appointment->queue_number,
            'booking_mode' => $bookingMode,
        ], $actor);

        if ($this->notifications) {
            $this->notifications->notifyDoctorOnAppointmentEvent($appointment, 'appointment.created', $actor, $data['idempotency_key'] ?? null);
        }

        return $appointment;
    }

    /**
     * Mark a booked patient as arrived in the waiting area.
     */
    public function markArrived(Appointment $appointment, User $actor): Appointment
    {
        if ($appointment->status !== Appointment::STATUS_BOOKED) {
            throw ValidationException::withMessages([
                'status' => 'لا يمكن تسجيل الوصول إلا للحجوزات التي حالتها "محجوز".',
            ]);
        }

        $appointment->update([
            'status' => Appointment::STATUS_WAITING,
            'arrived_at' => now(),
        ]);

        $appointment->load(['patient', 'doctor.user']);
        $this->audit->log('appointment.arrived', 'Appointment', $appointment->id, ['status' => 'booked'], ['status' => 'waiting'], $actor);

        if ($this->notifications) {
            $this->notifications->notifyDoctorOnAppointmentEvent($appointment, 'patient.arrived', $actor);
            $this->notifications->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);
        }

        return $appointment;
    }

    /**
     * Reschedule an appointment while checking for doctor slot conflicts.
     */
    public function reschedule(Appointment $appointment, Carbon $newTime, User $actor): Appointment
    {
        if (in_array($appointment->status, [Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages(['status' => 'لا يمكن تعديل موعد مكتمل أو ملغي.']);
        }

        $doctor = $appointment->doctor;

        DB::transaction(function () use ($appointment, $doctor, $newTime) {
            $this->assertNoSlotConflict($doctor, $newTime, $appointment->id);

            $newDate = $newTime->toDateString();
            $queueNumber = $appointment->queue_number;

            if ($appointment->queue_date->toDateString() !== $newDate) {
                $maxQueue = Appointment::where('doctor_id', $doctor->id)
                    ->whereDate('queue_date', $newDate)
                    ->lockForUpdate()
                    ->max('queue_number');
                $queueNumber = ((int) $maxQueue) + 1;
            }

            $appointment->update([
                'scheduled_at' => $newTime,
                'queue_date' => $newDate,
                'queue_number' => $queueNumber,
            ]);
        });

        $appointment->load(['patient', 'doctor.user']);
        $this->audit->log('appointment.reschedule', 'Appointment', $appointment->id, null, ['scheduled_at' => $newTime->toDateTimeString()], $actor);

        if ($this->notifications) {
            $this->notifications->notifyDoctorOnAppointmentEvent($appointment, 'appointment.rescheduled', $actor);
            $this->notifications->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);
        }

        return $appointment;
    }

    /**
     * Cancel an appointment and notify the assigned doctor.
     */
    public function cancel(Appointment $appointment, ?string $reason, User $actor): Appointment
    {
        if (in_array($appointment->status, [Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages(['status' => 'لا يمكن إلغاء موعد مكتمل أو ملغي بالفعل.']);
        }

        $oldStatus = $appointment->status;
        $appointment->update([
            'status' => Appointment::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);

        $appointment->load(['patient', 'doctor.user']);
        $this->audit->log('appointment.cancel', 'Appointment', $appointment->id, ['status' => $oldStatus], ['status' => 'cancelled', 'reason' => $reason], $actor);

        if ($this->notifications) {
            $this->notifications->notifyDoctorOnAppointmentEvent($appointment, 'appointment.cancelled', $actor);
            $this->notifications->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);
        }

        return $appointment;
    }

    /**
     * Mark patient as no-show.
     */
    public function markNoShow(Appointment $appointment, User $actor): Appointment
    {
        if (!in_array($appointment->status, [Appointment::STATUS_BOOKED, Appointment::STATUS_WAITING], true)) {
            throw ValidationException::withMessages(['status' => 'الحالة الحالية لا تسمح بتسجيل عدم الحضور.']);
        }

        $appointment->update(['status' => Appointment::STATUS_NO_SHOW]);
        $this->audit->log('appointment.no_show', 'Appointment', $appointment->id, null, ['status' => 'no_show'], $actor);

        if ($this->notifications) {
            $this->notifications->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);
        }

        return $appointment;
    }

    /**
     * Ensure no overlapping active appointment exists for the doctor within their slot window.
     */
    private function assertNoSlotConflict(Doctor $doctor, Carbon $targetTime, ?int $ignoreAppointmentId = null): void
    {
        $slotMinutes = max(5, (int) $doctor->consultation_slot_minutes);
        $windowStart = $targetTime->copy()->subMinutes($slotMinutes - 1);
        $windowEnd = $targetTime->copy()->addMinutes($slotMinutes - 1);

        $conflict = Appointment::where('doctor_id', $doctor->id)
            ->where('booking_mode', 'scheduled')
            ->whereIn('status', [
                Appointment::STATUS_BOOKED,
                Appointment::STATUS_WAITING,
                Appointment::STATUS_VITALS_READY,
                Appointment::STATUS_IN_CONSULTATION,
            ])
            ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
            ->when($ignoreAppointmentId, fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'scheduled_at' => "يوجد تعارض في الموعد مع حجز آخر لنفس الطبيب خلال فترة {$slotMinutes} دقيقة.",
            ]);
        }
    }
}
