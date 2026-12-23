@extends('layouts.app')

@section('title', 'خدمات و تعرفه‌ها')
@section('content')
    <div class="page-header"><div><p class="eyebrow">عملیات کلینیک</p><h1>خدمات و تعرفه‌ها</h1><p class="muted">تعرفه، مدت و ناحیه‌ها فقط با اطلاعات تأییدشده ثبت می‌شوند.</p></div><div class="header-actions"><a href="{{ route('admin.service-categories.index') }}" class="button button-secondary">مدیریت دسته‌ها</a><a href="{{ route('admin.services.create') }}" class="button button-primary"><x-icon name="plus" /> خدمت جدید</a></div></div>
    <section class="panel">
        @if($services->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="concierge-bell" /></div><h3>هنوز خدمتی تعریف نشده</h3><p>فهرست پایه پس از اجرای seed استاندارد در دسترس است؛ قیمت و مدت پیش‌فرضی حدس زده نمی‌شود.</p><a class="button button-primary" href="{{ route('admin.services.create') }}">ثبت خدمت</a></div>
        @else<div class="table-wrap"><table><thead><tr><th>خدمت</th><th>دسته / نوع</th><th>ناحیه / اجرا</th><th>مدت پیش‌فرض</th><th>تعرفه فعال</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
            @foreach($services as $service)@php($price=$service->prices->first())
                <tr>
                    <td data-label="خدمت"><strong>{{ $service->name }}</strong><small class="table-sub">{{ $service->code ?? 'بدون کد' }} · {{ $service->description ?: '—' }}</small></td>
                    <td data-label="دسته / نوع">{{ $service->category?->parent?->name ? $service->category->parent->name.' / ' : '' }}{{ $service->category?->name ?? '—' }}<small class="table-sub">{{ $serviceTypes[$service->service_type] ?? 'نوع تعریف نشده' }} · {{ $appointmentResources[$service->category?->appointment_resource] ?? 'منبع تعریف نشده' }}</small></td>
                    <td data-label="ناحیه / اجرا">{{ $service->bodyRegions->pluck('name')->join('، ') ?: '—' }}<small class="table-sub">{{ $deliveryModes[$service->delivery_mode] ?? 'نوع ارائه مشخص نشده' }}{{ $service->requires_operator ? ' · اپراتور' : '' }}{{ $service->requires_specialist ? ' · متخصص تغذیه' : '' }}</small></td>
                    <td data-label="مدت">{{ $service->duration_minutes ? number_format($service->duration_minutes).' دقیقه' : 'تعریف نشده' }}</td>
                    <td data-label="تعرفه"><strong>{{ $price ? \App\Services\MoneyFormatter::format($price->getRawOriginal('price')).' تومان' : 'تعریف نشده' }}</strong></td>
                    <td data-label="وضعیت"><span class="badge {{ $service->is_active ? 'badge-success' : 'badge-danger' }}">{{ $service->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                    <td data-label="عملیات"><div class="action-group"><a href="{{ route('admin.services.edit', $service) }}" class="button button-secondary button-sm">ویرایش</a><form method="POST" action="{{ route('admin.services.status', $service) }}" onsubmit="return confirm('وضعیت خدمت تغییر کند؟')">@csrf @method('PATCH')<button class="button button-quiet button-sm" type="submit">{{ $service->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form></div></td>
                </tr>
            @endforeach
        </tbody></table></div><div class="pagination-wrap">{{ $services->links() }}</div>
@endif
    </section>
@endsection
