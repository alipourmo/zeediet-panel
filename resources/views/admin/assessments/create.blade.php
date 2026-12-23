@extends('layouts.app')

@section('title', 'ثبت آنالیز بدن')
@section('content')
    <div class="page-header"><div><p class="eyebrow">آنالیز بدن</p><h1>ثبت گزارش آنالیز</h1><p class="muted">شاخص‌های گزارش دستگاه به‌صورت اختیاری‌اند؛ فقط مقادیر واقعی را وارد کنید. مقادیر نمونه‌ی تصویر در سامانه استفاده نمی‌شوند.</p></div></div>

    @if(session('pdf_import_summary'))
        <section class="panel form-panel" role="status">
            <h2>پیش‌نمایش استخراج PDF آماده است</h2>
            <p class="muted">روش خواندن: {{ session('pdf_import_summary.method') === 'ocr' ? 'OCR' : 'استخراج متن' }} · {{ session('pdf_import_summary.mapped_count') }} مقدار شناسایی‌شده. فایل ذخیره نشده است.</p>
            <p class="small-note">همه مقادیر را در فرم زیر بازبینی و اصلاح کنید. مقادیر نمودارهای بخش‌بندی‌شده ممکن است خودکار خوانده نشوند؛ آن‌ها را با گزارش مقایسه کنید. تا وقتی اپراتور فرم را ثبت نکند، چیزی در دیتابیس ذخیره نمی‌شود.</p>
        </section>
    @endif

    <section class="panel form-panel">
        <h2>خواندن PDF گزارش دستگاه</h2>
        <p class="muted">حداکثر ۱۰ مگابایت و ۵ صفحه. PDF فقط در محل موقت PHP پردازش می‌شود؛ فایل و متن کامل آن ذخیره نمی‌شود. PDF تصویری برای OCR به ابزارهای Poppler و Tesseract روی سرور نیاز دارد؛ اگر در دسترس نباشند، فرم دستی پایین همچنان قابل استفاده است.</p>
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.assessments.pdf-preview') }}">@csrf
            <div class="form-grid">
                <div class="field field-full"><label>مراجع <span class="required">*</span></label><div class="client-picker" x-data="clientPicker(@js(route('admin.clients.search')), @js($initialClient ? ['id'=>$initialClient->id,'label'=>$initialClient->full_name,'mobile'=>auth()->user()->hasPermissionTo('clients.view') ? $initialClient->mobile : null,'file_number'=>$initialClient->file_number] : null))">
                    <input type="search" x-model="query" @input="search" autocomplete="off" placeholder="نام، موبایل یا شماره پرونده؛ حداقل دو نویسه">
                    <input type="hidden" name="client_id" :value="clientId">
                    <div class="picker-feedback" x-show="loading" x-cloak role="status">در حال جست‌وجو…</div><div class="picker-feedback picker-error" x-show="error" x-cloak x-text="error"></div>
                    <div class="picker-results" x-show="results.length" x-cloak><template x-for="client in results" :key="client.id"><button type="button" class="picker-result" @click="choose(client)"><span><strong x-text="client.label"></strong><small><span x-text="client.file_number"></span><template x-if="client.mobile"><span> · <span x-text="client.mobile"></span></span></template></small></span><span>انتخاب <x-icon name="arrow-left" /></span></button></template></div>
                    <div class="picker-feedback" x-show="query.trim().length >= 2 && !loading && !error && results.length === 0 && !clientId" x-cloak>مراجع فعالی پیدا نشد.</div>
                </div></div>
                <div class="field"><label for="pdf_device_id">دستگاه</label><select id="pdf_device_id" name="device_id"><option value="">ثبت‌نشده</option>
@foreach($devices as $device)<option value="{{ $device->id }}" @selected((string)old('device_id')===(string)$device->id)>{{ $device->name }}{{ $device->model ? ' — '.$device->model : '' }}</option>
@endforeach</select></div>
                <div class="field"><label for="report_pdf">فایل PDF گزارش <span class="required">*</span></label><input id="report_pdf" name="report_pdf" type="file" accept="application/pdf,.pdf" required></div>
            </div>
            <button class="button button-secondary" type="submit">استخراج و پیش‌نمایش مقادیر</button>
        </form>
    </section>

    <section class="panel form-panel"><form method="POST" action="{{ route('admin.assessments.store') }}">@csrf
        <div class="form-grid">
            <div class="field field-full"><label>مراجع <span class="required">*</span></label><div class="client-picker" x-data="clientPicker(@js(route('admin.clients.search')), @js($initialClient ? ['id'=>$initialClient->id,'label'=>$initialClient->full_name,'mobile'=>auth()->user()->hasPermissionTo('clients.view') ? $initialClient->mobile : null,'file_number'=>$initialClient->file_number] : null))">
                <input type="search" x-model="query" @input="search" autocomplete="off" placeholder="نام، موبایل یا شماره پرونده؛ حداقل دو نویسه">
                <input type="hidden" name="client_id" :value="clientId">
                <div class="picker-feedback" x-show="loading" x-cloak role="status">در حال جست‌وجو…</div><div class="picker-feedback picker-error" x-show="error" x-cloak x-text="error"></div>
                <div class="picker-results" x-show="results.length" x-cloak><template x-for="client in results" :key="client.id"><button type="button" class="picker-result" @click="choose(client)"><span><strong x-text="client.label"></strong><small><span x-text="client.file_number"></span><template x-if="client.mobile"><span> · <span x-text="client.mobile"></span></span></template></small></span><span>انتخاب <x-icon name="arrow-left" /></span></button></template></div>
                <div class="picker-feedback" x-show="query.trim().length >= 2 && !loading && !error && results.length === 0 && !clientId" x-cloak>مراجع فعالی پیدا نشد.</div>
            </div></div>
            <div class="field"><label for="assessment_date">زمان اندازه‌گیری <span class="required">*</span></label><input id="assessment_date" name="assessment_date" type="datetime-local" dir="ltr" value="{{ old('assessment_date', now()->format('Y-m-d\TH:i')) }}" required></div>
            <div class="field"><label for="device_id">دستگاه <span class="muted">(اختیاری)</span></label><select id="device_id" name="device_id"><option value="">ثبت‌نشده</option>
@foreach($devices as $device)<option value="{{ $device->id }}" @selected((string)old('device_id')===(string)$device->id)>{{ $device->name }}{{ $device->model ? ' — '.$device->model : '' }}</option>
@endforeach</select>
@if($devices->isEmpty())<small class="field-hint">دستگاه بادی آنالیز ثبت نشده؛ می‌توانید گزارش دستی ثبت کنید.</small>
@endif</div>
            <div class="field"><label for="height_cm">قد زمان اندازه‌گیری، سانتی‌متر</label><input id="height_cm" name="height_cm" type="number" min="1" max="999" step="0.01" value="{{ old('height_cm') }}"></div>
            <div class="field"><label for="body_score">امتیاز کلی دستگاه</label><input id="body_score" name="body_score" type="number" min="0" max="999" step="0.01" value="{{ old('body_score') }}"></div>
            <div class="field"><label for="target_weight_kg">وزن هدف پیشنهادی، کیلوگرم</label><input id="target_weight_kg" name="target_weight_kg" type="number" min="0" max="999" step="0.01" value="{{ old('target_weight_kg') }}"></div>
            <div class="field"><label for="weight_control_kg">کنترل وزن، کیلوگرم</label><input id="weight_control_kg" name="weight_control_kg" type="number" min="-999" max="999" step="0.01" value="{{ old('weight_control_kg') }}"></div>
            <div class="field"><label for="fat_control_kg">کنترل چربی، کیلوگرم</label><input id="fat_control_kg" name="fat_control_kg" type="number" min="-999" max="999" step="0.01" value="{{ old('fat_control_kg') }}"></div>
            <div class="field"><label for="muscle_control_kg">کنترل عضله، کیلوگرم</label><input id="muscle_control_kg" name="muscle_control_kg" type="number" min="-999" max="999" step="0.01" value="{{ old('muscle_control_kg') }}"></div>
        </div>

        <div class="metric-sections"><h2>شاخص‌های اندازه‌گیری</h2><p class="muted">برای دستگاه‌ها ممکن است شاخص‌ها یا واحدهای متفاوت باشد. مقدار خالی ذخیره نمی‌شود.</p>
            @foreach(config('body_metrics.groups') as $groupCode=>$groupLabel)
                @php($groupMetrics=collect(config('body_metrics.metrics'))->filter(fn ($metric) => $metric['group']===$groupCode))
                <details class="metric-group" @if(session('pdf_import_summary')||$groupCode==='composition'||$groupCode==='composition_share'||$groupCode==='obesity')open @endif><summary>{{ $groupLabel }} <span>{{ $groupMetrics->count() }} شاخص ممکن</span></summary><div class="metric-grid">
                    @foreach($groupMetrics as $code=>$metric)
                        <div class="metric-card"><label for="metric-{{ $code }}">{{ $metric['label'] }} @if($metric['unit'])<small>({{ $metric['unit'] }})</small>
@endif</label>
                            @if(($metric['type']??'numeric')==='text')<input id="metric-{{ $code }}" name="text_measurements[{{ $code }}]" maxlength="200" value="{{ old('text_measurements.'.$code) }}" placeholder="متن گزارش دستگاه">
@else<input id="metric-{{ $code }}" name="measurements[{{ $code }}]" type="number" min="0" step="0.0001" value="{{ old('measurements.'.$code) }}" placeholder="در صورت وجود">
@endif
                            <details class="metric-reference" @if(session('pdf_import_summary'))open @endif><summary>بازه مرجع و ارزیابی (اختیاری)</summary><div class="reference-fields"><input aria-label="حداقل مرجع" type="number" min="0" step="0.0001" name="reference_min[{{ $code }}]" value="{{ old('reference_min.'.$code) }}" placeholder="حداقل"><input aria-label="حداکثر مرجع" type="number" min="0" step="0.0001" name="reference_max[{{ $code }}]" value="{{ old('reference_max.'.$code) }}" placeholder="حداکثر"><input aria-label="ارزیابی دستگاه" type="text" maxlength="50" name="evaluation[{{ $code }}]" value="{{ old('evaluation.'.$code) }}" placeholder="مثلاً استاندارد"></div></details>
                        </div>
                    @endforeach
                </div></details>
            @endforeach
        </div>
        <div class="field field-full assessment-notes"><label for="notes">یادداشت متخصص/اپراتور</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></div>
        @if(session('pdf_import_summary'))
            <input type="hidden" name="pdf_import_review" value="1">
            <div class="field field-full"><label class="checkbox-row"><input type="checkbox" name="pdf_review_confirmed" value="1" required><span>مقادیر استخراج‌شده و مواردی که خودکار خوانده نشده‌اند را با PDF مقایسه و بازبینی کردم.</span></label></div>
        @endif
        <div class="form-footer"><p class="small-note">پس از ثبت، گزارش در وضعیت «در انتظار بررسی» است و تا تأیید متخصص نباید در پنل مراجع نمایش داده شود.</p><button class="button button-primary" type="submit">ثبت و ارسال برای بررسی</button></div>
    </form></section>
@endsection
