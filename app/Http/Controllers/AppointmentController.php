<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function receptionDashboard(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $date = $request->input('date', today()->toDateString());
        $doctorId = $request->input('doctor_id');

        $doctors = Doctor::with('user')->where('clinic_id', $clinicId)->where('is_available', true)->get();
        $services = Service::where('clinic_id', $clinicId)->where('is_active', true)->get();
        $patients = Patient::where('clinic_id', $clinicId)->orderByDesc('id')->limit(50)->get();

        $appointments = Appointment::with(['patient', 'doctor.user', 'service', 'invoice'])
            ->where('clinic_id', $clinicId)
            ->whereDate('queue_date', $date)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->orderBy('queue_number')
            ->get();

        return view('reception.dashboard', compact('doctors', 'services', 'patients', 'appointments', 'date', 'doctorId'));
    }

    public function store(Request $request, BookingService $bookingService)
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'visit_type' => ['required', 'in:examination,consultation,followup'],
            'booking_mode' => ['required', 'in:scheduled,walk_in'],
            'scheduled_at' => ['required_if:booking_mode,scheduled', 'nullable', 'date'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        $appointment = $bookingService->createAppointment($data, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['appointment' => $appointment], 201);
        }

        return back()->with('success', "تم الحجز بنجاح — رقم الدور #{$appointment->queue_number}");
    }

    public function arrive(Request $request, Appointment $appointment, BookingService $bookingService)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);
        $appointment = $bookingService->markArrived($appointment, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['appointment' => $appointment]);
        }

        return back()->with('success', 'تم تسجيل وصول المريض لقائمة الانتظار.');
    }

    public function reschedule(Request $request, Appointment $appointment, BookingService $bookingService)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);
        $data = $request->validate(['scheduled_at' => ['required', 'date']]);

        $appointment = $bookingService->reschedule($appointment, Carbon::parse($data['scheduled_at']), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['appointment' => $appointment]);
        }

        return back()->with('success', 'تم تعديل موعد الحجز وإشعار الطبيب.');
    }

    public function cancel(Request $request, Appointment $appointment, BookingService $bookingService)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);
        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:255']]);

        $appointment = $bookingService->cancel($appointment, $data['cancel_reason'] ?? null, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['appointment' => $appointment]);
        }

        return back()->with('success', 'تم إلغاء الحجز وإشعار الطبيب.');
    }

    public function noShow(Request $request, Appointment $appointment, BookingService $bookingService)
    {
        abort_if((int) $appointment->clinic_id !== (int) $request->user()->clinic_id, 403);
        $bookingService->markNoShow($appointment, $request->user());

        return back()->with('success', 'تم تحديث الحالة إلى لم يحضر.');
    }
}
