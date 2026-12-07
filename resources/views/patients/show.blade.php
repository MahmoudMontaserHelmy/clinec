@extends('layouts.app')

@section('title', 'ملف المريض - ' . $patient->full_name)
@section('page_title', 'ملف المريض والسجل الطبي المتكامل')

@section('content')
<div class="card" style="margin-bottom:16px; border-right: 5px solid #0f766e;">
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; align-items:center;">
        <div>
            <h3 style="margin:0;">{{ $patient->full_name }} <code style="font-size:0.85rem;">({{ $patient->patient_code }})</code></h3>
            <div style="color:#475569; font-size:0.9rem; margin-top:4px;">
                هاتف: <strong>{{ $patient->phone }}</strong> |
                النوع: {{ $patient->gender === 'male' ? 'ذكر' : 'أنثى' }} |
                العمر: {{ $patient->age ? $patient->age . ' سنة' : '-' }} |
                فصيلة الدم: <span class="badge badge-info">{{ $patient->blood_type }}</span>
            </div>
        </div>
        <div style="display:flex; gap:8px;">
            @if($patient->allergies && $patient->allergies !== 'لا يوجد')
                <span class="badge badge-danger" style="font-size:0.88rem; padding:6px 12px;">تنبيه حساسية: {{ $patient->allergies }}</span>
            @endif
            @if($patient->chronic_diseases && $patient->chronic_diseases !== 'لا يوجد')
                <span class="badge badge-warning" style="font-size:0.88rem; padding:6px 12px;">أمراض مزمنة: {{ $patient->chronic_diseases }}</span>
            @endif
        </div>
    </div>
</div>

<div class="grid grid-2" style="grid-template-columns: 1.2fr 0.8fr;">
    <div>
        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">الخط الزمني للزيارات الطبية (Medical Timeline)</div>
            @forelse($patient->visits->sortByDesc('started_at') as $visit)
                <div style="border-right:3px solid #0f766e; padding:10px 14px; margin-bottom:14px; background:#f8fafc; border-radius:8px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                        <strong>{{ $visit->started_at->format('Y-m-d H:i') }} — {{ $visit->doctor->user->name ?? '' }}</strong>
                        <span class="badge {{ $visit->status === 'completed' ? 'badge-success' : 'badge-warning' }}">
                            {{ $visit->status === 'completed' ? 'مكتمل' : 'مفتوح' }}
                        </span>
                    </div>
                    @if($visit->chief_complaint)
                        <div><strong>الشكوى:</strong> {{ $visit->chief_complaint }}</div>
                    @endif
                    @if($visit->diagnosis)
                        <div><strong>التشخيص:</strong> {{ $visit->diagnosis }}</div>
                    @endif
                    @if($visit->prescription_text)
                        <div style="margin-top:6px; background:#fff; padding:8px; border-radius:6px; border:1px solid #e2e8f0;">
                            <strong>الروشتة:</strong>
                            <pre style="margin:4px 0 0; font-family:inherit; white-space:pre-wrap;">{{ $visit->prescription_text }}</pre>
                            @if(Route::has('visits.prescription.print'))
                                <a href="{{ route('visits.prescription.print', $visit) }}" target="_blank" class="btn btn-outline btn-sm" style="margin-top:6px;">طباعة الروشتة</a>
                            @endif
                        </div>
                    @endif
                    @if($visit->labRadiologyRequests->count())
                        <div style="margin-top:6px;">
                            <strong>طلبات الأشعة والتحاليل:</strong>
                            @foreach($visit->labRadiologyRequests as $req)
                                <span class="badge badge-info">{{ $req->request_type === 'radiology' ? 'أشعة' : 'تحليل' }}: {{ $req->title }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p style="color:#64748b;">لا توجد زيارات مسجلة لهذا المريض بعد.</p>
            @endforelse
        </div>

        <div class="card">
            <div class="card-title">سجل العلامات الحيوية</div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>الضغط</th>
                            <th>الحرارة</th>
                            <th>النبض</th>
                            <th>الوزن</th>
                            <th>السكر</th>
                            <th>بواسطة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($patient->vitalSigns->sortByDesc('recorded_at') as $vital)
                        <tr>
                            <td>{{ $vital->recorded_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $vital->bp_systolic }}/{{ $vital->bp_diastolic }}</td>
                            <td>{{ $vital->temperature }}°</td>
                            <td>{{ $vital->pulse }}</td>
                            <td>{{ $vital->weight }} كجم</td>
                            <td>{{ $vital->blood_sugar ?? '-' }}</td>
                            <td>{{ $vital->recorder->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" style="text-align:center; color:#64748b;">لا توجد قراءات مسجلة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        @if(Route::has('files.upload'))
        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">رفع أشعة / تحاليل / تقارير</div>
            <form method="POST" action="{{ route('files.upload', $patient) }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label class="form-label">التصنيف</label>
                    <select name="category" class="form-control" required>
                        <option value="radiology">أشعة</option>
                        <option value="lab">تحليل</option>
                        <option value="report">تقرير طبي</option>
                        <option value="prescription">روشتة</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">ربط بزيارة (اختياري)</label>
                    <select name="visit_id" class="form-control">
                        <option value="">-- عام بملف المريض --</option>
                        @foreach($patient->visits->sortByDesc('started_at') as $visit)
                            <option value="{{ $visit->id }}">زيارة #{{ $visit->id }} ({{ $visit->started_at->format('Y-m-d') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">الملف (JPG, PNG, WEBP, PDF — حد أقصى {{ config('clinic.files.max_size_mb') }}MB)</label>
                    <input type="file" name="file" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">ملاحظات</label>
                    <input type="text" name="notes" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">رفع الملف بأمان</button>
            </form>
        </div>
        @endif

        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">الملفات والمرفقات الطبية ({{ $patient->medicalFiles->count() }})</div>
            @forelse($patient->medicalFiles->sortByDesc('created_at') as $file)
                <div style="border:1px solid #e2e8f0; border-radius:8px; padding:10px; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center; gap:8px;">
                    <div>
                        <div><strong>{{ $file->original_name }}</strong></div>
                        <small style="color:#64748b;">
                            <span class="badge badge-info">{{ $file->category_label }}</span>
                            {{ $file->human_size }} | {{ $file->created_at->format('Y-m-d') }}
                        </small>
                    </div>
                    <div style="display:flex; gap:6px;">
                        @if(Route::has('files.signed-url'))
                            <button type="button" class="btn btn-outline btn-sm" onclick="previewMedicalFile({{ $file->id }}, '{{ $file->mime_type }}', '{{ e($file->original_name) }}')">معاينة</button>
                        @endif
                        @if(auth()->user()->hasRole('admin', 'doctor') && Route::has('files.destroy'))
                            <form method="POST" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('تأكيد الحذف الناعم للملف؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p style="color:#64748b;">لا توجد ملفات مرفوعة.</p>
            @endforelse
        </div>

        <div class="card">
            <div class="card-title">تحديث البيانات الطبية الأساسية</div>
            <form method="POST" action="{{ route('patients.update', $patient) }}">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">الاسم الكامل</label>
                    <input type="text" name="full_name" class="form-control" value="{{ $patient->full_name }}" required>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">الهاتف</label>
                        <input type="text" name="phone" class="form-control" value="{{ $patient->phone }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">النوع</label>
                        <select name="gender" class="form-control">
                            <option value="male" {{ $patient->gender === 'male' ? 'selected' : '' }}>ذكر</option>
                            <option value="female" {{ $patient->gender === 'female' ? 'selected' : '' }}>أنثى</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">فصيلة الدم</label>
                    <select name="blood_type" class="form-control">
                        @foreach(['unknown','A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt)
                            <option value="{{ $bt }}" {{ $patient->blood_type === $bt ? 'selected' : '' }}>{{ $bt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">الحساسية</label>
                    <textarea name="allergies" rows="2" class="form-control">{{ $patient->allergies }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">الأمراض المزمنة</label>
                    <textarea name="chronic_diseases" rows="2" class="form-control">{{ $patient->chronic_diseases }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">ملاحظات التاريخ المرضي</label>
                    <textarea name="medical_history_notes" rows="2" class="form-control">{{ $patient->medical_history_notes }}</textarea>
                </div>
                <button type="submit" class="btn btn-outline" style="width:100%;">تحديث الملف</button>
            </form>
        </div>
    </div>
</div>

<div id="file-preview-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.78); z-index:9990; align-items:center; justify-content:center; padding:20px;">
    <div class="card" style="width:100%; max-width:900px; max-height:90vh; display:flex; flex-direction:column;">
        <div class="card-title">
            <span id="preview-title">معاينة الملف</span>
            <div style="display:flex; gap:8px;">
                <a id="preview-download-link" href="#" target="_blank" class="btn btn-primary btn-sm">فتح / تحميل</a>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('file-preview-modal').style.display='none'">إغلاق</button>
            </div>
        </div>
        <div id="preview-body" style="flex:1; overflow:auto; text-align:center; background:#f8fafc; padding:12px; border-radius:8px; min-height:400px;"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function previewMedicalFile(fileId, mimeType, fileName) {
    const res = await fetch(`/api/v1/files/${fileId}/signed-url`, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) { alert('تعذر توليد رابط المعاينة المؤقت'); return; }
    const payload = await res.json();
    document.getElementById('preview-title').textContent = fileName;
    document.getElementById('preview-download-link').href = payload.download_url;
    const body = document.getElementById('preview-body');
    if (mimeType.startsWith('image/')) {
        body.innerHTML = `<img src="${payload.preview_url}" style="max-width:100%; max-height:70vh; border-radius:8px;">`;
    } else if (mimeType === 'application/pdf') {
        body.innerHTML = `<iframe src="${payload.preview_url}" style="width:100%; height:70vh; border:none;"></iframe>`;
    } else {
        body.innerHTML = `<p style="padding:30px;">لا تتوفر معاينة مباشرة لهذا النوع (${mimeType})، استخدم زر التحميل.</p>`;
    }
    document.getElementById('file-preview-modal').style.display = 'flex';
}
</script>
@endpush
