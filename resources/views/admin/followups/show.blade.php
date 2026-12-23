@extends('layouts.app')

@section('title', 'جزئیات پیگیری')
@section('content')
    <div class="page-header"><div><p class="eyebrow">کارتابل پیگیری · {{ $task->client->file_number }}</p><h1>{{ $task->title }}</h1><p class="muted">{{ $task->client->full_name }} · {{ $task->task_type }}</p></div><div class="header-actions"><a href="{{ route('admin.followups.index') }}" class="button button-quiet">بازگشت به کارتابل</a>
@can('followups.manage')
@if(in_array($task->status,['open','waiting'],true))<form method="POST" action="{{ route('admin.followups.complete',$task) }}" class="inline-form">@csrf<button class="button button-primary" type="submit"><x-icon name="check" /> تکمیل پیگیری</button></form>
@endif @endcan</div></div>
    <section class="details-grid followup-details">
        <article class="panel detail-card"><h2>جزئیات وظیفه</h2><dl><div><dt>وضعیت</dt><dd><span class="badge {{ $task->status==='completed' ? 'badge-success' : ($task->status==='cancelled' ? 'badge-neutral' : ($task->due_at->isPast() ? 'badge-danger' : 'badge-soft')) }}">{{ ['open'=>'باز','waiting'=>'زمان‌بندی‌شده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده'][$task->status] }}</span></dd></div><div><dt>موعد</dt><dd dir="ltr">{{ $task->due_at->format('Y-m-d H:i') }}</dd></div><div><dt>اولویت</dt><dd>{{ ['low'=>'کم','normal'=>'عادی','high'=>'زیاد'][$task->priority] }}</dd></div><div><dt>مسئول</dt><dd>{{ $task->assignee?->name ?? 'تعیین‌نشده' }}</dd></div><div><dt>ثبت‌کننده</dt><dd>{{ $task->creator->name }}</dd></div><div><dt>تکمیل</dt><dd>{{ $task->completed_at?->format('Y-m-d H:i') ?? '—' }}</dd></div></dl>
@if($task->description)<div class="followup-description"><strong>توضیحات</strong><p>{{ $task->description }}</p></div>
@endif @can('clients.view')<a class="text-link" href="{{ route('admin.clients.show',$task->client) }}">مشاهده پرونده مراجع <x-icon name="arrow-left" /></a>
@endcan</article>
        <article class="panel detail-card"><h2>ثبت اقدام تماس</h2>
@can('followups.manage')
@if(in_array($task->status,['open','waiting'],true))<form method="POST" action="{{ route('admin.followups.contact',$task) }}" class="form-stack">@csrf<div class="field"><label for="channel">روش تماس</label><select name="channel" id="channel" required><option value="call">تماس تلفنی</option><option value="sms">پیامک (ثبت دستی)</option><option value="in_person">حضوری</option><option value="other">سایر</option></select></div><div class="field"><label for="outcome">نتیجه</label><input id="outcome" name="outcome" maxlength="50" placeholder="مثلاً پاسخ داد / بی‌پاسخ" required></div><div class="field"><label for="summary">خلاصه اقدام</label><textarea id="summary" name="summary" rows="3" maxlength="3000"></textarea></div><div class="field"><label for="follow_up_at">موعد بعدی <span class="muted">(اختیاری)</span></label><input id="follow_up_at" name="follow_up_at" type="datetime-local" dir="ltr"></div><button class="button button-primary" type="submit">ثبت در تاریخچه</button><small class="field-hint">این فرم فقط گزارش اقدام را ثبت می‌کند و پیامکی ارسال نمی‌کند.</small></form>
@else<p class="muted">وظیفه بسته شده و اقدام جدید نمی‌پذیرد.</p>
@endif @else<p class="muted">مجوز ثبت اقدام را ندارید.</p>
@endcan</article>
        @can('followups.manage')
@if(in_array($task->status,['open','waiting'],true))<article class="panel detail-card"><h2>تغییر موعد</h2><form method="POST" action="{{ route('admin.followups.defer',$task) }}" class="form-stack">@csrf<div class="field"><label for="defer-due">موعد تازه</label><input id="defer-due" name="due_at" type="datetime-local" dir="ltr" value="{{ $task->due_at->addDay()->format('Y-m-d\TH:i') }}" required></div><div class="field"><label for="defer-summary">دلیل یا یادداشت</label><textarea id="defer-summary" name="summary" rows="2" maxlength="1000"></textarea></div><button class="button button-secondary" type="submit">ذخیره موعد تازه</button></form></article>
@endif @endcan
        <article class="panel detail-card followup-history"><h2>تاریخچه اقدامات</h2>
@if($task->histories->isEmpty())<p class="muted">هنوز اقدامی ثبت نشده است.</p>
@else<div class="timeline">
@foreach($task->histories as $entry)<article class="timeline-item"><div class="timeline-top"><strong>{{ ['created'=>'ایجاد وظیفه','contact'=>'ثبت اقدام تماس','deferred'=>'تغییر موعد','completed'=>'تکمیل وظیفه'][$entry->action] ?? $entry->action }}</strong><time dir="ltr">{{ $entry->created_at->format('Y-m-d H:i') }}</time></div><small>{{ $entry->user->name }}
@if($entry->channel) · {{ ['call'=>'تماس تلفنی','sms'=>'پیامک','in_person'=>'حضوری','other'=>'سایر'][$entry->channel] ?? $entry->channel }}
@endif @if($entry->outcome) · {{ $entry->outcome }}
@endif</small>
@if($entry->summary)<p>{{ $entry->summary }}</p>
@endif @if($entry->follow_up_at)<small>موعد مرتبط: <span dir="ltr">{{ $entry->follow_up_at->format('Y-m-d H:i') }}</span></small>
@endif</article>
@endforeach</div>
@endif</article>
    </section>
@endsection
