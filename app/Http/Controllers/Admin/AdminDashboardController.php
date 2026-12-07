<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $today = today()->toDateString();

        $stats = [
            'users_count' => User::where('clinic_id', $clinicId)->where('is_active', true)->count(),
            'doctors_count' => Doctor::where('clinic_id', $clinicId)->where('is_available', true)->count(),
            'patients_count' => Patient::where('clinic_id', $clinicId)->count(),
            'today_appointments' => Appointment::where('clinic_id', $clinicId)->whereDate('queue_date', $today)->count(),
            'today_completed' => Appointment::where('clinic_id', $clinicId)->whereDate('queue_date', $today)->where('status', 'completed')->count(),
            'today_revenue' => Invoice::where('clinic_id', $clinicId)->whereDate('created_at', $today)->sum('paid_amount'),
        ];

        $recentAudits = AuditLog::with('user')
            ->where('clinic_id', $clinicId)
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentAudits'));
    }
}
