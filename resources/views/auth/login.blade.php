@extends('layouts.app')

@section('title', 'تسجيل الدخول - نظام إدارة العيادة')

@section('content')
<div style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background:linear-gradient(135deg, #0f172a 0%, #0f766e 100%);">
    <div class="card" style="width:100%; max-width:440px; padding:28px;">
        <div style="text-align:center; margin-bottom:20px;">
            <h1 style="margin:0 0 6px; font-size:1.5rem; color:#0f766e;">نظام إدارة العيادة</h1>
            <p style="margin:0; color:#64748b; font-size:0.9rem;">تسجيل الدخول حسب الصلاحية (RBAC)</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">البريد الإلكتروني</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">كلمة المرور</label>
                <input id="password" type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group" style="display:flex; align-items:center; gap:8px;">
                <input id="remember" type="checkbox" name="remember" value="1">
                <label for="remember" style="font-size:0.88rem; cursor:pointer;">تذكرني على هذا الجهاز</label>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">دخول النظام</button>
        </form>

        <div style="margin-top:18px; padding-top:14px; border-top:1px solid #e2e8f0; font-size:0.8rem; color:#475569;">
            <strong>حسابات تجريبية (كلمة المرور: <code>Clinic@123</code>):</strong>
            <ul style="margin:6px 0 0; padding-right:18px;">
                <li>مدير النظام: <code>admin@clinic.local</code></li>
                <li>دكتور باطنة: <code>karim@clinic.local</code></li>
                <li>دكتور أطفال: <code>mona@clinic.local</code></li>
                <li>تمريض: <code>nurse1@clinic.local</code></li>
                <li>الاستقبال: <code>reception@clinic.local</code></li>
            </ul>
        </div>
    </div>
</div>
@endsection
