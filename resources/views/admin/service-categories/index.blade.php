@extends('layouts.app')

@section('title', 'دسته‌بندی خدمات')
@section('content')
    <div class="page-header"><div><p class="eyebrow">کاتالوگ خدمات</p><h1>دسته‌ها و زیردسته‌ها</h1><p class="muted">منبع زمان‌بندی هر زیردسته بر خدمات وابسته اثر می‌گذارد؛ قبل از تغییر ساختار، وابستگی‌ها را بررسی کنید.</p></div><a href="{{ route('admin.services.index') }}" class="button button-secondary">بازگشت به خدمات</a></div>
    <div class="details-grid">
        <section class="panel form-panel">
            <h2>افزودن دسته</h2>
            <form method="POST" action="{{ route('admin.service-categories.store') }}" class="form-stack">@csrf
                <div class="field"><label for="name">نام دسته / زیردسته <span class="required">*</span></label><input id="name" name="name" value="{{ old('name') }}" maxlength="100" required></div>
                <div class="field"><label for="parent_id">دسته بالادستی</label><select id="parent_id" name="parent_id"><option value="">بدون والد (دسته اصلی)</option>
@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected((string)old('parent_id')===(string)$parent->id)>{{ $parent->name }}</option>
@endforeach</select><small class="field-hint">زیردسته فقط می‌تواند زیر یک دسته اصلی قرار بگیرد.</small></div>
                <div class="field"><label for="appointment_resource">منبع زمان‌بندی <span class="required">*</span></label><select id="appointment_resource" name="appointment_resource" required><option value="">انتخاب کنید</option>
@foreach($appointmentResources as $code=>$label)<option value="{{ $code }}" @selected(old('appointment_resource')===$code)>{{ $label }}</option>
@endforeach</select></div>
                <div class="field"><label for="sort_order">ترتیب نمایش</label><input id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', 0) }}"></div>
                <button class="button button-primary" type="submit">ثبت دسته</button>
            </form>
        </section>
        <section class="panel">
            <div class="panel-heading"><div><h2>ساختار فعلی</h2><p class="muted">دسته اصلی و زیرگروه‌های آن</p></div></div>
            <div class="table-wrap"><table><thead><tr><th>نام</th><th>منبع زمان‌بندی</th><th>خدمات مستقیم</th></tr></thead><tbody>
                @forelse($categories as $category)
                    <tr><td><strong>{{ $category->name }}</strong><small class="table-sub">دسته اصلی</small></td><td>{{ $appointmentResources[$category->appointment_resource] ?? 'تعریف نشده' }}</td><td>{{ $category->services->count() }}</td></tr>
                    @foreach($category->children as $child)
                        <tr><td>↳ {{ $child->name }}<small class="table-sub">زیردسته · {{ $category->name }}</small></td><td>{{ $appointmentResources[$child->appointment_resource] ?? 'تعریف نشده' }}</td><td>{{ $child->services->count() }}</td></tr>
                    @endforeach
                @empty
                    <tr><td colspan="3"><div class="empty-state">دسته‌ای ثبت نشده است.</div></td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    </div>
@endsection
