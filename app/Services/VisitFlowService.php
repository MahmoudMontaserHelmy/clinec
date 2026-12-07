<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\LabRadiologyRequest;
use App\Models\User;
use App\Models\Visit;
use App\Models\VitalSign;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates nurse vitals triage, patient call-in, consultation, and end-of-visit auto-queue progression.
 */
class VisitFlowService
{
    private NotificationService $notifications;
    private AuditService $audit;

    public function __construct(NotificationService $notifications, AuditService $audit)
    {
        $this->notifications = $notifications;
        $this->audit = $audit;
    }

    /**
     * Record patient vital signs and mark appointment as vitals_ready.
     */
    public function recordVitals(Appointment $appointment, array $data, User $nurse): VitalSign
    {
        if (!in_array($appointment->status, [
            Appointment::STATUS_BOOKED,
            Appointment::STATUS_WAITING,
            Appointment::STATUS_VITALS_READY,
            Appointment::STATUS_IN_CONSULTATION,
        ], true)) {
            throw ValidationException::withMessages(['status' => 'لا يمكن تسجيل العلامات الحيوية لهذه الحالة.']);
        }

        $vitals = DB::transaction(function () use ($appointment, $data, $nurse) {
            $vitals = VitalSign::create([
                'clinic_id' => $appointment->clinic_id,
                'appointment_id' => $appointment->id,
                'visit_id' => $appointment->visit ? $appointment->visit->id : null,
                'patient_id' => $appointment->patient_id,
                'recorded_by' => $nurse->id,
                'bp_systolic' => $data['bp_systolic'] ?? null,
                'bp_diastolic' => $data['bp_diastolic'] ?? null,
                'temperature' => $data['temperature'] ?? null,
                'pulse' => $data['pulse'] ?? null,
                'respiratory_rate' => $data['respiratory_rate'] ?? null,
                'weight' => $data['weight'] ?? null,
                'height' => $data['height'] ?? null,
                'blood_sugar' => $data['blood_sugar'] ?? null,
                'spo2' => $data['spo2'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_at' => now(),
            ]);

            if (in_array($appointment->status, [Appointment::STATUS_BOOKED, Appointment::STATUS_WAITING], true)) {
                $appointment->update([
                    'status' => Appointment::STATUS_VITALS_READY,
                    'arrived_at' => $appointment->arrived_at ?: now(),
                    'vitals_at' => now(),
                ]);
            }

            return $vitals;
        });

        $this->audit->log('vitals.record', 'VitalSign', $vitals->id, null, [
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
        ], $nurse);

        $this->notifications->notifyDoctorOnAppointmentEvent($appointment->fresh(), 'vitals.recorded', $nurse);

        return $vitals;
    }

    /**
     * Nurse clicks "تم الاستدعاء" (or doctor opens patient directly) to move patient into consultation.
     */
    public function callInPatient(Appointment $appointment, User $actor): Visit
    {
        $visit = DB::transaction(function () use ($appointment) {
            $lockedAppt = Appointment::lockForUpdate()->findOrFail($appointment->id);

            if ($lockedAppt->status === Appointment::STATUS_IN_CONSULTATION && $lockedAppt->visit) {
                return $lockedAppt->visit;
            }

            if (!in_array($lockedAppt->status, [
                Appointment::STATUS_BOOKED,
                Appointment::STATUS_WAITING,
                Appointment::STATUS_VITALS_READY,
            ], true)) {
                throw ValidationException::withMessages(['status' => 'المريض ليس في قائمة الانتظار.']);
            }

            $alreadyInRoom = Appointment::where('doctor_id', $lockedAppt->doctor_id)
                ->whereDate('queue_date', $lockedAppt->queue_date)
                ->where('status', Appointment::STATUS_IN_CONSULTATION)
                ->where('id', '!=', $lockedAppt->id)
                ->exists();

            if ($alreadyInRoom) {
                throw ValidationException::withMessages([
                    'status' => 'يوجد مريض آخر داخل غرفة الكشف حالياً، يجب إنهاء الكشف الحالي أولاً.',
                ]);
            }

            $lockedAppt->update([
                'status' => Appointment::STATUS_IN_CONSULTATION,
                'arrived_at' => $lockedAppt->arrived_at ?: now(),
                'called_at' => now(),
            ]);

            $visit = Visit::firstOrCreate(
                ['appointment_id' => $lockedAppt->id],
                [
                    'clinic_id' => $lockedAppt->clinic_id,
                    'patient_id' => $lockedAppt->patient_id,
                    'doctor_id' => $lockedAppt->doctor_id,
                    'status' => 'open',
                    'started_at' => now(),
                ]
            );

            VitalSign::where('appointment_id', $lockedAppt->id)
                ->whereNull('visit_id')
                ->update(['visit_id' => $visit->id]);

            return $visit;
        });

        $this->audit->log('appointment.call_in', 'Appointment', $appointment->id, null, [
            'visit_id' => $visit->id,
        ], $actor);

        if ($actor->role === User::ROLE_NURSE) {
            $this->notifications->notifyDoctorPatientCalledIn($appointment->fresh(), $actor);
        } else {
            $this->notifications->broadcastQueueUpdated($appointment->clinic_id, $appointment->doctor_id);
        }

        return $visit;
    }

    /**
     * Doctor completes consultation -> sets ended_at -> picks next waiting patient -> notifies nurses (idempotent).
     */
    public function completeVisit(Visit $visit, array $clinicalData, User $doctorUser, ?string $idempotencyKey = null): array
    {
        $alreadyCompleted = false;

        $result = DB::transaction(function () use ($visit, $clinicalData, &$alreadyCompleted) {
            $lockedVisit = Visit::lockForUpdate()->findOrFail($visit->id);
            $appointment = Appointment::lockForUpdate()->findOrFail($lockedVisit->appointment_id);

            if ($lockedVisit->status === 'completed') {
                $alreadyCompleted = true;
                return ['visit' => $lockedVisit, 'next' => null];
            }

            $endedAt = now();
            $durationSeconds = $lockedVisit->started_at
                ? max(1, $endedAt->diffInSeconds($lockedVisit->started_at))
                : null;

            $lockedVisit->update([
                'chief_complaint' => $clinicalData['chief_complaint'] ?? $lockedVisit->chief_complaint,
                'diagnosis' => $clinicalData['diagnosis'] ?? $lockedVisit->diagnosis,
                'clinical_notes' => $clinicalData['clinical_notes'] ?? $lockedVisit->clinical_notes,
                'prescription_text' => $clinicalData['prescription_text'] ?? $lockedVisit->prescription_text,
                'follow_up_date' => $clinicalData['follow_up_date'] ?? $lockedVisit->follow_up_date,
                'status' => 'completed',
                'ended_at' => $endedAt,
                'duration_seconds' => $durationSeconds,
            ]);

            $appointment->update([
                'status' => Appointment::STATUS_COMPLETED,
                'completed_at' => $endedAt,
            ]);

            // Auto-select next patient: prioritize vitals_ready, then waiting, ordered by queue_number.
            $nextAppointment = Appointment::with('patient')
                ->where('doctor_id', $lockedVisit->doctor_id)
                ->whereDate('queue_date', $appointment->queue_date)
                ->whereIn('status', [Appointment::STATUS_VITALS_READY, Appointment::STATUS_WAITING])
                ->orderByRaw("CASE WHEN status = 'vitals_ready' THEN 0 ELSE 1 END")
                ->orderBy('queue_number')
                ->lockForUpdate()
                ->first();

            return ['visit' => $lockedVisit->fresh(), 'next' => $nextAppointment];
        });

        if (!$alreadyCompleted) {
            $this->audit->log('visit.complete', 'Visit', $visit->id, ['status' => 'open'], [
                'status' => 'completed',
                'next_appointment_id' => $result['next'] ? $result['next']->id : null,
            ], $doctorUser);

            $this->notifications->notifyNursesOnVisitCompleted(
                $result['visit'],
                $result['next'],
                $doctorUser,
                $idempotencyKey
            );
        }

        return [
            'visit' => $result['visit'],
            'next_appointment' => $result['next'],
            'idempotent_replay' => $alreadyCompleted,
        ];
    }

    public function addLabRadiologyRequest(Visit $visit, array $data, User $doctorUser): LabRadiologyRequest
    {
        $req = LabRadiologyRequest::create([
            'clinic_id' => $visit->clinic_id,
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'doctor_id' => $visit->doctor_id,
            'request_type' => $data['request_type'],
            'title' => $data['title'],
            'instructions' => $data['instructions'] ?? null,
            'status' => 'requested',
        ]);

        $this->audit->log('visit.request_created', 'LabRadiologyRequest', $req->id, null, $data, $doctorUser);

        return $req;
    }
}
