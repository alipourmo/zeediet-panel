@extends('layouts.app')
@section('title','پیام‌های زمان‌بندی‌شده')
@section('content')
@include('admin.sms.header')
<section class="panel">@include('admin.sms.table')<div class="pagination-wrap">{{ $messages->links() }}</div></section>
@endsection
