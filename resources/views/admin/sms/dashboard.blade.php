@extends('layouts.app')
@section('title','داشبورد پیامک')
@section('content')
@include('admin.sms.header')
<section class="panel form-panel" style="margin-bottom:18px">
<form method="GET" class="form-grid">
    <div class="field"><label for="range">بازه گزارش</label><select id="range" name="range">
    @foreach(['today'=>'امروز','7'=>'۷ روز اخیر','30'=>'۳۰ روز اخیر','month'=>'ماه جاری','custom'=>'بازه دلخواه'] as $key=>$label)
        <option value="{{ $key }}" @selected($range === (string)$key)>{{ $label }}</option>
    @endforeach
    </select></div>
    <div class="field"><label for="from">از تاریخ میلادی</label><input id="from" type="date" name="from" value="{{ request('from') }}"></div>
    <div class="field"><label for="to">تا تاریخ میلادی</label><input id="to" type="date" name="to" value="{{ request('to') }}"></div>
    <div class="form-footer"><button class="button button-primary">نمایش گزارش</button></div>
</form>
</section>
<section class="stats-grid">
@foreach(['ارسال‌شده'=>$sent,'تحویل موفق'=>$counts->get('delivered',0),'ناموفق'=>$counts->get('failed',0),'در صف'=>$waiting,'زمان‌بندی‌شده'=>$scheduled,'هزینه تخمینی'=>$cost === null ? 'نامشخص' : number_format((float)$cost, 2).' تومان','اعتبار درگاه'=>$provider?->credit ?? 'نامشخص'] as $label=>$value)
    <article class="stat-card"><div><span>{{ $label }}</span><strong>{{ $value }}</strong></div></article>
@endforeach
</section>
<div class="sms-charts">
<section class="panel form-panel"><h2>حجم روزانه</h2>
@forelse($daily as $day)<div class="sms-bar-row"><span dir="ltr">{{ $day->day }}</span><div class="sms-bar" style="--width:{{ max(1,100 * $day->total / max(1,$daily->max('total'))) }}%"></div><strong>{{ $day->total }}</strong></div>
@empty<p class="muted">داده‌ای در این بازه وجود ندارد.</p>@endforelse
</section>
<section class="panel form-panel"><h2>وضعیت تحویل</h2>
@foreach(['delivered'=>'تحویل موفق','failed'=>'ناموفق','sent'=>'در انتظار گزارش','uncertain'=>'نامشخص'] as $key=>$label)
<div class="sms-bar-row"><span>{{ $label }}</span><div class="sms-bar" style="--width:{{ 100 * $counts->get($key,0) / max(1,$counts->sum()) }}%"></div><strong>{{ $counts->get($key,0) }}</strong></div>
@endforeach
</section>
<section class="panel form-panel"><h2>مصرف بر اساس دسته</h2>
@foreach($categories as $key=>$label)<div class="sms-bar-row"><span>{{ $label }}</span><div class="sms-bar" style="--width:{{ 100 * $categoryCounts->get($key,0) / max(1,$categoryCounts->sum()) }}%"></div><strong>{{ $categoryCounts->get($key,0) }}</strong></div>@endforeach
</section>
</div>
<section class="panel"><div class="panel-heading"><h2>فعالیت اخیر</h2><a class="button button-secondary" href="{{ route('admin.sms.history') }}">تاریخچه</a></div>
@include('admin.sms.table',['messages'=>$recent])
</section>
@endsection
