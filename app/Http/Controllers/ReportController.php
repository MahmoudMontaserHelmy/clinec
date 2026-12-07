<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Visit;
use App\Services\MedicalFileService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, MedicalFileService $fileService)
    {
        $user = $request->user();
        $clinicId = $user->clinic_id;

        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', today()->toDateString());

        $doctorId = $user->role === User::ROLE_DOCTOR && $user->doctorProfile
            ? $user->doctorProfile->id
            : ($request->filled('doctor_id') ? (int) $request->input('doctor_id') : null);

        $doctors = Doctor::with('user')->where('clinic_id', $clinicId)->get();

        $apptBase = Appointment::where('clinic_id', $clinicId)
            ->whereBetween('queue_date', [$from, $to])
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId));

        $appointments = (clone $apptBase)->get();
        $totalAppts = $appointments->count();
        $completedCount = $appointments->where('status', Appointment::STATUS_COMPLETED)->count();
        $noShowCount = $appointments->where('status', Appointment::STATUS_NO_SHOW)->count();
        $noShowRate = $totalAppts > 0 ? round(($noShowCount / $totalAppts) * 100, 1) : 0;

        $waitSecondsList = $appointments
            ->filter(fn ($a) => $a->arrived_at && $a->called_at)
            ->map(fn ($a) => max(0, $a->called_at->diffInSeconds($a->arrived_at)));
        $avgWaitMinutes = $waitSecondsList->count() ? round(($waitSecondsList->avg()) / 60, 1) : 0;

        $visits = Visit::where('clinic_id', $clinicId)
            ->whereBetween('started_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->where('status', 'completed')
            ->get();

        $avgExamMinutes = $visits->whereNotNull('duration_seconds')->count()
            ? round($visits->whereNotNull('duration_seconds')->avg('duration_seconds') / 60, 1)
            : 0;

        $invoices = Invoice::where('clinic_id', $clinicId)
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->get();

        $kpis = [
            'total_appointments' => $totalAppts,
            'completed_visits' => $completedCount,
            'no_show_count' => $noShowCount,
            'no_show_rate' => $noShowRate,
            'avg_wait_minutes' => $avgWaitMinutes,
            'avg_exam_minutes' => $avgExamMinutes,
            'total_billed' => $invoices->sum('total_amount'),
            'total_collected' => $invoices->sum('paid_amount'),
            'total_due' => $invoices->sum('balance_due'),
        ];

        $perDoctor = $doctors->map(function ($doc) use ($appointments, $invoices, $visits) {
            $docAppts = $appointments->where('doctor_id', $doc->id);
            $docInv = $invoices->where('doctor_id', $doc->id);
            $docVisits = $visits->where('doctor_id', $doc->id);

            return [
                'doctor_name' => $doc->user->name,
                'specialty' => $doc->specialty,
                'total_appts' => $docAppts->count(),
                'completed' => $docAppts->where('status', Appointment::STATUS_COMPLETED)->count(),
                'no_show' => $docAppts->where('status', Appointment::STATUS_NO_SHOW)->count(),
                'revenue' => $docInv->sum('paid_amount'),
                'avg_exam_min' => $docVisits->whereNotNull('duration_seconds')->count()
                    ? round($docVisits->whereNotNull('duration_seconds')->avg('duration_seconds') / 60, 1)
                    : 0,
            ];
        });

        $storageStats = $fileService->storageStats($clinicId);

        return view('reports.index', compact('kpis', 'perDoctor', 'doctors', 'from', 'to', 'doctorId', 'storageStats'));
    }
}
