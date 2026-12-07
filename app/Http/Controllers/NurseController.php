<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\NotificationEscalation;
use App\Services\VisitFlowService;
use Illuminate\Http\Request;

class NurseController extends Controller
{
    public function dashboard(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $today = today()->toDateString();

        $appointments = Appointment::with(['patient', 'doctor.user', 'vitalSign'])
            ->where('clinic_id', $clinicId)
            ->whereDate('queue_date', $today)
            ->whereIn('status', [
                Appointment::STATUS_BOOKED,
                Appointment::STATUS_WAITING,
                Appointment::STATUS_VITALS_READY,
                Appointment::STATUS_IN_CONSULTATION,
            ])
            ->orderByRaw("CASE status WHEN 'in_consultation' THEN 0 WHEN 'vitals_ready' THEN 1 WHEN 'waiting' THEN 2 ELSE 3 END")
            ->orderBy('queue_number')
            ->get();

        $pendingCalls = NotificationEscalation::with(['nextAppointment.patient', 'completedVisit.doctor.user'])
            ->where('clinic_id', $clinicId)
            ->whereIn('status', ['pending', 'max_attempts_reached'])
            ->latest('created_at')
            ->get();

        return view('nurse.dashboard', compact('appointments', 'pendingCalls'));
    }

    public function queueJson(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $today = today()->toDateString();

        $appointments = Appointment::with(['patient', 'doctor.user', 'vitalSign'])
            ->where('clinic_id', $clinicId)
            ->whereDate('queue_date', $today)
            ->whereIn('status', [
                Appointment::STATUS_BOOKED,
                Appointment::STATUS_WAITING,
                Appointment::STATUS_VITALS_READY,
                Appointment::STATUS_IN_CONSULTATION,
            ])
            ->orderBy('queue_number')
            ->get();

        $pendingCalls = NotificationEscalation::with(['nextAppointment.patient', 'completedVisit.doctor.user'])
            ->where('clinic_id', $clinicId)
            ->whereIn('status', ['pending', 'max_attempts_reached'])
            ->latest('created_at')
            ->get();

        return response()->json([
            'appointments' => $appointments,
            'pending_calls' => $pendingCalls,
        ]);
    }

    public function storeVitals(Request $request, Appointment $appointment, VisitFlowService $flow)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);

        $data = $request->validate([
            'bp_systolic' => ['nullable', 'integer', 'min:40', 'max:300'],
            'bp_diastolic' => ['nullable', 'integer', 'min:20', 'max:200'],
            'temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'pulse' => ['nullable', 'integer', 'min:25', 'max:250'],
            'respiratory_rate' => ['nullable', 'integer', 'min:5', 'max:80'],
            'weight' => ['nullable', 'numeric', 'min:1', 'max:400'],
            'height' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'blood_sugar' => ['nullable', 'numeric', 'min:10', 'max:900'],
            'spo2' => ['nullable', 'integer', 'min:30', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $flow->recordVitals($appointment, $data, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', "تم تسجيل العلامات الحيوية للمريض {$appointment->patient->full_name} وإشعار الطبيب.");
    }

    public function callIn(Request $request, Appointment $appointment, VisitFlowService $flow)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);

        $visit = $flow->callInPatient($appointment, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['visit_id' => $visit->id, 'status' => 'in_consultation']);
        }

        return back()->with('success', "تم استدعاء المريض {$appointment->patient->full_name} وإبلاغ الطبيب.");
    }
}
