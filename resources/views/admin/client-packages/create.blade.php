@extends('layouts.app')

@section('title', 'ثبت بسته برای مراجع')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/packages.css') }}?v={{ filemtime(public_path('css/packages.css')) }}">
@endpush
@section('content')
    <div class="page-header"><div><p class="eyebrow">اعتبار خدمات</p><h1>ثبت بسته برای مراجع</h1><p class="muted">این عملیات اعتبار جلسه را ثبت و پیش‌نویس فاکتور با قیمت پایه بسته ایجاد می‌کند؛ هیچ پرداختی ثبت نمی‌شود.</p></div><a href="{{ route('admin.client-packages.index') }}" class="button button-quiet">بازگشت</a></div>
    <section class="panel form-panel"><form method="POST" action="{{ route('admin.client-packages.store') }}" class="form-grid">@csrf
        <div class="field field-full"><label for="package-client-search">مراجع <span class="required">*</span></label><div class="client-picker" x-data="clientPicker(@js(route('admin.clients.search')), @js($initialClient ? ['id'=>$initialClient->id,'label'=>$initialClient->full_name,'mobile'=>auth()->user()->hasPermissionTo('clients.view') ? $initialClient->mobile : null,'file_number'=>$initialClient->file_number] : null))"><input id="package-client-search" type="search" x-model="query" @input="search" autocomplete="off" placeholder="نام یا شماره پرونده مراجع را وارد کنید" required><input type="hidden" name="client_id" :value="clientId"><small class="field-hint">فقط پرونده‌های فعال قابل انتخاب‌اند.</small><div class="picker-feedback" x-show="loading" x-cloak role="status">در حال جست‌وجو…</div><div class="picker-feedback picker-error" x-show="error" x-cloak x-text="error"></div><div class="picker-results" x-show="results.length" x-cloak><template x-for="client in results" :key="client.id"><button type="button" class="picker-result" @click="choose(client)"><span><strong x-text="client.label"></strong><small><span x-text="client.file_number"></span><template x-if="client.mobile"><span> · <span x-text="client.mobile"></span></span></template></small></span><span aria-hidden="true">انتخاب <x-icon name="arrow-left" /></span></button></template></div></div></div>
        <div class="field field-full" x-data="{ packageId: @js((string) old('package_id', $selectedPackageId)) }">
            <label for="package_id">بسته <span class="required">*</span></label>
            <select id="package_id" name="package_id" x-model="packageId" required><option value="">انتخاب بسته</option>
                @foreach($packages as $package)
                    <option value="{{ $package->id }}" @selected((string)old('package_id', $selectedPackageId)===(string)$package->id)>{{ $package->name }} · {{ number_format($package->total_sessions) }} جلسه · {{ \App\Services\MoneyFormatter::format($package->getRawOriginal('price')) }} تومان</option>
                @endforeach
            </select>
            @foreach($packages as $package)
                <div class="package-assignment-preview" x-show="packageId === '{{ $package->id }}'" x-cloak>
                    <strong>{{ $package->name }}</strong>
                    <div class="chip-row">
                        @foreach($package->services as $service)<span class="badge badge-neutral">{{ $service->name }}</span>@endforeach
                    </div>
                </div>
            @endforeach
            @if($packages->isEmpty())
                <p class="empty-inline">بسته فعالی وجود ندارد. ابتدا یک <a class="text-link" href="{{ route('admin.packages.create') }}">بسته تعریف کنید</a>.</p>
            @endif
        </div>
        <div class="field"><label for="purchase_date">تاریخ ثبت خرید <span class="required">*</span></label><input id="purchase_date" name="purchase_date" type="date" dir="ltr" value="{{ old('purchase_date',today()->format('Y-m-d')) }}" required></div>
        <div class="form-footer field-full"><p class="small-note">مقدار جلسات و قیمت پایه در لحظه ثبت Snapshot می‌شوند. پیش‌نویس فاکتور باید جداگانه صادر و پرداخت آن بعداً ثبت شود؛ انقضای خودکار اعمال نمی‌شود.</p><button class="button button-primary" type="submit">ثبت اعتبار بسته</button></div>
    </form></section>
@endsection
