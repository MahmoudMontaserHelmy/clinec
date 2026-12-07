<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('doctorProfile')
            ->where('clinic_id', $request->user()->clinic_id)
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request, AuditService $audit)
    {
        $clinicId = $request->user()->clinic_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_DOCTOR, User::ROLE_NURSE, User::ROLE_RECEPTION])],
            'specialty' => ['required_if:role,doctor', 'nullable', 'string', 'max:120'],
            'room_number' => ['nullable', 'string', 'max:30'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'followup_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user = DB::transaction(function () use ($data, $clinicId) {
            $user = User::create([
                'clinic_id' => $clinicId,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'is_active' => true,
            ]);

            if ($data['role'] === User::ROLE_DOCTOR) {
                Doctor::create([
                    'clinic_id' => $clinicId,
                    'user_id' => $user->id,
                    'specialty' => $data['specialty'] ?: 'طب عام',
                    'room_number' => $data['room_number'] ?? null,
                    'consultation_fee' => $data['consultation_fee'] ?? 200,
                    'followup_fee' => $data['followup_fee'] ?? 100,
                    'is_available' => true,
                ]);
            }

            return $user;
        });

        $audit->log('user.create', 'User', $user->id, null, ['role' => $user->role, 'email' => $user->email]);

        return back()->with('success', 'تم إضافة المستخدم بنجاح.');
    }

    public function toggleStatus(Request $request, User $user, AuditService $audit)
    {
        abort_if($user->clinic_id !== $request->user()->clinic_id, 403);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'لا يمكنك تعطيل حسابك الحالي.']);
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => !$user->is_active]);
        $audit->log('user.toggle_status', 'User', $user->id, $old, ['is_active' => $user->is_active]);

        return back()->with('success', 'تم تحديث حالة المستخدم.');
    }
}
