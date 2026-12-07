@extends('layouts.app')

@section('title', 'شاشة الاستقبال والحجوزات')
@section('page_title', 'شاشة الاستقبال والحجوزات والطابور')

@section('content')
<div class="grid grid-2" style="grid-template-columns: 390px 1fr;">
    <div class="card">
        <div class="card-title">
            <span>حجز موعد / إضافة للدور</span>
            <a href="{{ route('patients.index') }}" class="btn btn-outline btn-sm">+ مريض جديد</a>
        </div>

        <div class="form-group">
            <label class="form-label">بحث سريع عن مريض</label>
            <input type="text" id="quick-patient-search" class="form-control" placeholder="اكتب الاسم أو رقم التليفون أو الكود...">
        </div>

        <form method="POST" action="{{ route('appointments.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">المريض *</label>
                <select name="patient_id" id="patient-select" class="form-control" required>
                    <option value="">-- اختر المريض --</option>
                    @foreach($patients as $pt)
                        <option value="{{ $pt->id }}">{{ $pt->full_name }} ({{ $pt->phone }} - {{ $pt->patient_code }})</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">الطبيب *</label>
                <select name="doctor_id" id="doctor-select" class="form-control" required onchange="syncDefaultPrice()">
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}" data-consult="{{ $doc->consultation_fee }}" data-followup="{{ $doc->followup_fee }}">
                            {{ $doc->user->name }} — {{ $doc->specialty }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label">نوع الزيارة *</label>
                    <select name="visit_type" id="visit-type-select" class="form-control" onchange="syncDefaultPrice()">
                        <option value="examination">كشف</option>
                        <option value="consultation">استشارة</option>
                        <option value="followup">متابعة</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">طريقة الحجز *</label>
                    <select name="booking_mode" id="booking-mode-select" class="form-control" onchange="toggleScheduledInput()">
                        <option value="scheduled">حجز بميعاد</option>
                        <option value="walk_in">بالدور (Walk-in)</option>
                    </select>
                </div>
            </div>

            <div class="form-group" id="scheduled-at-group">
                <label class="form-label">الميعاد المطلوب</label>
                <input type="datetime-local" name="scheduled_at" class="form-control" value="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}">
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label">الخدمة (اختياري)</label>
                    <select name="service_id" id="service-select" class="form-control" onchange="syncServicePrice()">
                        <option value="">-- حسب تسعيرة الطبيب --</option>
                        @foreach($services as $srv)
                            <option value="{{ $srv->id }}" data-price="{{ $srv->default_price }}">{{ $srv->name }} ({{ $srv->default_price }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">السعر (ج.م)</label>
                    <input type="number" step="0.01" name="price" id="price-input" class="form-control" value="{{ $doctors->first()->consultation_fee ?? 250 }}">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">ملاحظات</label>
                <input type="text" name="notes" class="form-control">
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">تأكيد الحجز وإرسال إشعار للدكتور</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">
            <span>حجوزات وطابور اليوم ({{ $date }})</span>
            <form method="GET" style="display:flex; gap:8px; align-items:center;">
                <input type="date" name="date" value="{{ $date }}" class="form-control" style="width:155px;">
                <select name="doctor_id" class="form-control" style="width:180px;">
                    <option value="">كل الأطباء</option>
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}" {{ (string)$doctorId === (string)$doc->id ? 'selected' : '' }}>{{ $doc->user->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-outline btn-sm">تصفية</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الدور</th>
                        <th>المريض</th>
                        <th>الطبيب</th>
                        <th>النوع / الميعاد</th>
                        <th>الحالة</th>
                        <th>السعر</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($appointments as $appt)
                    <tr>
                        <td><span class="badge badge-primary">#{{ $appt->queue_number }}</span></td>
                        <td>
                            <a href="{{ route('patients.show', $appt->patient_id) }}"><strong>{{ $appt->patient->full_name }}</strong></a>
                            <br><small style="color:#64748b;">{{ $appt->patient->phone }}</small>
                        </td>
                        <td>{{ $appt->doctor->user->name }}</td>
                        <td>
                            {{ $appt->visit_type_label }}
                            <br><small style="color:#64748b;">{{ $appt->scheduled_at ? $appt->scheduled_at->format('H:i') : 'Walk-in' }}</small>
                        </td>
                        <td>
                            @php
                                $badgeMap = [
                                    'booked' => 'badge-info',
                                    'waiting' => 'badge-warning',
                                    'vitals_ready' => 'badge-primary',
                                    'in_consultation' => 'badge-success',
                                    'completed' => 'badge-success',
                                    'cancelled' => 'badge-danger',
                                    'no_show' => 'badge-danger',
                                ];
                            @endphp
                            <span class="badge {{ $badgeMap[$appt->status] ?? '' }}">{{ $appt->status_label }}</span>
                        </td>
                        <td>{{ number_format($appt->price, 2) }}</td>
                        <td>
                            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                @if($appt->status === 'booked')
                                    <form method="POST" action="{{ route('appointments.arrive', $appt) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">وصل العيادة</button>
                                    </form>
                                @endif

                                @if(!in_array($appt->status, ['completed', 'cancelled', 'no_show']))
                                    <form method="POST" action="{{ route('appointments.cancel', $appt) }}" onsubmit="return confirm('تأكيد إلغاء الحجز؟');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-danger btn-sm">إلغاء</button>
                                    </form>
                                @endif

                                @if(Route::has('billing.create-from-appointment') && !$appt->invoice && $appt->status !== 'cancelled')
                                    <form method="POST" action="{{ route('billing.create-from-appointment', $appt) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">فاتورة</button>
                                    </form>
                                @elseif($appt->invoice && Route::has('billing.index'))
                                    <a href="{{ route('billing.index', ['invoice_id' => $appt->invoice->id]) }}" class="btn btn-outline btn-sm">
                                        {{ $appt->invoice->status === 'paid' ? 'مدفوعة' : 'تحصيل' }}
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" style="text-align:center; color:#64748b;">لا توجد حجوزات لهذا اليوم.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleScheduledInput() {
    const mode = document.getElementById('booking-mode-select').value;
    document.getElementById('scheduled-at-group').style.display = mode === 'scheduled' ? 'block' : 'none';
}
function syncDefaultPrice() {
    const docSel = document.getElementById('doctor-select');
    const opt = docSel.options[docSel.selectedIndex];
    const type = document.getElementById('visit-type-select').value;
    if (!opt) return;
    document.getElementById('price-input').value = type === 'followup' ? opt.dataset.followup : opt.dataset.consult;
}
function syncServicePrice() {
    const srvSel = document.getElementById('service-select');
    const opt = srvSel.options[srvSel.selectedIndex];
    if (opt && opt.dataset.price) {
        document.getElementById('price-input').value = opt.dataset.price;
    } else {
        syncDefaultPrice();
    }
}
document.getElementById('quick-patient-search').addEventListener('input', async function (e) {
    const q = e.target.value.trim();
    const res = await fetch(`/api/v1/patients/search?q=${encodeURIComponent(q)}`);
    if (!res.ok) return;
    const json = await res.json();
    const sel = document.getElementById('patient-select');
    sel.innerHTML = '<option value="">-- اختر المريض --</option>';
    (json.data || []).forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = `${p.full_name} (${p.phone} - ${p.patient_code})`;
        sel.appendChild(opt);
    });
});
</script>
@endpush
