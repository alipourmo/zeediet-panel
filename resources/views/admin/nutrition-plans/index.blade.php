@extends('layouts.app')

@section('title', 'برنامه‌های غذایی')
@section('content')
    <div class="page-header"><div><p class="eyebrow">خدمات تخصصی</p><h1>برنامه‌های غذایی</h1><p class="muted">هر تغییر محتوایی به‌صورت نسخه تازه ذخیره می‌شود؛ انتشار جداگانه انجام می‌گیرد.</p></div>
@can('nutrition_plans.manage')<a class="button button-primary" href="{{ route('admin.nutrition-plans.create') }}"><x-icon name="plus" /> برنامه جدید</a>
@endcan</div>
    <section class="stats-grid appointment-stats"><article class="stat-card"><div class="stat-icon soft"><x-icon name="clock-4" /></div><div><span>پیش‌نویس</span><strong>{{ number_format($counts['draft']) }}</strong><small>قابل ویرایش/انتشار</small></div></article><article class="stat-card"><div class="stat-icon coral"><x-icon name="check" /></div><div><span>منتشرشده</span><strong>{{ number_format($counts['published']) }}</strong><small>نسخه جاری</small></div></article><article class="stat-card"><div class="stat-icon dark"><x-icon name="clipboard-list" /></div><div><span>بایگانی‌شده</span><strong>{{ number_format($counts['archived']) }}</strong><small>فقط برای سوابق</small></div></article></section>
    <section class="panel"><form method="GET" class="toolbar"><label class="search-field"><span><x-icon name="search" /></span><input name="q" value="{{ $search }}" placeholder="عنوان، نام یا شماره پرونده" aria-label="جست‌وجوی برنامه"></label><select class="filter-select" name="status" aria-label="وضعیت برنامه"><option value="">همه وضعیت‌ها</option>
@foreach(['draft'=>'پیش‌نویس','published'=>'منتشرشده','archived'=>'بایگانی‌شده'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
@endforeach</select><button class="button button-secondary" type="submit">اعمال فیلتر</button></form>
        @if($plans->isEmpty())<div class="empty-state"><div class="empty-icon"><x-icon name="utensils" /></div><h3>برنامه‌ای پیدا نشد</h3><p>{{ $search || $status ? 'فیلترها را تغییر دهید.' : 'برای مراجع یک برنامه تازه ایجاد کنید.' }}</p>
@can('nutrition_plans.manage')<a class="button button-primary" href="{{ route('admin.nutrition-plans.create') }}">ایجاد برنامه</a>
@endcan</div>
        @else<div class="table-wrap"><table><thead><tr><th>برنامه</th><th>مراجع</th><th>نسخه جاری</th><th>متخصص</th><th>وضعیت</th><th>آخرین تغییر</th><th>عملیات</th></tr></thead><tbody>
@foreach($plans as $plan)<tr><td data-label="برنامه"><strong>{{ $plan->title }}</strong></td><td data-label="مراجع">{{ $plan->client->full_name }}<small class="table-sub">{{ $plan->client->file_number }}</small></td><td data-label="نسخه">{{ $plan->latestVersion ? 'نسخه '.number_format($plan->latestVersion->version_number) : '—' }}</td><td data-label="متخصص">{{ $plan->nutritionist->name }}</td><td data-label="وضعیت"><span class="badge {{ $plan->status==='published' ? 'badge-success' : ($plan->status==='archived' ? 'badge-neutral' : 'badge-soft') }}">{{ ['draft'=>'پیش‌نویس','published'=>'منتشرشده','archived'=>'بایگانی‌شده'][$plan->status] }}</span></td><td data-label="آخرین تغییر">{{ $plan->updated_at->format('Y-m-d H:i') }}</td><td data-label="عملیات"><a class="button button-secondary button-sm" href="{{ route('admin.nutrition-plans.show',$plan) }}">مشاهده</a></td></tr>
@endforeach</tbody></table></div><div class="pagination-wrap">{{ $plans->links() }}</div>
@endif
    </section>
@endsection
