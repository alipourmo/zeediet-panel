@extends('layouts.app')

@section('title', $editing ? 'جابه‌جایی نوبت' : 'ثبت نوبت')
@section('content')
<div class="appointment-editor" dir="rtl">
    <div class="page-header">
        <div><p class="eyebrow">پذیرش</p><h1>{{ $editing ? 'ویرایش نوبت' : 'ثبت نوبت جدید' }}</h1><p class="muted">اطلاعات مراجع، خدمات و زمان نوبت را وارد کنید.</p></div>
        <a href="{{ $editing ? route('admin.appointments.show', $appointment) : route('admin.appointments.index') }}" class="button button-secondary">بازگشت</a>
    </div>
    <form method="POST" action="{{ $editing ? route('admin.appointments.update', $appointment) : route('admin.appointments.store') }}">
        @csrf
        @if($editing)
            @method('PUT')
        @endif
        <section class="panel appointment-section">
            <h2>۱. انتخاب مراجع</h2>
            <div class="field">
                <label for="client-search">نام، موبایل یا شماره پرونده <span class="required">*</span></label>
                <div class="client-picker" x-data="clientPicker(@js(route('admin.clients.search')), @js($initialClient ? ['id'=>$initialClient->id,'label'=>$initialClient->full_name,'mobile'=>auth()->user()->hasPermissionTo('clients.view') ? $initialClient->mobile : null,'file_number'=>$initialClient->file_number] : null))">
                    <input id="client-search" type="search" x-model="query" @input="search" autocomplete="off" placeholder="جست‌وجوی مراجع" aria-describedby="client-picker-help">
                    <input type="hidden" name="client_id" :value="clientId">
                    <small id="client-picker-help" class="field-hint">حداقل دو نویسه وارد کنید و مراجع را از فهرست انتخاب کنید.</small>
                    <div class="picker-feedback" x-show="loading" x-cloak role="status">در حال جست‌وجو…</div>
                    <div class="picker-feedback picker-error" x-show="error" x-cloak x-text="error"></div>
                    <div class="picker-results" x-show="results.length" x-cloak>
                        <template x-for="client in results" :key="client.id">
                            <button type="button" class="picker-result" @click="choose(client)">
                                <span><strong x-text="client.label"></strong><small><bdi x-text="client.file_number"></bdi><template x-if="client.mobile"><span> · <bdi x-text="client.mobile"></bdi></span></template></small></span>
                                <span>انتخاب</span>
                            </button>
                        </template>
                    </div>
                    <div class="picker-feedback" x-show="query.trim().length >= 2 && !loading && !error && results.length === 0 && !clientId" x-cloak>مراجعی پیدا نشد.</div>
                </div>
            </div>
        </section>
        <section class="panel appointment-section">
            <h2>۲. انتخاب خدمات</h2>
            <p class="section-description">یک یا چند خدمت را انتخاب کنید. برای یافتن سریع‌تر از جست‌وجو استفاده کنید.</p>
            <div class="service-choices" x-data="serviceCatalogFilter">
                <input class="service-catalog-search" type="search" x-model="query" placeholder="جست‌وجوی نام یا کد خدمت" aria-label="جست‌وجوی خدمت">
                <div class="appointment-service-list">
                    @forelse($services as $service)
                        @php($currentPrice = $service->prices->first())
                        <label class="service-choice" x-show="matches($el)" data-search="{{ mb_strtolower($service->name.' '.($service->code ?? '').' '.($service->category?->parent?->name ?? '').' '.($service->category?->name ?? '').' '.$service->bodyRegions->pluck('name')->join(' ')) }}">
                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, (array) old('service_ids', $editing ? $appointment->services->pluck('id')->all() : [])))>
                            <span class="service-choice-content">
                                <strong>{{ $service->name }}</strong>
                                <small>{{ $service->category?->parent?->name ? $service->category->parent->name.' / ' : '' }}{{ $service->category?->name ?? 'بدون دسته' }}</small>
                                <small>{{ $appointmentResources[$service->category?->appointment_resource] ?? 'منبع زمان‌بندی تعریف نشده' }} · {{ $service->duration_minutes ? number_format($service->duration_minutes).' دقیقه' : 'مدت تعریف نشده' }} · {{ $currentPrice ? \App\Services\MoneyFormatter::format($currentPrice->getRawOriginal('price')).' تومان' : 'تعرفه تعریف نشده' }}</small>
                                @if($service->bodyRegions->isNotEmpty() || $service->requires_operator || $service->requires_specialist)
                                    <small>{{ $service->bodyRegions->pluck('name')->join('، ') }} {{ $service->requires_operator ? ' · نیازمند اپراتور' : '' }} {{ $service->requires_specialist ? ' · نیازمند متخصص تغذیه' : '' }}</small>
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="empty-inline">خدمت فعالی تعریف نشده است.</p>
                    @endforelse
                </div>
            </div>
        </section>
        <section class="panel appointment-section">
            <h2>۳. تاریخ و ساعت</h2>
            <p class="section-description">زمان‌ها به وقت تهران هستند.</p>
            <div class="appointment-fields">
                @php($initialGregorianDate = old('appointment_date', $editing ? $appointment->appointment_date->format('Y-m-d') : $initialDate))
                <div class="field">
                    <label for="appointment_date_jalali">تاریخ شمسی <span class="required">*</span></label>
                    <div x-data="jalaliDateInput(@js($initialGregorianDate), @js(config('app.timezone')))" class="jalali-date-input">
                        <input id="appointment_date_jalali" x-ref="jalaliDate" type="text" inputmode="numeric" autocomplete="off" dir="ltr" x-model="jalali" @input="convert" placeholder="۱۴۰۵/۰۱/۰۱" required>
                        <input type="hidden" name="appointment_date" :value="gregorian">
                        <small class="field-hint">سال / ماه / روز</small>
                        <small class="field-error" x-show="error" x-text="error" role="alert"></small>
                    </div>
                </div>
                <div class="field"><label for="start_time">ساعت شروع <span class="required">*</span></label><input id="start_time" name="start_time" type="time" dir="ltr" value="{{ old('start_time', $editing ? substr($appointment->start_time,0,5) : '') }}" required></div>
                <div class="field"><label for="end_time">ساعت پایان <span class="required">*</span></label><input id="end_time" name="end_time" type="time" dir="ltr" value="{{ old('end_time', $editing ? substr($appointment->end_time,0,5) : '') }}" required></div>
            </div>
        </section>
        <section class="panel appointment-section">
            <h2>۴. دستگاه و مسئولان</h2>
            <p class="section-description">بر اساس خدمات انتخاب‌شده، دستگاه و مسئول مربوط را مشخص کنید.</p>
            <div class="appointment-fields">
                <div class="field">
                    <label for="device_id">دستگاه</label>
                    <select id="device_id" name="device_id"><option value="">انتخاب کنید</option>
                        @foreach($devices as $device)
                            <option value="{{ $device->id }}" @selected((string)old('device_id', $editing ? $appointment->device_id : '') === (string)$device->id)>{{ $device->name }} · {{ $device->services->pluck('name')->join('، ') }}</option>
                        @endforeach
                    </select>
                    <small class="field-hint">برای خدمات دستگاهی، دستگاه مجاز را انتخاب کنید.</small>
                </div>
                <div class="field">
                    <label for="assigned_staff_id">متخصص / مسئول</label>
                    <select id="assigned_staff_id" name="assigned_staff_id"><option value="">تعیین‌نشده</option>
                        @foreach($staff as $person)
                            <option value="{{ $person->id }}" @selected((string)old('assigned_staff_id', $editing ? $appointment->assigned_staff_id : '') === (string)$person->id)>{{ $person->name }}</option>
                        @endforeach
                    </select>
                    <small class="field-hint">برای خدمات تغذیه، متخصص تغذیه را انتخاب کنید.</small>
                </div>
                <div class="field">
                    <label for="assigned_operator_id">اپراتور دستگاه</label>
                    <select id="assigned_operator_id" name="assigned_operator_id"><option value="">تعیین‌نشده</option>
                        @foreach($operators as $operator)
                            <option value="{{ $operator->id }}" @selected((string)old('assigned_operator_id', $editing ? $appointment->assigned_operator_id : '') === (string)$operator->id)>{{ $operator->name }}</option>
                        @endforeach
                    </select>
                    <small class="field-hint">برای خدمات نیازمند اپراتور، انتخاب اپراتور الزامی است.</small>
                </div>
            </div>
        </section>
        <section class="panel appointment-section">
            <h2>۵. یادداشت</h2>
            <div class="field"><label for="notes">یادداشت نوبت <span class="muted">(اختیاری)</span></label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $editing ? $appointment->notes : '') }}</textarea></div>
        </section>
        <div class="appointment-submit"><p class="field-hint">نوبت جدید با وضعیت در انتظار ثبت می‌شود.</p><button class="button button-primary" type="submit">{{ $editing ? 'ذخیره زمان نوبت' : 'ثبت نوبت' }}</button></div>
    </form>
</div>
@endsection
