@extends('layouts.app')

@section('title', 'مركز الإشعارات')
@section('page_title', 'مركز الإشعارات والتنبيهات')

@section('content')
<div class="card">
    <div class="card-title">
        <div style="display:flex; gap:8px; align-items:center;">
            <span>سجل الإشعارات (غير المقروء: {{ $unreadCount }})</span>
            <a href="{{ route('notifications.index', ['filter' => 'all']) }}" class="btn btn-sm {{ $filter === 'all' ? 'btn-primary' : 'btn-outline' }}">الكل</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="btn btn-sm {{ $filter === 'unread' ? 'btn-primary' : 'btn-outline' }}">غير مقروء</a>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">تعليم الكل كمقروء</button>
        </form>
    </div>

    @forelse($notifications as $notif)
        <div style="border:1px solid #e2e8f0; border-right:4px solid {{ $notif->read_at ? '#cbd5e1' : ($notif->priority === 'urgent' ? '#dc2626' : '#0f766e') }}; background:{{ $notif->read_at ? '#fff' : '#f0fdfa' }}; border-radius:10px; padding:12px 14px; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; gap:12px;">
            <div>
                <div style="font-weight:700;">
                    {{ $notif->title }}
                    @if(!$notif->read_at)
                        <span class="badge badge-primary">جديد</span>
                    @endif
                    @if($notif->priority === 'urgent')
                        <span class="badge badge-danger">عاجل</span>
                    @elseif($notif->priority === 'high')
                        <span class="badge badge-warning">مهم</span>
                    @endif
                </div>
                <div style="color:#334155; margin:4px 0;">{{ $notif->body }}</div>
                <small style="color:#64748b;">{{ $notif->created_at ? $notif->created_at->format('Y-m-d H:i:s') : '' }} | نوع: <code>{{ $notif->type }}</code></small>
            </div>
            <div>
                <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-primary btn-sm">
                        {{ $notif->action_url ? 'فتح التفاصيل' : 'تمت القراءة' }}
                    </button>
                </form>
            </div>
        </div>
    @empty
        <p style="text-align:center; color:#64748b; padding:24px 0;">لا توجد إشعارات لعرضها.</p>
    @endforelse

    <div style="margin-top:14px;">{{ $notifications->links() }}</div>
</div>
@endsection
