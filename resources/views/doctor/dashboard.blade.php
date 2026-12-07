@extends('layouts.app')

@section('title', 'لوحة الدكتور والكشف الطبي')
@section('page_title', 'لوحة الدكتور — ' . $doctor->user->name . ' (' . ($doctor->room_number ?? '') . ')')

@section('content')
<div class="grid grid-2" style="grid-template-columns: 350px 1fr;">
    <div class="card">
        <div class="card-title">
            <span>طابور اليوم الحي</span>
            <span class="badge badge-primary" id="doctor-queue-count">{{ $queue->count() }}</span>
        </div>
        <div id="doctor-queue-list">
            @forelse($queue as $item)
                <div style="border:1px solid #e2e8f0; border-right:4px solid {{ $item->status === 'in_consultation' ? '#16a34a' : ($item->status === 'vitals_ready' ? '#0f766e' : '#cbd5e1') }}; border-radius:10px; padding:10px; margin-bottom:10px; background:{{ $item->status === 'in_consultation' ? '#f0fdf4' : '#fff' }};">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong>#{{ $item->queue_number }} — {{ $item->patient->full_name }}</strong>
                        <span class="badge {{ $item->status === 'in_consultation' ? 'badge-success' : ($item->status === 'vitals_ready' ? 'badge-primary' : 'badge-warning') }}">{{ $item->status_label }}</span>
                    </div>
                    <div style="font-size:0.82rem; color:#64748b; margin:4px 0;">
                        {{ $item->visit_type_label }} | {{ $item->scheduled_at ? $item->scheduled_at->format('H:i') : 'Walk-in' }}
                    </div>
                    <div style="display:flex; gap:6px; margin-top:6px;">
                        <a href="{{ route('patients.show', $item->patient_id) }}" class="btn btn-outline btn-sm">ملف المريض</a>
                        @if(!$activeVisit && in_array($item->status, ['booked', 'waiting', 'vitals_ready']))
                            <form method="POST" action="{{ route('doctor.appointments.start', $item) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">بدء الكشف</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p style="color:#64748b; text-align:center;">لا يوجد مرضى في طابور اليوم.</p>
            @endforelse
        </div>
    </div>

    <div>
        @if($activeVisit)
            @php $patient = $activeVisit->patient; @endphp
            <div class="card" style="margin-bottom:16px; border-right:5px solid #16a34a;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; align-items:center;">
                    <div>
                        <h3 style="margin:0;">الكشف النشط: {{ $patient->full_name }} <small style="color:#64748b;">({{ $patient->patient_code }})</small></h3>
                        <small style="color:#475569;">بدأ الكشف: {{ $activeVisit->started_at->format('H:i') }} | العمر: {{ $patient->age ?? '-' }} | فصيلة: {{ $patient->blood_type }}</small>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <a href="{{ route('patients.show', $patient) }}" target="_blank" class="btn btn-outline btn-sm">السجل الكامل والمرفقات</a>
                        <a href="{{ route('visits.prescription.print', $activeVisit) }}" target="_blank" class="btn btn-outline btn-sm">طباعة الروشتة</a>
                    </div>
                </div>

                @if(($patient->allergies && $patient->allergies !== 'لا يوجد') || ($patient->chronic_diseases && $patient->chronic_diseases !== 'لا يوجد'))
                    <div class="alert alert-danger" style="margin-top:12px; margin-bottom:0;">
                        <strong>تنبيه طبي مهم:</strong>
                        @if($patient->allergies) حساسية: {{ $patient->allergies }} | @endif
                        @if($patient->chronic_diseases) أمراض مزمنة: {{ $patient->chronic_diseases }} @endif
                    </div>
                @endif
            </div>

            @php $latestVitals = $activeVisit->vitalSigns->sortByDesc('recorded_at')->first() ?? $activeAppointment->vitalSign; @endphp
            @if($latestVitals)
            <div class="card" style="margin-bottom:16px; background:#f8fafc;">
                <div class="card-title" style="margin-bottom:8px;">العلامات الحيوية (بواسطة التمريض)</div>
                <div class="grid grid-4" style="font-size:0.9rem;">
                    <div><strong>الضغط:</strong> {{ $latestVitals->bp_systolic }}/{{ $latestVitals->bp_diastolic }}</div>
                    <div><strong>الحرارة:</strong> {{ $latestVitals->temperature }}°C</div>
                    <div><strong>النبض:</strong> {{ $latestVitals->pulse }} bpm</div>
                    <div><strong>الوزن:</strong> {{ $latestVitals->weight }} كجم</div>
                    <div><strong>السكر:</strong> {{ $latestVitals->blood_sugar ?? '-' }}</div>
                    <div><strong>SpO2:</strong> {{ $latestVitals->spo2 ? $latestVitals->spo2 . '%' : '-' }}</div>
                </div>
            </div>
            @endif

            <div class="card" style="margin-bottom:16px;">
                <div class="card-title">بيانات الكشف والتشخيص والروشتة النصية</div>
                <form id="doctor-visit-form" method="POST" action="{{ route('doctor.visits.complete', $activeVisit) }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" id="visit-idempotency-key" value="visit-{{ $activeVisit->id }}-end-{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="form-group">
                        <label class="form-label">الشكوى الرئيسية (Chief Complaint)</label>
                        <textarea name="chief_complaint" rows="2" class="form-control">{{ old('chief_complaint', $activeVisit->chief_complaint) }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">التشخيص (Diagnosis)</label>
                        <textarea name="diagnosis" rows="2" class="form-control">{{ old('diagnosis', $activeVisit->diagnosis) }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الروشتة النصية (قابلة للطباعة)</label>
                        <textarea name="prescription_text" rows="5" class="form-control" placeholder="اكتب أسماء الأدوية والجرعات والمدة...">{{ old('prescription_text', $activeVisit->prescription_text) }}</textarea>
                    </div>
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label class="form-label">ملاحظات الطبيب</label>
                            <textarea name="clinical_notes" rows="2" class="form-control">{{ old('clinical_notes', $activeVisit->clinical_notes) }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">موعد المتابعة القادم</label>
                            <input type="date" name="follow_up_date" class="form-control" value="{{ old('follow_up_date', optional($activeVisit->follow_up_date)->format('Y-m-d')) }}">
                        </div>
                    </div>

                    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;">
                        <button type="submit" formaction="{{ route('doctor.visits.save', $activeVisit) }}" class="btn btn-outline">حفظ مسودة الكشف</button>
                        <button type="submit" id="btn-complete-visit" class="btn btn-success btn-lg" onclick="this.disabled=true; this.textContent='جارٍ الإنهاء وإشعار التمريض...'; this.form.submit();">
                            إنهاء الكشف وإشعار الممرض للمريض التالي
                        </button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">طلبات الأشعة والتحاليل</div>
                <form method="POST" action="{{ route('doctor.visits.requests', $activeVisit) }}" style="margin-bottom:14px;">
                    @csrf
                    <div class="grid grid-3">
                        <div class="form-group">
                            <label class="form-label">النوع</label>
                            <select name="request_type" class="form-control">
                                <option value="lab">تحليل معملي</option>
                                <option value="radiology">أشعة</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">المطلوب *</label>
                            <input type="text" name="title" class="form-control" placeholder="مثال: CBC / أشعة صدر" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">تعليمات</label>
                            <input type="text" name="instructions" class="form-control" placeholder="صائم 8 ساعات...">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accent btn-sm">+ إضافة طلب</button>
                </form>

                @foreach($activeVisit->labRadiologyRequests as $req)
                    <div style="padding:8px 10px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:6px; display:flex; justify-content:space-between;">
                        <span><span class="badge badge-info">{{ $req->request_type === 'radiology' ? 'أشعة' : 'تحليل' }}</span> <strong>{{ $req->title }}</strong> — {{ $req->instructions }}</span>
                        <span class="badge">{{ $req->status }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card" style="text-align:center; padding:48px 20px;">
                <h3 style="margin-top:0; color:#0f766e;">لا يوجد مريض داخل الكشف حالياً</h3>
                <p style="color:#64748b;">بمجرد استدعاء الممرض للمريض التالي أو الضغط على "بدء الكشف" من الطابور، ستفتح شاشة الكشف تلقائياً.</p>
                <div id="waiting-next-indicator" style="margin-top:12px;"></div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
const hasActiveVisit = {{ $activeVisit ? 'true' : 'false' }};
const docCsrf = document.querySelector('meta[name="csrf-token"]').content;

async function refreshDoctorQueue() {
    const res = await fetch('/api/v1/doctor/queue', { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;
    const data = await res.json();

    // If doctor currently had no active visit and nurse just called a patient in, load the active consultation!
    if (!hasActiveVisit && data.active) {
        window.location.reload();
        return;
    }

    const list = document.getElementById('doctor-queue-list');
    const items = data.queue || [];
    document.getElementById('doctor-queue-count').textContent = items.length;
    const statusMap = {
        booked: 'محجوز',
        waiting: 'وصل (في الانتظار)',
        vitals_ready: 'علامات حيوية جاهزة',
        in_consultation: 'داخل الكشف',
        completed: 'انتهى'
    };

    if (!items.length) {
        list.innerHTML = '<p style="color:#64748b; text-align:center;">لا يوجد مرضى في طابور اليوم.</p>';
        return;
    }

    list.innerHTML = items.map(item => `
        <div style="border:1px solid #e2e8f0; border-right:4px solid ${item.status === 'in_consultation' ? '#16a34a' : (item.status === 'vitals_ready' ? '#0f766e' : '#cbd5e1')}; border-radius:10px; padding:10px; margin-bottom:10px; background:${item.status === 'in_consultation' ? '#f0fdf4' : '#fff'};">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong>#${item.queue_number} — ${item.patient.full_name}</strong>
                <span class="badge ${item.status === 'in_consultation' ? 'badge-success' : (item.status === 'vitals_ready' ? 'badge-primary' : 'badge-warning')}">${statusMap[item.status] || item.status}</span>
            </div>
            <div style="display:flex; gap:6px; margin-top:8px;">
                <a href="/patients/${item.patient_id}" class="btn btn-outline btn-sm">ملف المريض</a>
                ${!hasActiveVisit && ['booked', 'waiting', 'vitals_ready'].includes(item.status) ? `
                <form method="POST" action="/doctor/appointments/${item.id}/start">
                    <input type="hidden" name="_token" value="${docCsrf}">
                    <button type="submit" class="btn btn-primary btn-sm">بدء الكشف</button>
                </form>` : ''}
            </div>
        </div>
    `).join('');
}

window.addEventListener('clinic:realtime', (e) => {
    const evt = e.detail?.event;
    if (evt === 'nurse.patient_called' && !hasActiveVisit) {
        window.location.reload();
        return;
    }
    if (['queue.updated', 'queue.poll', 'appointment.created', 'appointment.cancelled', 'appointment.rescheduled', 'patient.arrived', 'vitals.recorded', 'nurse.patient_called'].includes(evt)) {
        refreshDoctorQueue();
    }
});
</script>
@endpush
