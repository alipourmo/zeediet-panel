@extends('layouts.app')

@section('title', 'پرونده مراجع')
@section('content')
<div class="client-record" dir="rtl">
    <header class="client-record-header">
        <div class="client-record-identity">
            <a class="record-back" href="{{ route('admin.clients.index') }}" aria-label="بازگشت به مراجعان"><x-icon name="arrow-right" /></a>
            <span class="record-avatar">{{ mb_substr($client->first_name, 0, 1) }}</span>
            <div>
                <h1>{{ $client->full_name }}</h1>
                <div class="record-meta">
                    <span><x-icon name="phone" :size="15" /> <bdi>{{ $client->mobile }}</bdi></span>
                    @if($client->national_code)<span><x-icon name="id-card" :size="15" /> <bdi>{{ $client->national_code }}</bdi></span>@endif
                    <span><x-icon name="user-round" :size="15" /> {{ ['female'=>'زن','male'=>'مرد','other'=>'سایر'][$client->gender] ?? 'جنسیت ثبت نشده' }}</span>
                    <span><x-icon name="hash" :size="15" /> پرونده <bdi>{{ $client->file_number }}</bdi></span>
                </div>
            </div>
        </div>
        @can('appointments.create')
            <a class="button button-primary" href="{{ route('admin.appointments.create', ['client_id' => $client->id]) }}">ثبت نوبت</a>
        @endcan
    </header>
    @php
        $tabIcons = ['specs'=>'users-round','info'=>'layout-dashboard','appointments'=>'calendar-days','history'=>'clipboard-list','assessments'=>'activity','labs'=>'flask-conical','documents'=>'folder','plans'=>'utensils','invoices'=>'receipt-text'];
    @endphp
    <nav class="record-tabs" aria-label="بخش‌های پرونده">
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.clients.show', ['client'=>$client, 'tab'=>$key]) }}" class="{{ $tab === $key ? 'active' : '' }}" @if($tab === $key) aria-current="page" @endif>
                <x-icon :name="$tabIcons[$key]" :size="17" /> {{ $label }}
            </a>
        @endforeach
    </nav>
    @if(session('temporary_password'))
        <div class="alert alert-warning"><span><x-icon name="circle-alert" /></span><div><strong>رمز موقت پنل، فقط در همین نمایش</strong><code class="temp-password" dir="ltr">{{ session('temporary_password') }}</code></div></div>
    @endif
    @if($tab === 'specs')
        <section class="panel record-panel">
            <div class="record-panel-heading"><h2>اطلاعات ورود به پنل</h2></div>
            @if($client->user)
                <div class="record-fields"><div class="record-field"><span>نام کاربری</span><strong dir="ltr">{{ $client->user->mobile }}</strong></div><div class="record-field"><span>وضعیت حساب</span><strong>{{ $client->user->is_active ? 'فعال' : 'غیرفعال' }}</strong></div></div>
            @else
                <p class="record-muted">هنوز حساب پنل برای این پرونده ایجاد نشده است.</p>
                @can('clients.edit')
                    <form method="POST" action="{{ route('admin.clients.portal-account', $client) }}" onsubmit="return confirm('حساب پنل با رمز موقت ساخته شود؟')">
                        @csrf
                        <button class="button button-secondary" type="submit" @disabled($client->status !== 'active')>ایجاد حساب پنل و رمز موقت</button>
                    </form>
                @endcan
            @endif
        </section>
        <section class="panel record-panel">
            <div class="record-panel-heading"><h2>اطلاعات عمومی</h2>
                @can('clients.edit')<a class="button button-secondary button-sm" href="{{ route('admin.clients.edit', $client) }}">ویرایش پرونده</a>@endcan
            </div>
            @php
                $fields = [
                    ['نام', $client->first_name], ['نام خانوادگی', $client->last_name], ['شماره پرونده', $client->file_number],
                    ['شماره همراه', $client->mobile], ['کد ملی', $client->national_code],
                    ['تاریخ تولد', $client->birth_date?->format('Y-m-d')],
                    ['جنسیت', ['female'=>'زن','male'=>'مرد','other'=>'سایر'][$client->gender] ?? null],
                    ...($profileExtended ? [
                        ['شماره ثابت', $client->landline], ['ایمیل', $client->email], ['پاسپورت', $client->passport],
                        ['وضعیت تأهل', ['single'=>'مجرد','married'=>'متأهل','other'=>'سایر'][$client->marital_status] ?? null],
                        ['تحصیلات', $client->education], ['شغل', $client->occupation], ['شهر', $client->city],
                    ] : []),
                    ['معرف', $client->referral_source], ['وضعیت پرونده', ['active'=>'فعال','inactive'=>'غیرفعال','archived'=>'بایگانی‌شده'][$client->status] ?? null],
                ];
            @endphp
            <div class="record-fields">
                @foreach($fields as [$label, $value])
                    <div class="record-field"><span>{{ $label }}</span><strong><bdi>{{ $value ?: 'ثبت نشده' }}</bdi></strong></div>
                @endforeach
            </div>
            @if($profileExtended)<div class="record-fields record-address">
                <div class="record-field"><span>نشانی</span><strong>{{ $client->address ?: 'ثبت نشده' }}</strong></div>
            </div>@endif
        </section>
    @elseif($tab === 'info')
        <section class="panel record-panel">
            <div class="record-panel-heading"><h2>اطلاعات پرونده</h2></div>
            <div class="record-fields">
                <div class="record-field"><span>تاریخ ثبت</span><strong><bdi>{{ $client->registration_date?->format('Y-m-d') }}</bdi></strong></div>
                <div class="record-field"><span>ثبت‌کننده</span><strong>{{ $client->creator?->name ?? 'ثبت نشده' }}</strong></div>
                @if(isset($tabs['appointments']))<div class="record-field"><span>تعداد نوبت‌ها</span><strong>{{ $client->appointments_count }}</strong></div>@endif
            </div>
        </section>
    @elseif($tab === 'history')
        <section class="panel record-panel">
            <div class="record-panel-heading"><h2>شرح حال و یادداشت‌ها</h2></div>
            @forelse($notes as $note)
                <article class="note-card"><div class="note-meta"><span class="badge badge-neutral">{{ ['general'=>'عمومی','medical'=>'پزشکی','private'=>'خصوصی'][$note->note_type] ?? $note->note_type }}</span><span>{{ $note->author?->name }}</span><time>{{ $note->created_at->format('Y-m-d H:i') }}</time></div><p>{{ $note->content }}</p></article>
            @empty
                <p class="record-muted">یادداشتی ثبت نشده است.</p>
            @endforelse
            {{ $notes->links() }}
            @can('clients.notes.manage')
                <form method="POST" action="{{ route('admin.clients.notes.store', $client) }}" class="note-form">
                    @csrf
                    <div class="form-grid">
                        <div class="field"><label for="note_type">نوع یادداشت</label><select id="note_type" name="note_type"><option value="general">عمومی</option>@if($sensitiveNotes)<option value="medical">پزشکی</option><option value="private">خصوصی</option>@endif</select></div>
                        <div class="field field-full"><label for="content">متن یادداشت</label><textarea id="content" name="content" rows="4" required maxlength="10000">{{ old('content') }}</textarea></div>
                        <button class="button button-primary" type="submit">ثبت یادداشت</button>
                    </div>
                </form>
            @endcan
        </section>
    @elseif(in_array($tab, ['labs', 'documents'], true))
        <section class="panel record-panel">
            <div class="record-panel-heading"><h2>{{ $tabs[$tab] }}</h2></div>
            @if(!$profileExtended)
                <p class="record-muted">برای فعال‌سازی مدارک، اجرای مهاجرت پایگاه داده لازم است.</p>
            @else
            @forelse($records as $document)
                <div class="record-list-row">
                    <span><x-icon name="file-text" :size="17" /> {{ $document->original_name }}</span>
                    <a class="button button-secondary button-sm" href="{{ route('admin.clients.documents.download', [$client, $document]) }}">دانلود</a>
                </div>
            @empty
                <p class="record-muted">فایلی در این بخش ثبت نشده است.</p>
            @endforelse
            <div class="pagination-wrap">{{ $records->links() }}</div>
            @can('clients.edit')
                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.clients.documents.store', $client) }}" class="note-form">
                    @csrf
                    <input type="hidden" name="category" value="{{ $tab === 'labs' ? 'lab' : 'document' }}">
                    <div class="form-grid">
                        <div class="field field-full"><label for="document-file">انتخاب فایل PDF، JPG یا PNG تا ۱۰ مگابایت</label>
                            <input id="document-file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <button class="button button-primary" type="submit">بارگذاری فایل</button>
                    </div>
                </form>
            @endcan
            @endif
        </section>
    @else
        <section class="panel record-panel">
            <div class="record-panel-heading"><h2>{{ $tabs[$tab] }} پرونده</h2></div>
            @forelse($records as $record)
                <div class="record-list-row">
                    @if($tab === 'appointments')
                        <span><bdi>{{ $record->appointment_date?->format('Y-m-d') }} · {{ $record->formattedStartTime() }}</bdi></span>
                        <a class="button button-secondary button-sm" href="{{ route('admin.appointments.show', $record) }}">مشاهده</a>
                    @elseif($tab === 'assessments')
                        <span><bdi>{{ $record->assessment_date?->format('Y-m-d') }}</bdi> · {{ $record->status }}</span>
                        <a class="button button-secondary button-sm" href="{{ route('admin.assessments.show', $record) }}">مشاهده</a>
                    @elseif($tab === 'plans')
                        <span>{{ $record->title }}</span><a class="button button-secondary button-sm" href="{{ route('admin.nutrition-plans.show', $record) }}">مشاهده</a>
                    @elseif($tab === 'invoices')
                        <span><bdi>{{ $record->invoice_number }}</bdi> · {{ \App\Services\MoneyFormatter::format($record->getRawOriginal('total_amount')) }} تومان</span>
                        <a class="button button-secondary button-sm" href="{{ route('admin.invoices.show', $record) }}">مشاهده</a>
                    @endif
                </div>
            @empty
                <p class="record-muted">رکوردی در این بخش ثبت نشده است.</p>
            @endforelse
            <div class="pagination-wrap">{{ $records->links() }}</div>
        </section>
    @endif
</div>
@endsection
