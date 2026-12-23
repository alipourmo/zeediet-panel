@extends('layouts.app')

@section('title', 'زمان‌بندی جلسه دستگاه')
@section('content')
    <div class="page-header"><div><p class="eyebrow">جلسات دستگاه</p><h1>زمان‌بندی جلسه</h1><p class="muted">جلسه هنگام ثبت فقط رزرو می‌شود؛ اعتبار بسته فقط با تکمیل جلسه و در تراکنش مصرف خواهد شد.</p></div><a href="{{ route('admin.sessions.index') }}" class="button button-quiet">بازگشت</a></div>
    @if($clientPackage)<div class="notice-card"><span class="notice-icon"><x-icon name="info" /></span><p>مراجع: <strong>{{ $clientPackage->client->full_name }}</strong> · بسته: <strong>{{ $clientPackage->package->name }}</strong> · اعتبار فعلی: <strong>{{ number_format($remaining ?? $clientPackage->remainingSessions()) }}</strong> جلسه. زمان‌بندی، جلسه را رزرو می‌کند؛ تا تکمیل جلسه از اعتبار کم نمی‌شود.</p></div>
@endif
    <section class="panel form-panel"><form method="POST" action="{{ $clientPackage ? route('admin.client-packages.sessions.store',$clientPackage) : route('admin.sessions.store') }}" class="form-grid">@csrf
        @if($clientPackage)<input type="hidden" name="client_id" value="{{ $clientPackage->client_id }}"><div class="field field-full"><label>مراجع</label><div class="static-value">{{ $clientPackage->client->full_name }} <span>{{ $clientPackage->client->file_number }}</span></div></div>
@else
        <div class="field field-full"><label for="session-client-search">مراجع <span class="required">*</span></label><div class="client-picker" x-data="clientPicker(@js(route('admin.clients.search')), @js($initialClient ? ['id'=>$initialClient->id,'label'=>$initialClient->full_name,'mobile'=>auth()->user()->hasPermissionTo('clients.view') ? $initialClient->mobile : null,'file_number'=>$initialClient->file_number] : null))"><input id="session-client-search" type="search" x-model="query" @input="search" autocomplete="off" placeholder="نام یا شماره پرونده مراجع را جست‌وجو کنید" required><input type="hidden" name="client_id" :value="clientId"><small class="field-hint">فقط پرونده‌های فعال قابل انتخاب‌اند.</small><div class="picker-feedback" x-show="loading" x-cloak role="status">در حال جست‌وجو…</div><div class="picker-feedback picker-error" x-show="error" x-cloak x-text="error"></div><div class="picker-results" x-show="results.length" x-cloak><template x-for="client in results" :key="client.id"><button type="button" class="picker-result" @click="choose(client)"><span><strong x-text="client.label"></strong><small><span x-text="client.file_number"></span><template x-if="client.mobile"><span> · <span x-text="client.mobile"></span></span></template></small></span><span aria-hidden="true">انتخاب <x-icon name="arrow-left" /></span></button></template></div></div></div>
@endif
        <div class="field"><label for="device_id">دستگاه <span class="required">*</span></label><select id="device_id" name="device_id" required><option value="">انتخاب دستگاه فعال</option>
@foreach($devices as $device)<option value="{{ $device->id }}" @selected((string)old('device_id')===(string)$device->id)>{{ $device->name }} · {{ config('devices.types.'.$device->device_type,$device->device_type) }}</option>
@endforeach</select></div>
        <div class="field"><label for="service_id">خدمت <span class="required">*</span></label><select id="service_id" name="service_id" required><option value="">انتخاب خدمت فعال</option>
@foreach($services as $service)<option value="{{ $service->id }}" @selected((string)old('service_id')===(string)$service->id)>{{ $service->name }}</option>
@endforeach</select><small class="field-hint">نگاشت خدمت و دستگاه باید در بخش مدیریت دستگاه‌ها تعریف شده باشد؛ سامانه این نگاشت را حدس نمی‌زند.</small></div>
        <div class="field"><label for="operator_id">اپراتور اجرا</label><select id="operator_id" name="operator_id"><option value="">تعیین‌نشده</option>
@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected((string)old('operator_id')===(string)$operator->id)>{{ $operator->name }}</option>
@endforeach</select><small class="field-hint">برای خدمت نیازمند اپراتور، انتخاب اپراتور فعال الزامی است؛ اگر جلسه به نوبت وصل باشد، اپراتور ثبت‌شده در نوبت باید یکسان باشد.</small></div>
        <div class="field"><label for="session_date">تاریخ جلسه <span class="required">*</span></label><input id="session_date" name="session_date" type="date" dir="ltr" value="{{ old('session_date',today()->format('Y-m-d')) }}" required></div>
        <div class="field field-full"><label for="notes">یادداشت <span class="muted">(اختیاری)</span></label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></div>
        <div class="form-footer field-full"><p class="small-note">ثبت سیاست لغو و عدم حضور هنوز مسدود است تا قاعده کلینیک مشخص شود؛ فعلاً فقط ثبت و تکمیل جلسه فعال است.</p><button class="button button-primary" type="submit">ثبت جلسه زمان‌بندی‌شده</button></div>
    </form></section>
@endsection
