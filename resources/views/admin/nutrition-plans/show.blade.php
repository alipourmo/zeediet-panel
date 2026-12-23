@extends('layouts.app')

@section('title', 'جزئیات برنامه غذایی')
@section('content')
    <div class="page-header"><div><p class="eyebrow">برنامه غذایی · {{ $plan->client->file_number }}</p><h1>{{ $plan->title }}</h1><p class="muted">{{ $plan->client->full_name }} · متخصص: {{ $plan->nutritionist->name }}</p></div><div class="header-actions"><a href="{{ route('admin.nutrition-plans.index') }}" class="button button-quiet">بازگشت</a>
@can('nutrition_plans.publish')
@if($plan->status==='draft')<form method="POST" action="{{ route('admin.nutrition-plans.publish',$plan) }}" class="inline-form" onsubmit="return confirm('نسخه جاری منتشر شود؟')">@csrf<button class="button button-primary" type="submit">انتشار نسخه جاری</button></form>
@endif @endcan</div></div>
    @if(session('status'))<div class="alert alert-success" role="status"><span><x-icon name="check" /></span><div>{{ session('status') }}</div></div>
@endif
    <section class="panel plan-meta"><div><span>وضعیت</span><strong>{{ ['draft'=>'پیش‌نویس','published'=>'منتشرشده','archived'=>'بایگانی‌شده'][$plan->status] }}</strong></div><div><span>انتشار فعلی</span><strong>{{ $plan->published_at?->format('Y-m-d H:i') ?? '—' }}</strong></div><div><span>تعداد نسخه‌ها</span><strong>{{ number_format($plan->versions->count()) }}</strong></div></section>
    @can('nutrition_plans.manage')
@if($plan->status!=='archived')<section class="panel form-panel version-create"><div class="panel-heading"><div><h2>ثبت نسخه تازه</h2><p class="muted">نسخه قبلی حفظ می‌شود؛ نسخه جدید پس از ذخیره به پیش‌نویس تبدیل خواهد شد.</p></div></div><form method="POST" action="{{ route('admin.nutrition-plans.versions.store',$plan) }}" class="form-grid">@csrf<div class="field field-full"><label for="title">عنوان برنامه</label><input id="title" name="title" value="{{ old('title',$plan->title) }}" maxlength="200" required></div><div class="field field-full"><label for="content">محتوای نسخه تازه <span class="required">*</span></label><textarea id="content" name="content" rows="12" maxlength="50000" required>{{ old('content') }}</textarea></div><div class="field field-full"><label for="notes">یادداشت متخصص</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></div><div class="form-footer field-full"><p class="small-note">ثبت نسخه جدید، وضعیت برنامه را به پیش‌نویس برمی‌گرداند تا انتشار آن آگاهانه انجام شود.</p><button class="button button-secondary" type="submit">ذخیره نسخه جدید</button></div></form></section>
@endif @endcan
    <section class="plan-version-list"><h2>نسخه‌ها و تاریخچه</h2>
@forelse($plan->versions as $version)<article class="panel plan-version"><header><div><span class="badge badge-soft">نسخه {{ number_format($version->version_number) }}</span><strong>{{ $version->created_at->format('Y-m-d H:i') }}</strong></div><small>ثبت‌کننده: {{ $version->creator->name }}</small></header><div class="plan-version-content">{{ $version->content }}</div>
@if($version->notes)<footer><strong>یادداشت متخصص</strong><p>{{ $version->notes }}</p></footer>
@endif</article>
@empty<div class="empty-state"><h3>محتوای نسخه‌ای ثبت نشده است</h3></div>
@endforelse</section>
@endsection
