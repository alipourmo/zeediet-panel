@extends('layouts.app')

@section('title', 'جزئیات بسته مراجع')
@section('content')
    @php($reserved=$clientPackage->deviceSessions->where('status','scheduled')->count())
    <div class="page-header"><div><p class="eyebrow">بسته مراجع · {{ $clientPackage->client->file_number }}</p><h1>{{ $clientPackage->package->name }}</h1><p class="muted">{{ $clientPackage->client->full_name }} · ثبت در {{ $clientPackage->purchase_date->format('Y-m-d') }}</p></div><div class="header-actions"><a href="{{ route('admin.client-packages.index') }}" class="button button-quiet">بازگشت</a>
@if($clientPackage->status==='active' && $remaining-$reserved>0)
@can('sessions.manage')<a href="{{ route('admin.client-packages.sessions.create',$clientPackage) }}" class="button button-primary"><x-icon name="plus" /> زمان‌بندی جلسه</a>
@endcan @endif</div></div>
    @if(session('status'))<div class="alert alert-success" role="status"><span><x-icon name="check" /></span><div>{{ session('status') }}</div></div>
@endif
    <section class="stats-grid package-balance-stats"><article class="stat-card"><div class="stat-icon coral"><x-icon name="package" /></div><div><span>اعتبار باقیمانده</span><strong>{{ number_format($remaining) }}</strong><small>از {{ number_format($clientPackage->purchased_sessions) }} جلسه اولیه</small></div></article><article class="stat-card"><div class="stat-icon soft"><x-icon name="clock-3" /></div><div><span>رزروهای در انتظار</span><strong>{{ number_format($reserved) }}</strong><small>در تکمیل بررسی می‌شوند</small></div></article><article class="stat-card"><div class="stat-icon dark"><x-icon name="receipt-text" /></div><div><span>پرداخت ثبت‌شده</span><strong>{{ \App\Services\MoneyFormatter::format($clientPackage->getRawOriginal('paid_amount')) }}</strong><small>تومان · پرداخت‌های تکمیل‌شده فاکتور</small></div></article></section>
    @if($clientPackage->invoice)
@can('finance.view')<div class="notice-card"><span class="notice-icon"><x-icon name="receipt-text" /></span><p>پیش‌نویس فاکتور بسته ایجاد شده است: <a class="text-link" href="{{ route('admin.invoices.show',$clientPackage->invoice) }}">{{ $clientPackage->invoice->invoice_number }} · مشاهده فاکتور <x-icon name="arrow-left" /></a></p></div>
@endcan @endif
    <section class="panel detail-card package-services-card"><h2>خدمات مجاز در بسته</h2><div class="chip-row">
@foreach($clientPackage->package->services as $service)<span class="badge badge-soft">{{ $service->name }}</span>
@endforeach</div><p class="small-note">فقط خدمات فهرست‌شده در بسته قابل مصرف از این اعتبار هستند و دستگاه باید برای همان خدمت نگاشت شده باشد.</p></section>
    <section class="panel detail-card package-ledger"><h2>دفتر تراکنش اعتبار جلسه</h2>
@if($clientPackage->transactions->isEmpty())<p class="muted">تراکنشی ثبت نشده است.</p>
@else<div class="table-wrap"><table><thead><tr><th>زمان</th><th>نوع</th><th>تغییر جلسه</th><th>مرجع</th><th>ثبت‌کننده</th></tr></thead><tbody>
@foreach($clientPackage->transactions as $transaction)<tr><td data-label="زمان"><span dir="ltr">{{ $transaction->created_at->format('Y-m-d H:i') }}</span></td><td data-label="نوع">{{ ['purchase'=>'ثبت خرید','consumption'=>'مصرف جلسه','refund'=>'بازپرداخت','adjustment'=>'اصلاح دستی'][$transaction->transaction_type] ?? $transaction->transaction_type }}</td><td data-label="جلسه" dir="ltr">{{ $transaction->sessions > 0 ? '+' : '' }}{{ number_format($transaction->sessions) }}</td><td data-label="مرجع">
@if($transaction->reference_type==='device_session')جلسه #{{ $transaction->reference_id }}
@elseif($transaction->reference_type==='client_package_cancel')لغو بسته #{{ $transaction->reference_id }}
@else—
@endif @if($transaction->notes)<small class="table-sub">{{ $transaction->notes }}</small>
@endif</td><td data-label="ثبت‌کننده">{{ $transaction->creator->name }}</td></tr>
@endforeach</tbody></table></div>
@endif</section>
    <section class="panel detail-card package-sessions"><h2>جلسات این بسته</h2>
@if($clientPackage->deviceSessions->isEmpty())<p class="muted">هنوز جلسه‌ای زمان‌بندی نشده است.</p>
@else<div class="table-wrap"><table><thead><tr><th>تاریخ</th><th>خدمت</th><th>دستگاه</th><th>شماره</th><th>وضعیت</th></tr></thead><tbody>
@foreach($clientPackage->deviceSessions->sortByDesc('session_date') as $session)<tr><td data-label="تاریخ">{{ $session->session_date->format('Y-m-d') }}</td><td data-label="خدمت">{{ $session->service->name }}</td><td data-label="دستگاه">{{ $session->device->name }}</td><td data-label="شماره">{{ $session->session_number ? number_format($session->session_number) : '—' }}</td><td data-label="وضعیت">{{ ['scheduled'=>'زمان‌بندی‌شده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده','missed'=>'عدم حضور'][$session->status] }}</td></tr>
@endforeach</tbody></table></div>
@endif</section>
    @can('packages.manage')
@if($clientPackage->status==='active')<section class="panel form-panel package-cancel-panel"><h2>لغو موردی بسته</h2><p class="muted">لغو بسته فاکتور مرتبط را خودکار لغو یا بازپرداخت نمی‌کند. پیش‌نویس/فاکتور را جداگانه در مالی تعیین تکلیف کنید؛ برای اعتبار باقیمانده نیز تصمیم همین‌جا ثبت می‌شود.</p><form method="POST" action="{{ route('admin.client-packages.cancel',$clientPackage) }}" class="form-grid">@csrf<div class="field"><label for="remaining_action">نحوه ثبت اعتبار باقیمانده</label><select id="remaining_action" name="remaining_action" required><option value="preserve">حفظ مانده در دفتر؛ بسته قفل شود</option><option value="write_off">اصلاح مانده به صفر (بدون بازپرداخت مالی)</option></select></div><div class="field"><label for="cancel-reason">دلیل ثبت <span class="required">*</span></label><input id="cancel-reason" name="reason" maxlength="1000" required></div><div class="form-footer field-full"><p class="small-note">در صورت نیاز به بازپرداخت پول، ثبت آن فقط در ماژول مالی انجام می‌شود.</p><button class="button button-danger-quiet" type="submit" onclick="return confirm('لغو بسته و ثبت تصمیم اعتباری انجام شود؟')">ثبت لغو موردی</button></div></form></section>
@endif @endcan
@endsection
