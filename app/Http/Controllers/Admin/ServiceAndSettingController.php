<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Service;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ServiceAndSettingController extends Controller
{
    public function services(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $services = Service::where('clinic_id', $clinicId)->orderBy('id')->get();
        $doctors = Doctor::with('user')->where('clinic_id', $clinicId)->get();

        return view('admin.services.index', compact('services', 'doctors'));
    }

    public function storeService(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:consultation,followup,review,procedure'],
            'default_price' => ['required', 'numeric', 'min:0'],
        ]);

        $service = Service::create([
            'clinic_id' => $request->user()->clinic_id,
            'name' => $data['name'],
            'category' => $data['category'],
            'default_price' => $data['default_price'],
            'is_active' => true,
        ]);

        $audit->log('service.create', 'Service', $service->id, null, $data);

        return back()->with('success', 'تم إضافة الخدمة بنجاح.');
    }

    public function updateDoctor(Request $request, Doctor $doctor, AuditService $audit)
    {
        abort_if($doctor->clinic_id !== $request->user()->clinic_id, 403);

        $data = $request->validate([
            'specialty' => ['required', 'string', 'max:120'],
            'room_number' => ['nullable', 'string', 'max:30'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'followup_fee' => ['required', 'numeric', 'min:0'],
            'consultation_slot_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        $old = $doctor->only(['specialty', 'room_number', 'consultation_fee', 'followup_fee', 'is_available']);
        $doctor->update([
            'specialty' => $data['specialty'],
            'room_number' => $data['room_number'],
            'consultation_fee' => $data['consultation_fee'],
            'followup_fee' => $data['followup_fee'],
            'consultation_slot_minutes' => $data['consultation_slot_minutes'],
            'is_available' => $request->boolean('is_available'),
        ]);

        $audit->log('doctor.update', 'Doctor', $doctor->id, $old, $doctor->only(array_keys($old)));

        return back()->with('success', 'تم تحديث بيانات الطبيب.');
    }

    public function settings(Request $request)
    {
        $settings = ClinicSetting::where('clinic_id', $request->user()->clinic_id)->get();

        return view('admin.settings.index', compact('settings'));
    }

    public function updateSettings(Request $request, AuditService $audit)
    {
        $clinicId = $request->user()->clinic_id;
        $inputs = $request->input('settings', []);

        foreach ($inputs as $key => $value) {
            ClinicSetting::where('clinic_id', $clinicId)
                ->where('setting_key', $key)
                ->update(['setting_value' => (string) $value]);
        }

        $audit->log('settings.update', 'ClinicSetting', $clinicId, null, $inputs);

        return back()->with('success', 'تم حفظ إعدادات العيادة بنجاح.');
    }
}
