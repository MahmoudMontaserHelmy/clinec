<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicNotification;
use App\Models\ClinicSetting;
use App\Models\NotificationEscalation;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orchestrates persistent clinic notifications, idempotency, real-time room delivery, and nurse escalations.
 */
class NotificationService
{
    private RealtimeBroadcaster $broadcaster;

    public function __construct(RealtimeBroadcaster $broadcaster)
    {
        $this->broadcaster = $broadcaster;
    }

    /**
     * Send notification to the assigned doctor for booking, arrival, vitals, reschedule, or cancellation.
     */
    public function notifyDoctorOnAppointmentEvent(
        Appointment $appointment,
        string $eventType,
        ?User $actor = null,
        ?string $idempotencyKey = null
    ): ?ClinicNotification {
        $appointment->loadMissing(['patient', 'doctor.user']);
        $doctorUser = $appointment->doctor ? $appointment->doctor->user : null;

        if (!$doctorUser) {
            return null;
        }

        $meta = $this->doctorEventMeta($appointment, $eventType);
        $effectiveKey = $idempotencyKey ?: "{$eventType}:appt:{$appointment->id}:v:" . ($appointment->updated_at ? $appointment->updated_at->timestamp : time());

        if ($existing = ClinicNotification::where('idempotency_key', $effectiveKey)->first()) {
            return $existing;
        }

        $notification = ClinicNotification::create([
            'id' => (string) Str::uuid(),
            'clinic_id' => $appointment->clinic_id,
            'recipient_user_id' => $doctorUser->id,
            'sender_user_id' => $actor ? $actor->id : null,
            'type' => $eventType,
            'title' => $meta['title'],
            'body' => $meta['body'],
            'data' => [
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'patient_name' => $appointment->patient->full_name,
                'visit_type' => $appointment->visit_type,
                'visit_type_label' => $appointment->visit_type_label,
                'scheduled_at' => $appointment->scheduled_at ? $appointment->scheduled_at->format('Y-m-d H:i') : null,
                'queue_number' => $appointment->queue_number,
                'status' => $appointment->status,
            ],
            'action_url' => route('patients.show', $appointment->patient_id) . '?appointment_id=' . $appointment->id,
            'sound_type' => $meta['sound'],
            'priority' => $meta['priority'],
            'idempotency_key' => $effectiveKey,
        ]);

        $unreadCount = ClinicNotification::where('recipient_user_id', $doctorUser->id)->whereNull('read_at')->count();

        $this->broadcaster->emit(
            [
                "clinic.{$appointment->clinic_id}.doctor.{$appointment->doctor_id}",
                "user.{$doctorUser->id}",
            ],
            $eventType,
            $this->formatForWire($notification, $unreadCount)
        );

        $this->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);

        return $notification;
    }

    /**
     * Triggered when a doctor completes a visit: notifies all clinic nurses with next patient or empty-queue notice.
     */
    public function notifyNursesOnVisitCompleted(
        Visit $completedVisit,
        ?Appointment $nextAppointment,
        User $doctorUser,
        ?string $baseIdempotencyKey = null
    ): void {
        $clinicId = $completedVisit->clinic_id;
        $nurses = User::where('clinic_id', $clinicId)
            ->where('role', User::ROLE_NURSE)
            ->where('is_active', true)
            ->get();

        $escalationSeconds = (int) ClinicSetting::getValue(
            $clinicId,
            'nurse_escalation_seconds',
            config('clinic.notifications.default_nurse_escalation_seconds', 120)
        );
        $maxAttempts = (int) ClinicSetting::getValue(
            $clinicId,
            'max_escalation_attempts',
            config('clinic.notifications.default_max_escalation_attempts', 3)
        );

        if ($nextAppointment) {
            $nextAppointment->loadMissing('patient');
            $title = 'الكشف انتهى — أدخل المريض التالي';
            $body = "{$doctorUser->name}: الكشف انتهى، أدخل المريض التالي: {$nextAppointment->patient->full_name} — دور رقم #{$nextAppointment->queue_number}";
            $event = 'visit.ended.next_patient';
            $sound = 'call_next';
            $priority = 'high';
            $actionUrl = route('nurse.dashboard');
            $data = [
                'completed_visit_id' => $completedVisit->id,
                'doctor_id' => $completedVisit->doctor_id,
                'doctor_name' => $doctorUser->name,
                'next_appointment_id' => $nextAppointment->id,
                'next_patient_id' => $nextAppointment->patient_id,
                'next_patient_name' => $nextAppointment->patient->full_name,
                'next_queue_number' => $nextAppointment->queue_number,
                'requires_ack' => true,
                'escalation_seconds' => $escalationSeconds,
            ];

            NotificationEscalation::firstOrCreate(
                ['completed_visit_id' => $completedVisit->id],
                [
                    'clinic_id' => $clinicId,
                    'next_appointment_id' => $nextAppointment->id,
                    'status' => 'pending',
                    'attempts' => 0,
                    'max_attempts' => max(1, $maxAttempts),
                    'escalate_after_seconds' => max(10, $escalationSeconds),
                    'next_trigger_at' => now()->addSeconds(max(10, $escalationSeconds)),
                    'created_at' => now(),
                ]
            );
        } else {
            $title = 'الكشف انتهى — لا يوجد مرضى في الانتظار';
            $body = "{$doctorUser->name}: تم إنهاء الكشف، لا يوجد مرضى في قائمة الانتظار حالياً.";
            $event = 'visit.ended.queue_empty';
            $sound = 'queue_empty';
            $priority = 'normal';
            $actionUrl = route('nurse.dashboard');
            $data = [
                'completed_visit_id' => $completedVisit->id,
                'doctor_id' => $completedVisit->doctor_id,
                'doctor_name' => $doctorUser->name,
                'requires_ack' => false,
            ];
        }

        $firstWirePayload = null;
        foreach ($nurses as $nurse) {
            $key = ($baseIdempotencyKey ?: "visit:{$completedVisit->id}:end") . ":nurse:{$nurse->id}";
            if (ClinicNotification::where('idempotency_key', $key)->exists()) {
                continue;
            }

            $notif = ClinicNotification::create([
                'id' => (string) Str::uuid(),
                'clinic_id' => $clinicId,
                'recipient_user_id' => $nurse->id,
                'sender_user_id' => $doctorUser->id,
                'type' => $event,
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'action_url' => $actionUrl,
                'sound_type' => $sound,
                'priority' => $priority,
                'idempotency_key' => $key,
            ]);

            if ($firstWirePayload === null) {
                $firstWirePayload = $this->formatForWire($notif, null);
            }
        }

        if ($firstWirePayload !== null) {
            $this->broadcaster->emit(
                ["clinic.{$clinicId}.nurses"],
                $event,
                $firstWirePayload
            );
        }

        $this->broadcastQueueUpdated($clinicId, $completedVisit->doctor_id);
    }

    /**
     * Acknowledge pending nurse escalation and notify the doctor that the next patient entered consultation.
     */
    public function notifyDoctorPatientCalledIn(Appointment $appointment, User $nurseUser): ClinicNotification
    {
        $appointment->loadMissing(['patient', 'doctor.user']);

        NotificationEscalation::where('next_appointment_id', $appointment->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'acknowledged',
                'acknowledged_by' => $nurseUser->id,
                'acknowledged_at' => now(),
            ]);

        $now = now();
        ClinicNotification::where('clinic_id', $appointment->clinic_id)
            ->where('type', 'visit.ended.next_patient')
            ->whereNull('acknowledged_at')
            ->where('data->next_appointment_id', $appointment->id)
            ->update(['acknowledged_at' => $now]);

        ClinicNotification::where('clinic_id', $appointment->clinic_id)
            ->where('type', 'visit.ended.next_patient')
            ->whereNull('read_at')
            ->where('data->next_appointment_id', $appointment->id)
            ->update(['read_at' => $now]);

        $doctorUser = $appointment->doctor->user;
        $key = "nurse:call-in:appt:{$appointment->id}";

        $notif = ClinicNotification::firstOrCreate(
            ['idempotency_key' => $key],
            [
                'id' => (string) Str::uuid(),
                'clinic_id' => $appointment->clinic_id,
                'recipient_user_id' => $doctorUser->id,
                'sender_user_id' => $nurseUser->id,
                'type' => 'nurse.patient_called',
                'title' => 'المريض التالي دخل الكشف',
                'body' => "{$nurseUser->name} استدعت المريض: {$appointment->patient->full_name} (دور #{$appointment->queue_number})",
                'data' => [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'patient_name' => $appointment->patient->full_name,
                    'queue_number' => $appointment->queue_number,
                ],
                'action_url' => route('doctor.dashboard'),
                'sound_type' => 'patient_entered',
                'priority' => 'normal',
            ]
        );

        $unreadCount = ClinicNotification::where('recipient_user_id', $doctorUser->id)->whereNull('read_at')->count();

        $this->broadcaster->emit(
            [
                "clinic.{$appointment->clinic_id}.doctor.{$appointment->doctor_id}",
                "user.{$doctorUser->id}",
            ],
            'nurse.patient_called',
            $this->formatForWire($notif, $unreadCount)
        );

        $this->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);

        return $notif;
    }

    /**
     * Re-alert nurses if they did not click "تم الاستدعاء" before the escalation timer elapsed.
     */
    public function processPendingEscalations(): int
    {
        $dueEscalations = NotificationEscalation::with(['nextAppointment.patient', 'completedVisit.doctor.user'])
            ->where('status', 'pending')
            ->where('next_trigger_at', '<=', now())
            ->get();

        $processed = 0;

        foreach ($dueEscalations as $esc) {
            if ($esc->nextAppointment && $esc->nextAppointment->status !== Appointment::STATUS_WAITING && $esc->nextAppointment->status !== Appointment::STATUS_VITALS_READY) {
                $esc->update(['status' => 'cancelled']);
                continue;
            }

            if ($esc->attempts >= $esc->max_attempts) {
                $esc->update(['status' => 'max_attempts_reached']);
                continue;
            }

            $attemptNumber = $esc->attempts + 1;
            $nurses = User::where('clinic_id', $esc->clinic_id)
                ->where('role', User::ROLE_NURSE)
                ->where('is_active', true)
                ->get();

            $doctorName = $esc->completedVisit->doctor->user->name ?? 'الطبيب';
            $patientName = $esc->nextAppointment->patient->full_name ?? '';
            $queueNumber = $esc->nextAppointment->queue_number ?? '';

            $wirePayload = null;
            foreach ($nurses as $nurse) {
                $key = "escalation:{$esc->id}:attempt:{$attemptNumber}:nurse:{$nurse->id}";
                if (ClinicNotification::where('idempotency_key', $key)->exists()) {
                    continue;
                }

                $notif = ClinicNotification::create([
                    'id' => (string) Str::uuid(),
                    'clinic_id' => $esc->clinic_id,
                    'recipient_user_id' => $nurse->id,
                    'sender_user_id' => null,
                    'type' => 'nurse.escalation_reminder',
                    'title' => "تذكير عاجل (#{$attemptNumber}): أدخل المريض التالي",
                    'body' => "{$doctorName} ينتظر دخول المريض: {$patientName} (دور #{$queueNumber})",
                    'data' => [
                        'escalation_id' => $esc->id,
                        'attempt' => $attemptNumber,
                        'next_appointment_id' => $esc->next_appointment_id,
                        'next_patient_name' => $patientName,
                        'next_queue_number' => $queueNumber,
                    ],
                    'action_url' => route('nurse.dashboard'),
                    'sound_type' => 'escalation_urgent',
                    'priority' => 'urgent',
                    'idempotency_key' => $key,
                ]);

                if ($wirePayload === null) {
                    $wirePayload = $this->formatForWire($notif, null);
                }
            }

            $esc->update([
                'attempts' => $attemptNumber,
                'status' => $attemptNumber >= $esc->max_attempts ? 'max_attempts_reached' : 'pending',
                'next_trigger_at' => now()->addSeconds($esc->escalate_after_seconds),
            ]);

            if ($wirePayload !== null) {
                $this->broadcaster->emit(["clinic.{$esc->clinic_id}.nurses"], 'nurse.escalation_reminder', $wirePayload);
            }

            $processed++;
        }

        return $processed;
    }

    /**
     * Broadcast live queue refresh event to Doctor, Nurse, and Reception rooms.
     */
    public function broadcastQueueUpdated(int $clinicId, int $doctorId): void
    {
        $this->broadcaster->emit(
            [
                "clinic.{$clinicId}.doctor.{$doctorId}",
                "clinic.{$clinicId}.nurses",
                "clinic.{$clinicId}.reception",
            ],
            'queue.updated',
            [
                'clinic_id' => $clinicId,
                'doctor_id' => $doctorId,
                'timestamp' => now()->toIso8601String(),
            ]
        );
    }

    private function doctorEventMeta(Appointment $appointment, string $eventType): array
    {
        $patientName = $appointment->patient->full_name;
        $typeLabel = $appointment->visit_type_label;
        $time = $appointment->scheduled_at ? $appointment->scheduled_at->format('H:i') : 'بالدور';
        $queue = $appointment->queue_number;

        switch ($eventType) {
            case 'appointment.cancelled':
                return [
                    'title' => 'تم إلغاء حجز مريض',
                    'body' => "تم إلغاء حجز {$patientName} ({$typeLabel}) — دور #{$queue}",
                    'sound' => 'urgent_cancel',
                    'priority' => 'high',
                ];
            case 'appointment.rescheduled':
                return [
                    'title' => 'تم تعديل ميعاد مريض',
                    'body' => "تعديل ميعاد {$patientName} ({$typeLabel}) إلى {$time} — دور #{$queue}",
                    'sound' => 'rescheduled',
                    'priority' => 'normal',
                ];
            case 'patient.arrived':
                return [
                    'title' => 'وصل مريض للعيادة',
                    'body' => "{$patientName} وصل إلى صالة الانتظار ({$typeLabel}) — دور #{$queue}",
                    'sound' => 'patient_arrived',
                    'priority' => 'normal',
                ];
            case 'vitals.recorded':
                return [
                    'title' => 'المريض جاهز بالعلامات الحيوية',
                    'body' => "تم تسجيل العلامات الحيوية للمريض {$patientName} — دور #{$queue}",
                    'sound' => 'vitals_ready',
                    'priority' => 'normal',
                ];
            case 'appointment.created':
            default:
                return [
                    'title' => 'حجز مريض جديد',
                    'body' => "{$patientName} — {$typeLabel} — الميعاد: {$time} — دور #{$queue}",
                    'sound' => 'new_booking',
                    'priority' => 'normal',
                ];
        }
    }

    public function formatForWire(ClinicNotification $notification, ?int $unreadCount): array
    {
        return [
            'notification_id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'body' => $notification->body,
            'sound' => $notification->sound_type,
            'priority' => $notification->priority,
            'unread_count' => $unreadCount,
            'data' => $notification->data,
            'action_url' => $notification->action_url,
            'created_at' => $notification->created_at ? $notification->created_at->toIso8601String() : now()->toIso8601String(),
        ];
    }
}
