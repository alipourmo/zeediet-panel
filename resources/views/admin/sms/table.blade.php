<div class="table-wrap"><table><thead><tr><th>زمان</th><th>گیرنده</th><th>دسته</th><th>رویداد</th><th>وضعیت</th><th>درگاه</th><th>عملیات</th></tr></thead><tbody>
@forelse($messages as $message)
<tr><td data-label="زمان" dir="ltr">{{ $message->scheduled_at->format('Y-m-d H:i') }}</td>
<td data-label="گیرنده">{{ $message->maskedRecipient() }}</td><td data-label="دسته">{{ $categories[$message->category] ?? $message->category }}</td>
<td data-label="رویداد">{{ $message->appointment_id ? 'نوبت #'.$message->appointment_id : '—' }}</td>
<td data-label="وضعیت"><span class="badge badge-neutral">{{ ['queued'=>'در صف','scheduled'=>'زمان‌بندی','sending'=>'در حال ارسال','sent'=>'ارسال‌شده','delivered'=>'تحویل‌شده','failed'=>'ناموفق','uncertain'=>'نامشخص','cancelled'=>'لغوشده'][$message->status] ?? $message->status }}</span></td>
<td data-label="درگاه">{{ $message->provider?->name ?? '—' }}</td><td data-label="عملیات">
@if(in_array($message->status,['queued','scheduled']) && auth()->user()->can('sms.send'))
<form method="POST" action="{{ route('admin.sms.cancel',$message) }}">@csrf<button class="button button-secondary">لغو</button></form>
@endif
@can('sms.manage')
<details><summary>جزئیات</summary><p>{{ $message->body }}</p><small>{{ $message->provider_reference ?? $message->error_code ?? '—' }}</small>
@if(in_array($message->status,['sent','uncertain']))
<form method="POST" action="{{ route('admin.sms.reconcile',$message) }}">@csrf<select name="status"><option value="delivered">تحویل‌شده</option><option value="failed">ناموفق</option></select><button class="button button-secondary">ثبت نتیجه بررسی</button></form>
@endif</details>
@endcan
</td></tr>
@empty<tr><td colspan="7">پیامی یافت نشد.</td></tr>@endforelse
</tbody></table></div>
