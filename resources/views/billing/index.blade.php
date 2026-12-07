@extends('layouts.app')

@section('title', 'الحسابات والفواتير واليومية')
@section('page_title', 'الحسابات والمدفوعات وإغلاق اليومية')

@section('content')
<div class="grid grid-4" style="margin-bottom:18px;">
    <div class="stat-card">
        <div class="stat-label">تحصيل اليوم الإجمالي (ج.م)</div>
        <div class="stat-value">{{ number_format($summary['today_collected'], 2) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">كاش اليوم</div>
        <div class="stat-value">{{ number_format($summary['today_cash'], 2) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">شبكة / بطاقة اليوم</div>
        <div class="stat-value">{{ number_format($summary['today_card'], 2) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">إجمالي المديونيات المتبقية</div>
        <div class="stat-value" style="color:#dc2626;">{{ number_format($summary['total_debts'], 2) }}</div>
    </div>
</div>

<div class="grid grid-2" style="grid-template-columns: 1.4fr 0.6fr;">
    <div class="card">
        <div class="card-title">
            <span>الفواتير والمدفوعات</span>
            <div style="display:flex; gap:6px;">
                @foreach(['all'=>'الكل','unpaid'=>'غير مدفوعة','partial'=>'مدفوعة جزئياً','paid'=>'مدفوعة'] as $st=>$lbl)
                    <a href="{{ route('billing.index', ['status' => $st]) }}" class="btn btn-sm {{ $status === $st ? 'btn-primary' : 'btn-outline' }}">{{ $lbl }}</a>
                @endforeach
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم الفاتورة</th>
                        <th>المريض</th>
                        <th>الطبيب</th>
                        <th>الإجمالي</th>
                        <th>المدفوع</th>
                        <th>المتبقي</th>
                        <th>الحالة</th>
                        <th>تحصيل / طباعة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                    <tr>
                        <td><code>{{ $inv->invoice_number }}</code></td>
                        <td><a href="{{ route('patients.show', $inv->patient_id) }}">{{ $inv->patient->full_name }}</a></td>
                        <td>{{ $inv->doctor->user->name }}</td>
                        <td>{{ number_format($inv->total_amount, 2) }}</td>
                        <td style="color:#16a34a;">{{ number_format($inv->paid_amount, 2) }}</td>
                        <td style="color:{{ $inv->balance_due > 0 ? '#dc2626' : '#64748b' }}; font-weight:700;">{{ number_format($inv->balance_due, 2) }}</td>
                        <td>
                            <span class="badge {{ $inv->status === 'paid' ? 'badge-success' : ($inv->status === 'partial' ? 'badge-warning' : 'badge-danger') }}">
                                {{ $inv->status === 'paid' ? 'مدفوعة' : ($inv->status === 'partial' ? 'جزئية' : 'غير مدفوعة') }}
                            </span>
                        </td>
                        <td>
                            <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                @if($inv->balance_due > 0)
                                    <form method="POST" action="{{ route('billing.payments.store', $inv) }}" style="display:flex; gap:4px;">
                                        @csrf
                                        <input type="number" step="0.01" max="{{ $inv->balance_due }}" name="amount" value="{{ $inv->balance_due }}" class="form-control" style="width:85px; padding:4px 6px;" required>
                                        <select name="payment_method" class="form-control" style="width:90px; padding:4px 6px;">
                                            <option value="cash">كاش</option>
                                            <option value="card">فيزا</option>
                                            <option value="bank_transfer">تحويل</option>
                                            <option value="wallet">محفظة</option>
                                        </select>
                                        <button type="submit" class="btn btn-success btn-sm">تحصيل</button>
                                    </form>
                                @endif
                                <a href="{{ route('billing.print', $inv) }}" target="_blank" class="btn btn-outline btn-sm">طباعة</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" style="text-align:center; color:#64748b;">لا توجد فواتير.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">{{ $invoices->links() }}</div>
    </div>

    <div>
        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">إغلاق اليومية (Daily Closure)</div>
            <form method="POST" action="{{ route('billing.close-daily') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">التاريخ</label>
                    <input type="date" name="closure_date" value="{{ $today }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">المصروفات النثرية (ج.م)</label>
                    <input type="number" step="0.01" name="total_expenses" value="0" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">ملاحظات الإغلاق</label>
                    <textarea name="notes" rows="2" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">إغلاق يومية الخزينة</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">سجل إغلاق اليوميات</div>
            @forelse($closures as $cl)
                <div style="border-bottom:1px solid #e2e8f0; padding:8px 0; font-size:0.88rem;">
                    <strong>{{ $cl->closure_date->format('Y-m-d') }}</strong> — الصافي: <strong style="color:#0f766e;">{{ number_format($cl->net_amount, 2) }} ج.م</strong>
                    <br><small style="color:#64748b;">إيراد: {{ number_format($cl->total_revenue, 2) }} | مصروفات: {{ number_format($cl->total_expenses, 2) }}</small>
                </div>
            @empty
                <p style="color:#64748b;">لم يتم إغلاق يوميات بعد.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
