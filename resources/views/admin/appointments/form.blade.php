@extends('layouts.app')

@section('title', $editing ? 'جابه‌جایی نوبت' : 'ثبت نوبت')
@section('content')
    <div class="page-header"><div><p class="eyebrow">پذیرش</p><h1>{{ $editing ? 'ویرایش یا جابه‌جایی نوبت' : 'ثبت نوبت جدید' }}</h1><p class="muted">زمان‌ها به وقت تهران‌اند؛ مدت نوبت را دستی وارد کنید و ساعات کاریِ تنظیم‌شده برای دسته خدمت رعایت می‌شود.</p></div><a href="{{ $editing ? route('admin.appointments.show', $appointment) : route('admin.appointments.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ $editing ? route('admin.appointments.update', $appointment) : route('admin.appointments.store') }}" class="form-grid">@csrf @if($editing)@method('PUT')@endif
        <div class="field field-full"><label for="client-search">مراجع <span class="required">*</span></label>
            <div class="client-picker" x-data="clientPicker(@js(route('admin.clients.search')), @js($initialClient ? ['id'=>$initialClient->id,'label'=>$initialClient->full_name,'mobile'=>auth()->user()->hasPermissionTo('clients.view') ? $initialClient->mobile : null,'file_number'=>$initialClient->file_number] : null))">
                <input id="client-search" type="search" x-model="query" @input="search" autocomplete="off" placeholder="برای جست‌وجو دست‌کم دو نویسه وارد کنید" aria-describedby="client-picker-help">
                <input type="hidden" name="client_id" :value="clientId">
                <small id="client-picker-help" class="field-hint">جست‌وجو روی پرونده‌های فعال انجام می‌شود.</small>
                <div class="picker-feedback" x-show="loading" x-cloak role="status">در حال جست‌وجو…</div>
                <div class="picker-feedback picker-error" x-show="error" x-cloak x-text="error"></div>
                <div class="picker-results" x-show="results.length" x-cloak>
                    <template x-for="client in results" :key="client.id"><button type="button" class="picker-result" @click="choose(client)"><span><strong x-text="client.label"></strong><small><span x-text="client.file_number"></span><template x-if="client.mobile"><span> · <span x-text="client.mobile"></span></span></template></small></span><span aria-hidden="true">انتخاب ←</span></button></template>
                </div>
                <div class="picker-feedback" x-show="query.trim().length >= 2 && !loading && !error && results.length === 0 && !clientId" x-cloak>نتیجه‌ای پیدا نشد؛ ابتدا پرونده مراجع را بسازید.</div>
            </div>
        </div>
        <div class="field field-full"><label>خدمت <span class="required">*</span></label><div class="service-choices" x-data="serviceCatalogFilter"><input class="service-catalog-search" type="search" x-model="query" placeholder="جست‌وجوی خدمت، کد یا ناحیه بدن" aria-label="جست‌وجوی خدمت">
            @forelse($services as $service)
                @php($currentPrice=$service->prices->first())
                <label class="service-choice" x-show="matches($el)" data-search="{{ mb_strtolower($service->name.' '.($service->code ?? '').' '.($service->category?->parent?->name ?? '').' '.($service->category?->name ?? '').' '.$service->bodyRegions->pluck('name')->join(' ')) }}">
                    <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, (array) old('service_ids', $editing ? $appointment->services->pluck('id')->all() : [])))>
                    <span><strong>{{ $service->name }}</strong><small>
                        {{ $service->category?->parent?->name ? $service->category->parent->name.' / ' : '' }}{{ $service->category?->name ?? 'بدون دسته' }} ·
                        {{ $appointmentResources[$service->category?->appointment_resource] ?? 'منبع زمان‌بندی تعریف نشده' }} ·
                        {{ $service->duration_minutes ? number_format($service->duration_minutes).' دقیقه' : 'مدت تعریف نشده' }} ·
                        {{ $currentPrice ? \App\Services\MoneyFormatter::format($currentPrice->getRawOriginal('price')).' تومان' : 'تعرفه تعریف نشده' }}
                        {{ $service->bodyRegions->isNotEmpty() ? ' · '.$service->bodyRegions->pluck('name')->join('، ') : '' }}
                        {{ $service->requires_operator ? ' · نیازمند اپراتور' : '' }}{{ $service->requires_specialist ? ' · نیازمند متخصص تغذیه' : '' }}
                    </small></span>
                </label>
            @empty<div class="empty-inline">خدمت فعالی تعریف نشده است؛ ابتدا از بخش خدمات، یک خدمت ثبت کنید.</div>@endforelse
        </div></div>
        @php($initialGregorianDate=old('appointment_date', $editing ? $appointment->appointment_date->format('Y-m-d') : $initialDate))
        <div class="field"><label for="appointment_date_jalali">تاریخ نوبت، شمسی <span class="required">*</span></label><div x-data="jalaliDateInput(@js($initialGregorianDate), @js(config('app.timezone')))" class="jalali-date-input"><input id="appointment_date_jalali" x-ref="jalaliDate" type="text" inputmode="numeric" autocomplete="off" dir="ltr" x-model="jalali" @input="convert" placeholder="۱۴۰۵/۰۱/۰۱" required><input type="hidden" name="appointment_date" :value="gregorian"><small class="field-hint">روز/ماه/سال شمسی؛ ذخیره داخلی تاریخ به میلادی است.</small><small class="field-error" x-show="error" x-text="error" role="alert"></small></div></div>
        <div class="field"><label for="device_id">دستگاه <span class="muted">(برای دسته دستگاهی الزامی)</span></label><select id="device_id" name="device_id"><option value="">انتخاب کنید</option>@foreach($devices as $device)<option value="{{ $device->id }}" @selected((string)old('device_id', $editing ? $appointment->device_id : '')===(string)$device->id)>{{ $device->name }} · {{ $device->services->pluck('name')->join('، ') }}</option>@endforeach</select><small class="field-hint">دستگاه باید برای همه خدمات دستگاهی این نوبت مجاز باشد و هم‌زمان دوباره رزرو نشده باشد.</small></div>
        <div class="field"><label for="assigned_staff_id">متخصص / مسئول</label><select id="assigned_staff_id" name="assigned_staff_id"><option value="">تعیین‌نشده</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected((string) old('assigned_staff_id', $editing ? $appointment->assigned_staff_id : '')===(string)$person->id)>{{ $person->name }}</option>@endforeach</select><small class="field-hint">برای دسته تغذیه یا خدمت نیازمند متخصص، مسئول باید متخصص تغذیه باشد؛ تداخل زمانی کنترل می‌شود.</small></div>
        <div class="field"><label for="assigned_operator_id">اپراتور دستگاه</label><select id="assigned_operator_id" name="assigned_operator_id"><option value="">تعیین‌نشده</option>@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected((string) old('assigned_operator_id', $editing ? $appointment->assigned_operator_id : '')===(string)$operator->id)>{{ $operator->name }}</option>@endforeach</select><small class="field-hint">برای خدماتی که نیاز به اپراتور دارند، انتخاب اپراتور دارای نقش مربوطه الزامی است.</small></div>
        <div class="field"><label for="start_time">ساعت شروع <span class="required">*</span></label><input id="start_time" name="start_time" type="time" dir="ltr" value="{{ old('start_time', $editing ? substr($appointment->start_time,0,5) : '') }}" required></div>
        <div class="field"><label for="end_time">ساعت پایان <span class="required">*</span></label><input id="end_time" name="end_time" type="time" dir="ltr" value="{{ old('end_time', $editing ? substr($appointment->end_time,0,5) : '') }}" required></div>
        <div class="field field-full"><label for="notes">یادداشت نوبت <span class="muted">(اختیاری)</span></label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $editing ? $appointment->notes : '') }}</textarea></div>
        <div class="form-footer field-full"><p class="small-note">نوبت جدید با وضعیت «در انتظار» ثبت می‌شود. لغو به ثبت دلیل نیاز دارد و جریمه‌ای به‌صورت خودکار اعمال نمی‌شود.</p><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره زمان نوبت' : 'ثبت نوبت' }}</button></div>
    </form></section>
@endsection
