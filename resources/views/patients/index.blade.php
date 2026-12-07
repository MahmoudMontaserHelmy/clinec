@extends('layouts.app')

@section('title', 'المرضى والسجل الطبي')
@section('page_title', 'إدارة المرضى والبحث السريع')

@section('content')
<div class="grid grid-2" style="grid-template-columns: 380px 1fr;">
    @if(auth()->user()->hasRole('admin', 'reception'))
    <div class="card">
        <div class="card-title">تسجيل مريض جديد</div>
        <form method="POST" action="{{ route('patients.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">الاسم الكامل *</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label">رقم الهاتف *</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">النوع *</label>
                    <select name="gender" class="form-control" required>
                        <option value="male">ذكر</option>
                        <option value="female">أنثى</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label">تاريخ الميلاد</label>
                    <input type="date" name="birth_date" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">فصيلة الدم</label>
                    <select name="blood_type" class="form-control">
                        @foreach(['unknown'=>'غير معروف','A+'=>'A+','A-'=>'A-','B+'=>'B+','B-'=>'B-','AB+'=>'AB+','AB-'=>'AB-','O+'=>'O+','O-'=>'O-'] as $val=>$label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">الرقم القومي</label>
                <input type="text" name="national_id" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">الحساسية</label>
                <textarea name="allergies" rows="2" class="form-control" placeholder="مثال: البنسلين، الأسبرين..."></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">الأمراض المزمنة</label>
                <textarea name="chronic_diseases" rows="2" class="form-control" placeholder="مثال: ضغط، سكري..."></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">التاريخ المرضي</label>
                <textarea name="medical_history_notes" rows="2" class="form-control"></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">حفظ ملف المريض</button>
        </form>
    </div>
    @endif

    <div class="card">
        <div class="card-title">
            <span>قائمة المرضى</span>
            <form method="GET" style="display:flex; gap:8px;">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="بحث بالاسم / التليفون / الكود..." style="width:260px;">
                <button type="submit" class="btn btn-primary btn-sm">بحث</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الكود</th>
                        <th>اسم المريض</th>
                        <th>التليفون</th>
                        <th>النوع / العمر</th>
                        <th>حساسية / مزمنة</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($patients as $patient)
                    <tr>
                        <td><code>{{ $patient->patient_code }}</code></td>
                        <td><strong>{{ $patient->full_name }}</strong></td>
                        <td>{{ $patient->phone }}</td>
                        <td>{{ $patient->gender === 'male' ? 'ذكر' : 'أنثى' }} {{ $patient->age ? "({$patient->age} سنة)" : '' }}</td>
                        <td>
                            @if($patient->allergies && $patient->allergies !== 'لا يوجد')
                                <span class="badge badge-danger">حساسية: {{ \Illuminate\Support\Str::limit($patient->allergies, 25) }}</span>
                            @endif
                            @if($patient->chronic_diseases && $patient->chronic_diseases !== 'لا يوجد')
                                <span class="badge badge-warning">{{ \Illuminate\Support\Str::limit($patient->chronic_diseases, 25) }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('patients.show', $patient) }}" class="btn btn-outline btn-sm">فتح الملف</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center; color:#64748b;">لا توجد نتائج مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px;">{{ $patients->links() }}</div>
    </div>
</div>
@endsection
