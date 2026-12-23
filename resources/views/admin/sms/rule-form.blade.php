<form method="POST" action="{{ $item ? route('admin.sms.rules.update',$item) : route('admin.sms.rules.store') }}" class="form-grid sms-form">
@csrf @if($item) @method('PUT') @endif
<div class="field"><label>نام قانون<input name="name" required value="{{ $item?->name }}"></label></div>
<div class="field"><label>قالب یادآوری<select name="template_id" required><option value="">انتخاب کنید</option>
@foreach($templates->where('category','appointment') as $template)<option value="{{ $template->id }}" @selected($item?->template_id === $template->id)>{{ $template->name }}</option>@endforeach
</select></label></div>
<div class="field"><label>دقیقه پیش از نوبت<input type="number" name="minutes_before" min="1" max="43200" required value="{{ $item?->minutes_before ?? 1440 }}"></label></div>
<label class="checkbox-row"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($item?->enabled)> فعال</label>
<div class="form-footer"><button class="button button-primary">ذخیره قانون</button></div>
</form>
