@extends('layouts.app')

@section('title', 'جلسات دستگاه')
@section('content')
    <div class="page-header"><div><p class="eyebrow">اجرای خدمات</p><h1>جلسات دستگاه</h1><p class="muted">ثبت و پیگیری جلسه‌های خدماتی؛ مصرف اعتبار بسته هنگام تکمیل انجام می‌شود.</p></div>
@can('sessions.manage')<a class="button button-primary" href="{{ route('admin.sessions.create') }}"><x-icon name="plus" /> جلسه مستقل</a>
@endcan</div>
    @if(session('status'))<div class="alert alert-success" role="status"><span><x-icon name="check" /></span><div>{{ session('status') }}</div></div>
@endif
    <section class="panel"><form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="نام مراجع، شماره پرونده یا خدمت" aria-label="جست‌وجوی جلسه"></label><select class="filter-select" name="status" aria-label="وضعیت جلسه"><option value="">همه وضعیت‌ها</option>
@foreach(['scheduled'=>'زمان‌بندی‌شده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده','missed'=>'عدم حضور'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
@endforeach</select><input class="filter-input" type="date" name="date" value="{{ $date==='all' ? '' : $date }}" aria-label="تاریخ"><button class="button button-secondary" type="submit">اعمال</button><a class="button button-quiet" href="{{ route('admin.sessions.index',['date'=>'all']) }}">همه تاریخ‌ها</a></form>
        @if($sessions->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="clock-3" /></div><h3>جلسه‌ای برای نمایش نیست</h3><p>تاریخ یا فیلتر را تغییر دهید یا جلسه تازه ثبت کنید.</p>
@can('sessions.manage')<a class="button button-primary" href="{{ route('admin.sessions.create') }}">زمان‌بندی جلسه</a>
@endcan</div>
@else<div class="table-wrap"><table><thead><tr><th>تاریخ</th><th>مراجع</th><th>خدمت / دستگاه</th><th>بسته</th><th>شماره جلسه</th><th>وضعیت</th><th>اقدام</th></tr></thead><tbody>
@foreach($sessions as $session)<tr><td data-label="تاریخ">{{ $session->session_date->format('Y-m-d') }}</td><td data-label="مراجع"><a class="table-link" href="{{ route('admin.sessions.show',$session) }}">{{ $session->client->full_name }}</a><small class="table-sub">{{ $session->client->file_number }}</small></td><td data-label="خدمت / دستگاه">{{ $session->service->name }}<small class="table-sub">{{ $session->device->name }}</small></td><td data-label="بسته">
@if($session->clientPackage)
@can('packages.manage')<a class="text-link" href="{{ route('admin.client-packages.show',$session->clientPackage) }}">{{ $session->clientPackage->package->name }}</a>
@else{{ $session->clientPackage->package->name }}
@endcan @else مستقل @endif</td><td data-label="شماره">{{ $session->session_number ? number_format($session->session_number) : '—' }}</td><td data-label="وضعیت"><span class="badge {{ $session->status==='completed' ? 'badge-success' : (in_array($session->status,['cancelled','missed'],true) ? 'badge-neutral' : 'badge-soft') }}">{{ ['scheduled'=>'زمان‌بندی‌شده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده','missed'=>'عدم حضور'][$session->status] }}</span>
@if($session->status_note && auth()->user()->hasPermissionTo('clients.view_sensitive'))<small class="table-sub">{{ $session->status_note }}</small>
@endif</td><td data-label="اقدام">
@can('sessions.manage')
@if($session->status==='scheduled')<div class="action-group"><form method="POST" action="{{ route('admin.sessions.complete',$session) }}" onsubmit="return confirm('جلسه تکمیل شود؟ در صورت اتصال به بسته، یک اعتبار مصرف خواهد شد.')">@csrf<button class="button button-primary button-sm" type="submit">تکمیل</button></form><details class="session-close-details"><summary>لغو / عدم حضور</summary><form method="POST" action="{{ route('admin.sessions.close',$session) }}">@csrf<select name="status" required><option value="cancelled">لغو</option><option value="missed">عدم حضور</option></select><input name="status_note" maxlength="1000" placeholder="توضیح اختیاری"><button class="button button-secondary button-sm" type="submit">ثبت وضعیت</button></form></details></div>
@elseif(in_array($session->status,['cancelled','missed'],true) && $session->client_package_id && ! $session->packageCreditDecision)
@can('packages.manage')<details class="session-credit-details"><summary>تصمیم اعتبار</summary><form method="POST" action="{{ route('admin.sessions.credit-decision',$session) }}">@csrf<label>تصمیم<select name="decision" required><option value="no_change">بدون تغییر مانده</option><option value="consume">مصرف یک جلسه</option><option value="adjustment">اصلاح دستی</option></select></label><label>تغییر تعداد جلسه<input name="adjustment_sessions" type="number" step="1" min="-1000" max="1000" placeholder="برای اصلاح، مثبت یا منفی"></label><label>دلیل<input name="reason" maxlength="1000" required></label><button class="button button-secondary button-sm" type="submit">ثبت تصمیم</button></form></details>
@else<span class="muted">—</span>
@endcan @else<span class="muted">—</span>
@endif @else<span class="muted">—</span>
@endcan</td></tr>
@endforeach</tbody></table></div><div class="pagination-wrap">{{ $sessions->links() }}</div>
@endif
    </section>
@endsection
