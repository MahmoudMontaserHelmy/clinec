<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'نظام إدارة العيادة')</title>
    <link rel="stylesheet" href="{{ asset('css/clinic.css') }}">
    @stack('styles')
</head>
<body>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            نظام إدارة العيادة
            <small>{{ auth()->user()->clinic->name ?? 'العيادة' }}</small>
        </div>

        <nav>
            @if(auth()->user()->hasRole('admin'))
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">لوحة المدير</a>
                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">المستخدمون والأطباء</a>
                <a class="nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}" href="{{ route('admin.services.index') }}">الخدمات والأسعار</a>
                <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">إعدادات العيادة</a>
                <a class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">سجل التدقيق</a>
            @endif

            @if(auth()->user()->hasRole('doctor'))
                <a class="nav-link {{ request()->routeIs('doctor.dashboard') ? 'active' : '' }}" href="{{ route('doctor.dashboard') }}">لوحة الدكتور والطابور</a>
            @endif

            @if(auth()->user()->hasRole('nurse'))
                <a class="nav-link {{ request()->routeIs('nurse.dashboard') ? 'active' : '' }}" href="{{ route('nurse.dashboard') }}">شاشة التمريض والطابور</a>
            @endif

            @if(auth()->user()->hasRole('reception'))
                <a class="nav-link {{ request()->routeIs('reception.dashboard') ? 'active' : '' }}" href="{{ route('reception.dashboard') }}">شاشة الاستقبال والحجوزات</a>
            @endif

            @if(Route::has('patients.index'))
                <a class="nav-link {{ request()->routeIs('patients.*') ? 'active' : '' }}" href="{{ route('patients.index') }}">المرضى والسجل الطبي</a>
            @endif

            @if(Route::has('billing.index') && auth()->user()->hasRole('admin', 'reception'))
                <a class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" href="{{ route('billing.index') }}">الحسابات واليومية</a>
            @endif

            @if(Route::has('reports.index') && auth()->user()->hasRole('admin', 'doctor'))
                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">التقارير والإحصائيات</a>
            @endif

            @if(Route::has('notifications.index'))
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">مركز الإشعارات</a>
            @endif
        </nav>

        <div style="margin-top:auto; padding-top:16px; border-top:1px solid rgba(255,255,255,0.1); font-size:0.85rem;">
            <div><strong>{{ auth()->user()->name }}</strong></div>
            <div style="color:#94a3b8; margin-bottom:10px;">{{ auth()->user()->role_label }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm" style="width:100%;">تسجيل الخروج</button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <h2 style="margin:0; font-size:1.1rem;">@yield('page_title', 'لوحة التحكم')</h2>
            </div>
            <div class="topbar-right">
                <span id="ws-status-pill" class="ws-pill disconnected" title="حالة الاتصال اللحظي">
                    <span class="ws-dot"></span>
                    <span id="ws-status-text">اتصال لحظي</span>
                </span>

                <button type="button" id="btn-mute-toggle" class="btn btn-outline btn-sm" title="كتم / تفعيل صوت الإشعارات">
                    {{ auth()->user()->notification_muted ? 'الصوت مكتوم' : 'الصوت مفعل' }}
                </button>

                @if(Route::has('notifications.index'))
                    <a href="{{ route('notifications.index') }}" class="notif-bell-btn" id="notif-bell-link">
                        الإشعارات
                        <span class="notif-badge" id="notif-unread-count" style="display:none;">0</span>
                    </a>
                @endif
            </div>
        </header>

        <main class="content-wrap">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin:0; padding-right:18px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<div id="toast-container" class="toast-container"></div>
@else
    @yield('content')
@endauth

@auth
<script src="{{ asset('js/clinic-realtime.js') }}"></script>
@endauth
@stack('scripts')
</body>
</html>
