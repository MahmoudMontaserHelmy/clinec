@extends('layouts.app')

@section('title', 'الخدمات والأسعار والأطباء')
@section('page_title', 'إدارة الخدمات والأسعار وأتعاب الأطباء')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <div class="card-title">إضافة خدمة طبية</div>
        <form method="POST" action="{{ route('admin.services.store') }}" style="margin-bottom:18px;">
            @csrf
            <div class="grid grid-3">
                <div class="form-group">
                    <label class="form-label">اسم الخدمة</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">التصنيف</label>
                    <select name="category" class="form-control">
                        <option value="consultation">كشف</option>
                        <option value="review">استشارة</option>
                        <option value="followup">متابعة</option>
                        <option value="procedure">إجراء طبي</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">السعر الافتراضي</label>
                    <input type="number" step="0.01" name="default_price" class="form-control" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">إضافة الخدمة</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الخدمة</th>
                        <th>التصنيف</th>
                        <th>السعر (ج.م)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($services as $service)
                    <tr>
                        <td>{{ $service->name }}</td>
                        <td><span class="badge">{{ $service->category }}</span></td>
                        <td><strong>{{ number_format($service->default_price, 2) }}</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">إعدادات وأتعاب الأطباء</div>
        @foreach($doctors as $doctor)
            <form method="POST" action="{{ route('admin.doctors.update', $doctor) }}" style="border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-bottom:12px;">
                @csrf
                @method('PUT')
                <div style="font-weight:700; margin-bottom:8px;">{{ $doctor->user->name }}</div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">التخصص</label>
                        <input type="text" name="specialty" class="form-control" value="{{ $doctor->specialty }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">الغرفة</label>
                        <input type="text" name="room_number" class="form-control" value="{{ $doctor->room_number }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">سعر الكشف</label>
                        <input type="number" step="0.01" name="consultation_fee" class="form-control" value="{{ $doctor->consultation_fee }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">سعر المتابعة</label>
                        <input type="number" step="0.01" name="followup_fee" class="form-control" value="{{ $doctor->followup_fee }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">مدة الكشف (دقيقة)</label>
                        <input type="number" name="consultation_slot_minutes" class="form-control" value="{{ $doctor->consultation_slot_minutes }}" required>
                    </div>
                    <div class="form-group" style="display:flex; align-items:end; gap:8px;">
                        <label style="display:flex; align-items:center; gap:6px; margin-bottom:8px;">
                            <input type="checkbox" name="is_available" value="1" {{ $doctor->is_available ? 'checked' : '' }}>
                            متاح للحجز
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-outline btn-sm">حفظ التعديلات</button>
            </form>
        @endforeach
    </div>
</div>
@endsection
