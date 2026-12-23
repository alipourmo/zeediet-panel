@extends('layouts.app')
@section('title','تاریخچه پیامک')
@section('content')
@include('admin.sms.header')
<section class="panel"><form method="GET" class="toolbar"><select name="status"><option value="">همه وضعیت‌ها</option>
@foreach(['queued','scheduled','sending','sent','delivered','failed','uncertain','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>@endforeach
</select><select name="category" aria-label="دسته"><option value="">همه دسته‌ها</option>
@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>@endforeach
</select><label>از <input type="date" name="from" value="{{ request('from') }}"></label><label>تا <input type="date" name="to" value="{{ request('to') }}"></label><button class="button button-secondary">فیلتر</button></form>
@include('admin.sms.table')<div class="pagination-wrap">{{ $messages->links() }}</div></section>
@endsection
