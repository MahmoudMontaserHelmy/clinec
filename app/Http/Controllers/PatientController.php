<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $q = trim((string) $request->input('q'));

        $patients = Patient::where('clinic_id', $clinicId)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('full_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('patient_code', 'like', "%{$q}%")
                        ->orWhere('national_id', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('patients.index', compact('patients', 'q'));
    }

    public function store(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', 'in:male,female'],
            'birth_date' => ['nullable', 'date'],
            'blood_type' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-,unknown'],
            'address' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string'],
            'chronic_diseases' => ['nullable', 'string'],
            'medical_history_notes' => ['nullable', 'string'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $nextNumber = ((int) Patient::withTrashed()->max('id')) + 1001;

        $patient = Patient::create(array_merge($data, [
            'clinic_id' => $request->user()->clinic_id,
            'patient_code' => 'PT-' . $nextNumber,
            'blood_type' => $data['blood_type'] ?? 'unknown',
            'created_by' => $request->user()->id,
        ]));

        $audit->log('patient.create', 'Patient', $patient->id, null, [
            'patient_code' => $patient->patient_code,
            'full_name' => $patient->full_name,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['patient' => $patient], 201);
        }

        return redirect()->route('patients.show', $patient)->with('success', 'تم تسجيل ملف المريض بنجاح.');
    }

    public function show(Request $request, Patient $patient, AuditService $audit)
    {
        abort_if((int) $patient->clinic_id !== (int) $request->user()->clinic_id, 403);

        $audit->log('patient.view', 'Patient', $patient->id);

        $patient->load([
            'appointments.doctor.user',
            'visits.doctor.user',
            'visits.labRadiologyRequests',
            'vitalSigns.recorder',
            'medicalFiles.uploader',
            'invoices.payments',
        ]);

        return view('patients.show', compact('patient'));
    }

    public function update(Request $request, Patient $patient, AuditService $audit)
    {
        abort_if((int) $patient->clinic_id !== (int) $request->user()->clinic_id, 403);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', 'in:male,female'],
            'birth_date' => ['nullable', 'date'],
            'blood_type' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-,unknown'],
            'address' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string'],
            'chronic_diseases' => ['nullable', 'string'],
            'medical_history_notes' => ['nullable', 'string'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $old = $patient->only(['full_name', 'phone', 'allergies', 'chronic_diseases']);
        $patient->update($data);

        $audit->log('patient.update', 'Patient', $patient->id, $old, $patient->only(array_keys($old)));

        return back()->with('success', 'تم تحديث بيانات المريض.');
    }

    public function searchApi(Request $request)
    {
        $clinicId = $request->user()->clinic_id;
        $q = trim((string) $request->input('q'));

        $results = Patient::where('clinic_id', $clinicId)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('full_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('patient_code', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->limit(15)
            ->get(['id', 'patient_code', 'full_name', 'phone', 'gender']);

        return response()->json(['data' => $results]);
    }
}
