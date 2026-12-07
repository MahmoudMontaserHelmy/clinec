@extends('layouts.app')

@section('title', 'لوحة مدير النظام')
@section('page_title', 'لوحة تحكم مدير النظام')

@section('content')
<div class="grid grid-3" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">المستخدمون النشطون</div>
        <div class="stat-value">{{ $stats['users_count'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">الأطباء المتاحون</div>
        <div class="stat-value">{{ $stats['doctors_count'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">إجمالي المرضى المسجلين</div>
        <div class="stat-value">{{ $stats['patients_count'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">حجوزات اليوم</div>
        <div class="stat-value">{{ $stats['today_appointments'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">الكشوفات المكتملة اليوم</div>
        <div class="stat-value">{{ $stats['today_completed'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">إيرادات اليوم (ج.م)</div>
        <div class="stat-value">{{ number_format($stats['today_revenue'], 2) }}</div>
    </div>
</div>

<div class="card">
    <div class="card-title">
        <span>آخر أحداث سجل التدقيق (Audit Log)</span>
        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline btn-sm">عرض السجل الكامل</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الوقت</th>
                    <th>المستخدم</th>
                    <th>الإجراء</th>
                    <th>الكيان</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentAudits as $log)
                <tr>
                    <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-' }}</td>
                    <td>{{ $log->user->name ?? 'النظام' }}</td>
                    <td><span class="badge badge-info">{{ $log->action }}</span></td>
                    <td>{{ $log->auditable_type }} #{{ $log->auditable_id }}</td>
                    <td><code>{{ $log->ip_address }}</code></td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center; color:#64748b;">لا توجد أحداث مسجلة بعد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
