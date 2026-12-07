@extends('layouts.app')

@section('title', 'سجل التدقيق الأمني')
@section('page_title', 'سجل التدقيق (Audit Log)')

@section('content')
<div class="card">
    <div class="card-title">
        <span>سجل العمليات الحساسة</span>
        <form method="GET" style="display:flex; gap:8px;">
            <input type="text" name="action" value="{{ request('action') }}" class="form-control" placeholder="فلتر بالحدث (مثال: file.download)" style="width:240px;">
            <button type="submit" class="btn btn-outline btn-sm">بحث</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>التاريخ والوقت</th>
                    <th>المستخدم</th>
                    <th>الحدث</th>
                    <th>الهدف</th>
                    <th>القيم الجديدة</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-' }}</td>
                    <td>{{ $log->user->name ?? 'النظام' }}</td>
                    <td><span class="badge badge-info">{{ $log->action }}</span></td>
                    <td>{{ $log->auditable_type }} #{{ $log->auditable_id }}</td>
                    <td><code style="font-size:0.78rem;">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></td>
                    <td><code>{{ $log->ip_address }}</code></td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center; color:#64748b;">لا توجد سجلات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px;">{{ $logs->links() }}</div>
</div>
@endsection
