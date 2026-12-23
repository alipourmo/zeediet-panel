<form method="POST" action="{{ $item ? route('admin.sms.templates.update',$item) : route('admin.sms.templates.store') }}" class="form-grid sms-form">
@csrf @if($item) @method('PUT') @endif
<div class="field"><label>نام<input name="name" required maxlength="150" value="{{ $item?->name }}"></label></div>
<div class="field"><label>دسته<select name="category">@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected($item?->category === $key)>{{ $label }}</option>@endforeach</select></label></div>
<div class="field field-full"><label>متن قالب<textarea name="body" required maxlength="1000" rows="4">{{ $item?->body }}</textarea></label></div>
<label class="checkbox-row"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($item?->enabled ?? true)> فعال</label>
<div class="form-footer"><button class="button button-primary">ذخیره قالب</button></div>
</form>
