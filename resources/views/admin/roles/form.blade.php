@extends('layouts.app')

@section('title', $editing ? 'ویرایش مجوزها' : 'نقش جدید')
@section('content')
    <div class="page-header"><div><p class="eyebrow">مدیریت دسترسی</p><h1>{{ $editing ? 'تنظیم مجوزهای نقش' : 'ایجاد نقش سفارشی' }}</h1><p class="muted">تغییر دسترسی‌ها روی همه کاربران این نقش اثر می‌گذارد.</p></div><a href="{{ route('admin.roles.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}">@csrf @if($editing)@method('PUT')
@endif
        <div class="form-grid">
            @unless($editing)<div class="field"><label for="name">شناسه لاتین نقش <span class="required">*</span></label><input id="name" name="name" dir="ltr" pattern="[a-z0-9_-]+" value="{{ old('name') }}" placeholder="clinic_assistant" required maxlength="100"><small class="field-hint">فقط حروف کوچک انگلیسی، عدد، خط تیره و زیرخط.</small></div>
@endunless
            <div class="field"><label for="display_name">نام نمایشی <span class="required">*</span></label><input id="display_name" name="display_name" value="{{ old('display_name', $role->display_name) }}" required maxlength="150"></div>
            <div class="field field-full"><label for="description">توضیحات</label><textarea id="description" name="description" rows="2" maxlength="500">{{ old('description', $role->description) }}</textarea></div>
        </div>
        <div class="permission-groups"><h2>مجوزها</h2>
            @foreach($permissions as $module => $items)<fieldset class="permission-group"><legend>{{ $module }}</legend><div class="permission-list">
                @foreach($items as $permission)<label class="permission-item"><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, (array) old('permissions', $role->permissions->pluck('id')->all())))><span><strong>{{ $permission->display_name }}</strong><small dir="ltr">{{ $permission->name }}</small></span></label>
@endforeach
            </div></fieldset>
@endforeach
        </div>
        <div class="form-footer"><p class="small-note">نقش مدیر سیستم سیستمی است و مجوزهای آن قابل تغییر نیست.</p><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره تغییرات' : 'ایجاد نقش' }}</button></div>
    </form></section>
@endsection
