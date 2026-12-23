<form method="POST" action="{{ $item ? route('admin.sms.providers.update',$item) : route('admin.sms.providers.store') }}" class="form-grid sms-form" x-data="{ driver: @js($item?->driver ?? array_key_first(config('sms.drivers'))) }">
@csrf @if($item) @method('PUT') @endif
<div class="field"><label>نام درگاه<input name="name" required maxlength="150" value="{{ $item?->name }}"></label></div>
<div class="field"><label>شناسه<input name="identifier" required dir="ltr" value="{{ $item?->identifier }}"></label></div>
<div class="field"><label>نوع اتصال<select name="driver" x-model="driver">@foreach(config('sms.drivers') as $key=>$driver)<option value="{{ $key }}" @selected($item?->driver === $key)>{{ $driver['label'] }}</option>@endforeach</select></label></div>
<div class="field"><label>شماره فرستنده<input name="sender" dir="ltr" required value="{{ $item?->sender }}"></label></div>
<div class="field field-full"><label>نشانی پایه برای JSON<input name="base_url" type="url" dir="ltr" value="{{ $item?->base_url }}" placeholder="https://sms.example.com/api"></label></div>
@foreach(config('sms.drivers') as $key=>$driver)
    @foreach($driver['fields'] ?? [] as $field=>$meta)
        <div class="field" x-show="driver === @js($key)" x-cloak><label>{{ $meta['label'] }}<input name="credentials[{{ $field }}]" type="{{ $meta['secret'] ? 'password' : 'text' }}" :disabled="driver !== @js($key)" autocomplete="{{ $meta['secret'] ? 'new-password' : 'off' }}"></label></div>
    @endforeach
@endforeach
<label class="checkbox-row"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($item?->enabled)> فعال</label>
<p class="small-note field-full">برای حفظ اعتبارنامه فعلی، فیلدهای محرمانه را خالی بگذارید.</p>
<div class="form-footer"><button class="button button-primary">ذخیره درگاه</button></div>
</form>
