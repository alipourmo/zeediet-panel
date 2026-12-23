@extends('layouts.app')

@section('title', 'دستگاه‌ها')
@section('content')
    <div class="page-header"><div><p class="eyebrow">تجهیزات کلینیک</p><h1>دستگاه‌ها</h1><p class="muted">نوع دستگاه‌های اعلام‌شده ثبت شده؛ هر دستگاه واقعی را با نام/مدل و شناسه موجود اضافه کنید.</p></div><a href="{{ route('admin.devices.create') }}" class="button button-primary"><x-icon name="plus" /> افزودن دستگاه</a></div>
    <section class="panel">
        @if($devices->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="monitor" /></div><h3>دستگاهی ثبت نشده است</h3><p>برای جلوگیری از فرض‌کردن تعداد یا مدل، فقط دستگاه‌های واقعی کلینیک را ثبت کنید.</p><a class="button button-primary" href="{{ route('admin.devices.create') }}">ثبت دستگاه واقعی</a></div>
        @else<div class="table-wrap"><table><thead><tr><th>نام دستگاه</th><th>نوع</th><th>مدل</th><th>شناسه سریال</th><th>خدمات مرتبط</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
@foreach($devices as $device)<tr><td data-label="نام"><strong>{{ $device->name }}</strong></td><td data-label="نوع">{{ config('devices.types.'.$device->device_type, $device->device_type) }}</td><td data-label="مدل">{{ $device->model ?: '—' }}</td><td data-label="سریال" dir="ltr">{{ $device->serial_number ?: '—' }}</td><td data-label="خدمات">{{ $device->services->pluck('name')->join('، ') ?: 'تعریف‌نشده' }}</td><td data-label="وضعیت"><span class="badge {{ $device->is_active ? 'badge-success' : 'badge-danger' }}">{{ $device->is_active ? 'فعال' : 'غیرفعال' }}</span></td><td data-label="عملیات"><div class="action-group"><a class="button button-secondary button-sm" href="{{ route('admin.devices.edit', $device) }}">ویرایش</a><form method="POST" action="{{ route('admin.devices.status', $device) }}" onsubmit="return confirm('وضعیت دستگاه تغییر کند؟')">@csrf @method('PATCH')<button class="button button-quiet button-sm">{{ $device->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form></div></td></tr>
@endforeach</tbody></table></div><div class="pagination-wrap">{{ $devices->links() }}</div>
@endif
    </section>
@endsection
