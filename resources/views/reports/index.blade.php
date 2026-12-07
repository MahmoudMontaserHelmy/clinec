@extends('layouts.app')

@section('title', 'التقارير والإحصائيات')
@section('page_title', 'التقارير الطبية والمالية ومؤشرات الأداء')

@section('content')
<div class="card" style="margin-bottom:16px;">
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
        <div>
            <label class="form-label">من تاريخ</label>
            <input type="date" name="from" value="{{ $from }}" class="form-control">
        </div>
        <div>
            <label class="form-label">إلى تاريخ</label>
            <input type="date" name="to" value="{{ $to }}" class="form-control">
        </div>
        @if(auth()->user()->hasRole('admin'))
        <div>
            <label class="form-label">الطبيب</label>
            <select name="doctor_id" class="form-control">
                <option value="">كل الأطباء</option>
                @foreach($doctors as $doc)
                    <option value="{{ $doc->id }}" {{ (string)$doctorId === (string)$doc->id ? 'selected' : '' }}>{{ $doc->user->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <button type="submit" class="btn btn-primary">عرض التقرير</button>
    </form>
</div>

<div class="grid grid-4" style="margin-bottom:18px;">
    <div class="stat-card">
        <div class="stat-label">إجمالي الحجوزات</div>
        <div class="stat-value">{{ $kpis['total_appointments'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">الكشوفات المكتملة</div>
        <div class="stat-value">{{ $kpis['completed_visits'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">نسبة الغياب (No-show)</div>
        <div class="stat-value" style="color:#d97706;">{{ $kpis['no_show_rate'] }}%</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">الإيراد المحصل (ج.م)</div>
        <div class="stat-value">{{ number_format($kpis['total_collected'], 2) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">متوسط وقت الانتظار</div>
        <div class="stat-value">{{ $kpis['avg_wait_minutes'] }} د</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">متوسط مدة الكشف</div>
        <div class="stat-value">{{ $kpis['avg_exam_minutes'] }} د</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">المديونيات المستحقة</div>
        <div class="stat-value" style="color:#dc2626;">{{ number_format($kpis['total_due'], 2) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">مساحة الملفات الطبية</div>
        <div class="stat-value" style="font-size:1.3rem;">{{ $storageStats['total_mb'] }} MB ({{ $storageStats['file_count'] }})</div>
    </div>
</div>

<div class="card">
    <div class="card-title">تقرير الأداء والإيرادات لكل طبيب</div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>الطبيب</th>
                    <th>التخصص</th>
                    <th>الحجوزات</th>
                    <th>المكتمل</th>
                    <th>الغياب</th>
                    <th>متوسط الكشف (دقيقة)</th>
                    <th>الإيراد المحصل (ج.م)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($perDoctor as $row)
                <tr>
                    <td><strong>{{ $row['doctor_name'] }}</strong></td>
                    <td>{{ $row['specialty'] }}</td>
                    <td>{{ $row['total_appts'] }}</td>
                    <td>{{ $row['completed'] }}</td>
                    <td>{{ $row['no_show'] }}</td>
                    <td>{{ $row['avg_exam_min'] }}</td>
                    <td><strong>{{ number_format($row['revenue'], 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
