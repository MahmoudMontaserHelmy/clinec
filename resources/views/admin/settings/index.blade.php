@extends('layouts.app')

@section('title', 'إعدادات العيادة')
@section('page_title', 'إعدادات العيادة والتنبيهات')

@section('content')
<div class="card" style="max-width:760px;">
    <div class="card-title">الإعدادات التشغيلية القابلة للضبط</div>
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @foreach($settings as $setting)
            <div class="form-group">
                <label class="form-label">{{ $setting->description ?: $setting->setting_key }} (<code>{{ $setting->setting_key }}</code>)</label>
                <input type="text" name="settings[{{ $setting->setting_key }}]" value="{{ $setting->setting_value }}" class="form-control">
            </div>
        @endforeach
        <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
    </form>
</div>
@endsection
