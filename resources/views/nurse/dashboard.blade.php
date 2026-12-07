@extends('layouts.app')

@section('title', 'شاشة التمريض والطابور')
@section('page_title', 'شاشة التمريض — الطابور اللحظي والعلامات الحيوية')

@section('content')
<div id="nurse-call-banners">
    @foreach($pendingCalls as $call)
        @if($call->nextAppointment)
        <div class="alert alert-warning" style="border-right:6px solid #d97706; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <strong style="font-size:1.08rem;">تنبيه: {{ $call->completedVisit->doctor->user->name ?? 'الطبيب' }} أنهى الكشف — أدخل المريض التالي!</strong>
                <div style="margin-top:4px;">
                    المريض: <strong>{{ $call->nextAppointment->patient->full_name }}</strong>
                    | رقم الدور: <span class="badge badge-primary">#{{ $call->nextAppointment->queue_number }}</span>
                    | محاولات التنبيه: {{ $call->attempts }}
                </div>
            </div>
            <form method="POST" action="{{ route('nurse.call-in', $call->nextAppointment->id) }}">
                @csrf
                <button type="submit" class="btn btn-success btn-lg">تم الاستدعاء (إدخال للكشف)</button>
            </form>
        </div>
        @endif
    @endforeach
</div>

<div class="card">
    <div class="card-title">
        <span>طابور المرضى اليوم (تحديث لحظي تلقائي)</span>
        <span class="badge badge-info" id="nurse-queue-count">{{ $appointments->count() }} مريض</span>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الدور</th>
                    <th>المريض</th>
                    <th>الطبيب</th>
                    <th>الحالة</th>
                    <th>آخر علامات حيوية</th>
                    <th>إجراءات التمريض</th>
                </tr>
            </thead>
            <tbody id="nurse-queue-body">
                @forelse($appointments as $appt)
                <tr>
                    <td><span class="badge badge-primary">#{{ $appt->queue_number }}</span></td>
                    <td>
                        <a href="{{ route('patients.show', $appt->patient_id) }}"><strong>{{ $appt->patient->full_name }}</strong></a>
                        <br><small style="color:#64748b;">{{ $appt->patient->phone }}</small>
                    </td>
                    <td>{{ $appt->doctor->user->name }} <small>({{ $appt->doctor->room_number ?? '' }})</small></td>
                    <td><span class="badge {{ $appt->status === 'vitals_ready' ? 'badge-primary' : ($appt->status === 'in_consultation' ? 'badge-success' : 'badge-warning') }}">{{ $appt->status_label }}</span></td>
                    <td>
                        @if($appt->vitalSign)
                            <small>
                                ضغط: {{ $appt->vitalSign->bp_systolic }}/{{ $appt->vitalSign->bp_diastolic }} |
                                حرارة: {{ $appt->vitalSign->temperature }}° |
                                وزن: {{ $appt->vitalSign->weight }} كجم
                            </small>
                        @else
                            <small style="color:#94a3b8;">لم تسجل بعد</small>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            @if($appt->status !== 'in_consultation')
                                <button type="button" class="btn btn-outline btn-sm" onclick="openVitalsModal({{ $appt->id }}, '{{ e($appt->patient->full_name) }}')">
                                    تسجيل العلامات الحيوية
                                </button>
                                <form method="POST" action="{{ route('nurse.call-in', $appt) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">تم الاستدعاء</button>
                                </form>
                            @else
                                <span class="badge badge-success">داخل غرفة الكشف</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center; color:#64748b;">لا يوجد مرضى في الطابور حالياً.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="vitals-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.7); z-index:9980; align-items:center; justify-content:center; padding:16px;">
    <div class="card" style="width:100%; max-width:600px;">
        <div class="card-title">
            <span id="vitals-modal-title">تسجيل العلامات الحيوية</span>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('vitals-modal').style.display='none'">إغلاق</button>
        </div>
        <form id="vitals-form" method="POST" action="">
            @csrf
            <div class="grid grid-3">
                <div class="form-group">
                    <label class="form-label">الضغط الانقباضي (Sys)</label>
                    <input type="number" name="bp_systolic" class="form-control" placeholder="120">
                </div>
                <div class="form-group">
                    <label class="form-label">الضغط الانبساطي (Dia)</label>
                    <input type="number" name="bp_diastolic" class="form-control" placeholder="80">
                </div>
                <div class="form-group">
                    <label class="form-label">الحرارة (°C)</label>
                    <input type="number" step="0.1" name="temperature" class="form-control" placeholder="37.0">
                </div>
                <div class="form-group">
                    <label class="form-label">النبض (bpm)</label>
                    <input type="number" name="pulse" class="form-control" placeholder="78">
                </div>
                <div class="form-group">
                    <label class="form-label">الوزن (كجم)</label>
                    <input type="number" step="0.1" name="weight" class="form-control" placeholder="75">
                </div>
                <div class="form-group">
                    <label class="form-label">السكر (mg/dL)</label>
                    <input type="number" step="0.1" name="blood_sugar" class="form-control" placeholder="105">
                </div>
                <div class="form-group">
                    <label class="form-label">الأكسجين (SpO2 %)</label>
                    <input type="number" name="spo2" class="form-control" placeholder="98">
                </div>
                <div class="form-group">
                    <label class="form-label">الطول (سم)</label>
                    <input type="number" step="0.1" name="height" class="form-control" placeholder="172">
                </div>
                <div class="form-group">
                    <label class="form-label">معدل التنفس</label>
                    <input type="number" name="respiratory_rate" class="form-control" placeholder="16">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">ملاحظات التمريض</label>
                <input type="text" name="notes" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">حفظ العلامات الحيوية وإشعار الطبيب</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function openVitalsModal(appointmentId, patientName) {
    document.getElementById('vitals-modal-title').textContent = 'تسجيل العلامات الحيوية: ' + patientName;
    document.getElementById('vitals-form').action = `/nurse/appointments/${appointmentId}/vitals`;
    document.getElementById('vitals-modal').style.display = 'flex';
}

const statusLabels = {
    booked: 'محجوز',
    waiting: 'وصل (في الانتظار)',
    vitals_ready: 'علامات حيوية جاهزة',
    in_consultation: 'داخل الكشف'
};

async function refreshNurseQueue() {
    const res = await fetch('/api/v1/nurse/queue', { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;
    const data = await res.json();

    const banners = document.getElementById('nurse-call-banners');
    banners.innerHTML = (data.pending_calls || []).filter(c => c.next_appointment).map(c => `
        <div class="alert alert-warning" style="border-right:6px solid #d97706; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <strong style="font-size:1.08rem;">تنبيه: ${c.completed_visit?.doctor?.user?.name || 'الطبيب'} أنهى الكشف — أدخل المريض التالي!</strong>
                <div style="margin-top:4px;">
                    المريض: <strong>${c.next_appointment.patient.full_name}</strong>
                    | رقم الدور: <span class="badge badge-primary">#${c.next_appointment.queue_number}</span>
                    | محاولات التنبيه: ${c.attempts}
                </div>
            </div>
            <form method="POST" action="/nurse/appointments/${c.next_appointment.id}/call-in">
                <input type="hidden" name="_token" value="${csrf}">
                <button type="submit" class="btn btn-success btn-lg">تم الاستدعاء (إدخال للكشف)</button>
            </form>
        </div>
    `).join('');

    const tbody = document.getElementById('nurse-queue-body');
    const appts = data.appointments || [];
    document.getElementById('nurse-queue-count').textContent = `${appts.length} مريض`;
    if (!appts.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#64748b;">لا يوجد مرضى في الطابور حالياً.</td></tr>';
        return;
    }

    tbody.innerHTML = appts.map(a => `
        <tr>
            <td><span class="badge badge-primary">#${a.queue_number}</span></td>
            <td><a href="/patients/${a.patient_id}"><strong>${a.patient.full_name}</strong></a><br><small style="color:#64748b;">${a.patient.phone}</small></td>
            <td>${a.doctor?.user?.name || ''}</td>
            <td><span class="badge ${a.status === 'vitals_ready' ? 'badge-primary' : (a.status === 'in_consultation' ? 'badge-success' : 'badge-warning')}">${statusLabels[a.status] || a.status}</span></td>
            <td>${a.vital_sign ? `<small>ضغط: ${a.vital_sign.bp_systolic || '-'}/${a.vital_sign.bp_diastolic || '-'} | حرارة: ${a.vital_sign.temperature || '-'}°</small>` : '<small style="color:#94a3b8;">لم تسجل بعد</small>'}</td>
            <td>
                ${a.status !== 'in_consultation' ? `
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="openVitalsModal(${a.id}, '${String(a.patient.full_name).replace(/'/g, "\\'")}')">تسجيل العلامات الحيوية</button>
                    <form method="POST" action="/nurse/appointments/${a.id}/call-in">
                        <input type="hidden" name="_token" value="${csrf}">
                        <button type="submit" class="btn btn-success btn-sm">تم الاستدعاء</button>
                    </form>
                </div>` : '<span class="badge badge-success">داخل غرفة الكشف</span>'}
            </td>
        </tr>
    `).join('');
}

window.addEventListener('clinic:realtime', (e) => {
    const evt = e.detail?.event;
    if (['queue.updated', 'queue.poll', 'visit.ended.next_patient', 'visit.ended.queue_empty', 'nurse.escalation_reminder'].includes(evt)) {
        refreshNurseQueue();
    }
});
</script>
@endpush
