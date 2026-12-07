<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Visit;
use App\Services\AuditService;
use App\Services\VisitFlowService;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $doctor = $user->doctorProfile;
        abort_if(!$doctor, 403, 'لا يوجد ملف طبيب مرتبط بهذا الحساب.');

        $today = today()->toDateString();

        $queue = Appointment::with(['patient', 'vitalSign', 'visit'])
            ->where('doctor_id', $doctor->id)
            ->whereDate('queue_date', $today)
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW])
            ->orderByRaw("CASE status WHEN 'in_consultation' THEN 0 WHEN 'vitals_ready' THEN 1 WHEN 'waiting' THEN 2 WHEN 'booked' THEN 3 ELSE 4 END")
            ->orderBy('queue_number')
            ->get();

        $activeAppointment = $queue->firstWhere('status', Appointment::STATUS_IN_CONSULTATION);
        $activeVisit = $activeAppointment ? $activeAppointment->visit()->with(['patient', 'vitalSigns.recorder', 'labRadiologyRequests', 'medicalFiles'])->first() : null;

        return view('doctor.dashboard', compact('doctor', 'queue', 'activeAppointment', 'activeVisit'));
    }

    public function queueJson(Request $request)
    {
        $doctor = $request->user()->doctorProfile;
        abort_if(!$doctor, 403);

        $queue = Appointment::with(['patient', 'vitalSign', 'visit'])
            ->where('doctor_id', $doctor->id)
            ->whereDate('queue_date', today()->toDateString())
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW])
            ->orderByRaw("CASE status WHEN 'in_consultation' THEN 0 WHEN 'vitals_ready' THEN 1 WHEN 'waiting' THEN 2 WHEN 'booked' THEN 3 ELSE 4 END")
            ->orderBy('queue_number')
            ->get();

        return response()->json([
            'queue' => $queue,
            'active' => $queue->firstWhere('status', Appointment::STATUS_IN_CONSULTATION),
        ]);
    }

    public function startAppointment(Request $request, Appointment $appointment, VisitFlowService $flow)
    {
        $doctor = $request->user()->doctorProfile;
        abort_if(!$doctor || (int) $appointment->doctor_id !== (int) $doctor->id, 403);

        $flow->callInPatient($appointment, $request->user());

        return redirect()->route('doctor.dashboard')->with('success', 'تم بدء الكشف الطبي للمريض.');
    }

    public function saveVisit(Request $request, Visit $visit, AuditService $audit)
    {
        $doctor = $request->user()->doctorProfile;
        abort_if(!$doctor || (int) $visit->doctor_id !== (int) $doctor->id, 403);

        $data = $request->validate([
            'chief_complaint' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'clinical_notes' => ['nullable', 'string'],
            'prescription_text' => ['nullable', 'string'],
            'follow_up_date' => ['nullable', 'date'],
        ]);

        $visit->update($data);
        $audit->log('visit.update', 'Visit', $visit->id, null, ['status' => $visit->status], $request->user());

        return back()->with('success', 'تم حفظ بيانات الكشف والروشتة.');
    }

    public function addRequest(Request $request, Visit $visit, VisitFlowService $flow)
    {
        $doctor = $request->user()->doctorProfile;
        abort_if(!$doctor || (int) $visit->doctor_id !== (int) $doctor->id, 403);

        $data = $request->validate([
            'request_type' => ['required', 'in:lab,radiology'],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['nullable', 'string'],
        ]);

        $flow->addLabRadiologyRequest($visit, $data, $request->user());

        return back()->with('success', 'تم إضافة الطلب الطبي.');
    }

    public function completeVisit(Request $request, Visit $visit, VisitFlowService $flow)
    {
        $doctor = $request->user()->doctorProfile;
        abort_if(!$doctor || (int) $visit->doctor_id !== (int) $doctor->id, 403);

        $data = $request->validate([
            'chief_complaint' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'clinical_notes' => ['nullable', 'string'],
            'prescription_text' => ['nullable', 'string'],
            'follow_up_date' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key') ?: ($data['idempotency_key'] ?? null);
        $result = $flow->completeVisit($visit, $data, $request->user(), $idempotencyKey);

        if ($request->expectsJson()) {
            return response()->json([
                'completed_visit_id' => $result['visit']->id,
                'next_appointment' => $result['next_appointment'],
                'idempotent_replay' => $result['idempotent_replay'],
            ]);
        }

        $msg = $result['next_appointment']
            ? "تم إنهاء الكشف وإشعار التمريض لإدخال المريض التالي: {$result['next_appointment']->patient->full_name} (#{$result['next_appointment']->queue_number})."
            : 'تم إنهاء الكشف، ولا يوجد مرضى في قائمة الانتظار حالياً.';

        return redirect()->route('doctor.dashboard')->with('success', $msg);
    }

    public function printPrescription(Request $request, Visit $visit)
    {
        abort_if((int) $visit->clinic_id !== (int) $request->user()->clinic_id, 403);
        $visit->load(['patient', 'doctor.user', 'doctor.clinic', 'labRadiologyRequests']);

        return view('doctor.prescription-print', compact('visit'));
    }
}
