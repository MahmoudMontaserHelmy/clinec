@extends('layouts.app')

@section('title', 'إدارة المستخدمين والأطباء')
@section('page_title', 'إدارة المستخدمين والأطباء (RBAC)')

@section('content')
<div class="grid grid-2" style="grid-template-columns: 360px 1fr;">
    <div class="card">
        <div class="card-title">إضافة مستخدم جديد</div>
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">الاسم الكامل</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">البريد الإلكتروني</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">رقم الهاتف</label>
                <input type="text" name="phone" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">كلمة المرور</label>
                <input type="password" name="password" class="form-control" minlength="8" required>
            </div>
            <div class="form-group">
                <label class="form-label">الدور الوظيفي</label>
                <select name="role" id="role-select" class="form-control" required onchange="document.getElementById('doctor-fields').style.display = this.value === 'doctor' ? 'block' : 'none';">
                    <option value="reception">استقبال / سكرتارية</option>
                    <option value="nurse">ممرض / ممرضة</option>
                    <option value="doctor">طبيب</option>
                    <option value="admin">مدير النظام</option>
                </select>
            </div>
            <div id="doctor-fields" style="display:none; background:#f8fafc; padding:12px; border-radius:8px; margin-bottom:12px;">
                <div class="form-group">
                    <label class="form-label">التخصص الطبي</label>
                    <input type="text" name="specialty" class="form-control" placeholder="مثال: باطنة وقلب">
                </div>
                <div class="form-group">
                    <label class="form-label">رقم الغرفة</label>
                    <input type="text" name="room_number" class="form-control" placeholder="غرفة 3">
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">سعر الكشف</label>
                        <input type="number" step="0.01" name="consultation_fee" class="form-control" value="250">
                    </div>
                    <div class="form-group">
                        <label class="form-label">سعر المتابعة</label>
                        <input type="number" step="0.01" name="followup_fee" class="form-control" value="100">
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">حفظ المستخدم</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">قائمة فريق العمل</div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد</th>
                        <th>الدور</th>
                        <th>التخصص / الغرفة</th>
                        <th>الحالة</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td><strong>{{ $user->name }}</strong><br><small style="color:#64748b;">{{ $user->phone }}</small></td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge badge-primary">{{ $user->role_label }}</span></td>
                        <td>
                            @if($user->doctorProfile)
                                {{ $user->doctorProfile->specialty }} ({{ $user->doctorProfile->room_number ?? '-' }})
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-danger' }}">
                                {{ $user->is_active ? 'نشط' : 'معطل' }}
                            </span>
                        </td>
                        <td>
                            @if($user->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm">
                                    {{ $user->is_active ? 'تعطيل' : 'تفعيل' }}
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px;">{{ $users->links() }}</div>
    </div>
</div>
@endsection
