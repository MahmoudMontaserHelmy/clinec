<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>روشتة طبية - {{ $visit->patient->full_name }}</title>
    <link rel="stylesheet" href="{{ asset('css/clinic.css') }}">
</head>
<body style="background:#fff; padding:24px;">
    <div style="max-width:760px; margin:0 auto; border:2px solid #0f766e; border-radius:12px; padding:24px;">
        <div style="display:flex; justify-content:space-between; border-bottom:2px solid #e2e8f0; padding-bottom:14px; margin-bottom:16px;">
            <div>
                <h2 style="margin:0; color:#0f766e;">{{ $visit->doctor->clinic->name ?? 'العيادة التخصصية' }}</h2>
                <div><strong>{{ $visit->doctor->user->name }}</strong> — {{ $visit->doctor->specialty }}</div>
            </div>
            <div style="text-align:left;">
                <div>التاريخ: {{ $visit->started_at->format('Y-m-d') }}</div>
                <div>رقم الزيارة: #{{ $visit->id }}</div>
            </div>
        </div>

        <div style="background:#f8fafc; padding:12px; border-radius:8px; margin-bottom:16px; display:flex; justify-content:space-between;">
            <div><strong>اسم المريض:</strong> {{ $visit->patient->full_name }} ({{ $visit->patient->patient_code }})</div>
            <div><strong>العمر:</strong> {{ $visit->patient->age ? $visit->patient->age . ' سنة' : '-' }}</div>
        </div>

        @if($visit->diagnosis)
            <div style="margin-bottom:14px;"><strong>التشخيص:</strong> {{ $visit->diagnosis }}</div>
        @endif

        <div style="min-height:220px; border:1px dashed #cbd5e1; border-radius:8px; padding:16px; margin-bottom:16px;">
            <div style="font-size:1.3rem; font-weight:700; color:#0f766e; margin-bottom:8px;">R/</div>
            <pre style="margin:0; font-family:inherit; font-size:1.05rem; white-space:pre-wrap;">{{ $visit->prescription_text ?: 'لا توجد أدوية مدونة.' }}</pre>
        </div>

        @if($visit->labRadiologyRequests->count())
        <div style="margin-bottom:16px;">
            <strong>الفحوصات والأشعة المطلوبة:</strong>
            <ul>
                @foreach($visit->labRadiologyRequests as $req)
                    <li>{{ $req->request_type === 'radiology' ? 'أشعة' : 'تحليل' }}: {{ $req->title }} {{ $req->instructions ? "({$req->instructions})" : '' }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @if($visit->follow_up_date)
            <div><strong>موعد المتابعة القادم:</strong> {{ $visit->follow_up_date->format('Y-m-d') }}</div>
        @endif

        <div class="no-print" style="margin-top:20px; text-align:center;">
            <button onclick="window.print()" class="btn btn-primary">طباعة الروشتة</button>
        </div>
    </div>
</body>
</html>
