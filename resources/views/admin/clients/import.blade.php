@extends('layouts.app')

@section('title', 'ورود مراجعان از CSV')
@section('content')
    <div class="page-header">
        <div><p class="eyebrow">پرونده‌ها</p><h1>ورود مراجعان از CSV</h1></div>
        @can('clients.view')
            <a class="button button-quiet" href="{{ route('admin.clients.index') }}">بازگشت</a>
        @endcan
    </div>
    @if($report = session('import_report'))
        <section class="panel form-panel" style="margin-bottom:20px">
            <h2>گزارش ورود CSV</h2>
            <p>{{ $report['imported'] }} پرونده وارد شد. {{ count($report['errors']) }} خطا ثبت شد.</p>
            @if(count($report['errors']))
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>شماره خط</th><th>شرح خطا</th></tr></thead>
                        <tbody>
                            @foreach($report['errors'] as $error)
                                <tr><td>{{ $error['line'] }}</td><td>{{ $error['message'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
    <section class="panel form-panel">
        <p>قالب را دانلود کنید و فایل را با کدگذاری UTF-8 ذخیره کنید. ستون‌های first_name، last_name و mobile الزامی هستند.</p>
        <p>تاریخ تولد با قالب YYYY-MM-DD، جنسیت با male، female یا other و وضعیت با active، inactive یا archived وارد شود. حداکثر ۵۰۰۰ ردیف و ۲ مگابایت مجاز است.</p>
        <a class="button button-secondary" href="{{ route('admin.clients.import.template') }}">دانلود قالب CSV</a>
        <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.clients.import.store') }}">
            @csrf
            <div class="field field-full">
                <label for="csv">فایل CSV</label>
                <input id="csv" type="file" name="csv" accept=".csv,text/csv" required>
            </div>
            <div class="form-footer field-full">
                <p class="small-note">ردیف‌های معتبر وارد می‌شوند. خطاهای هر ردیف پس از پایان نمایش داده می‌شوند.</p>
                <button class="button button-primary" type="submit">ورود پرونده‌ها</button>
            </div>
        </form>
    </section>
@endsection
