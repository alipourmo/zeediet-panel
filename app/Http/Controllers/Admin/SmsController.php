<?php
namespace App\Http\Controllers\Admin;

use App\Contracts\SmsReportingGateway;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\SmsMessage;
use App\Models\SmsProvider;
use App\Models\SmsRule;
use App\Models\SmsTemplate;
use App\Services\AuditLogger;
use App\Services\Sms\SmsGatewayFactory;
use App\Services\Sms\SmsManagement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SmsController extends Controller
{
    public function __construct(private SmsManagement $sms, private AuditLogger $audit) {}

    private function page(string $page, array $data = [])
    {
        return view('admin.sms.'.$page, $data + ['page' => $page, 'categories' => SmsManagement::CATEGORIES]);
    }

    public function dashboard(Request $request)
    {
        $data = $request->validate(['range' => ['nullable', Rule::in(['today','7','30','month','custom'])],
            'from' => ['nullable','date_format:Y-m-d','required_if:range,custom'],
            'to' => ['nullable','date_format:Y-m-d','required_if:range,custom','after_or_equal:from']]);
        $range = $data['range'] ?? '7';
        [$from, $to] = match ($range) {
            'today' => [today(), today()->endOfDay()],
            '30' => [today()->subDays(29), now()->endOfDay()],
            'month' => [today()->startOfMonth(), now()->endOfDay()],
            'custom' => [Carbon::parse($data['from'])->startOfDay(), Carbon::parse($data['to'])->endOfDay()],
            default => [today()->subDays(6), now()->endOfDay()],
        };
        abort_if($from->diffInDays($to) > 366, 422, 'بازه حداکثر یک سال است.');
        $query = SmsMessage::whereBetween('created_at', [$from, $to]);
        $counts = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total','status');
        $daily = (clone $query)->selectRaw('DATE(created_at) as day, count(*) as total')->groupBy('day')->orderBy('day')->get();
        $categoryCounts = (clone $query)->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total','category');
        $sent = (clone $query)->whereNotNull('sent_at')->count();
        $costQuery = (clone $query)->whereNotNull('sent_at')->whereNotNull('estimated_cost');
        $cost = (clone $costQuery)->exists() ? $costQuery->sum('estimated_cost') : null;
        $scheduled = (clone $query)->where('status','scheduled')->count();
        $waiting = (clone $query)->whereIn('status',['queued','sending'])->count();
        $recent = (clone $query)->with('provider')->latest()->limit(15)->get();
        $provider = SmsProvider::find($this->sms->settings()['default_provider_id']);
        return $this->page('dashboard', compact('range','from','to','counts','daily','categoryCounts','sent','cost','scheduled','waiting','recent','provider'));
    }

    public function providers()
    {
        return $this->page('providers', ['providers' => SmsProvider::orderBy('name')->get()]);
    }

    public function saveProvider(Request $request, ?SmsProvider $provider = null)
    {
        $data = $request->validate(['name' => ['required','string','max:150'],
            'identifier' => ['required','alpha_dash','max:80', Rule::unique('sms_providers')->ignore($provider?->id)],
            'driver' => ['required',Rule::in(array_keys(config('sms.drivers')))], 'sender' => ['required','string','max:80'],
            'base_url' => ['nullable','url:https','max:255'],
            'credentials' => ['nullable','array'], 'credentials.*' => ['nullable','string','max:1000'], 'enabled' => ['required','boolean']]);
        $provider ??= new SmsProvider;
        $credentials = $provider->credentials ?? [];
        if ($provider->exists && $provider->driver !== $data['driver']) { $credentials = []; }
        $fields = array_keys(config('sms.drivers')[$data['driver']]['fields'] ?? []);
        foreach (\Illuminate\Support\Arr::only($data['credentials'] ?? [], $fields) as $key => $value) {
            if ($value !== null && $value !== '') { $credentials[$key] = $value; }
        }
        unset($data['credentials']);
        if ($data['enabled']) {
            $candidate = new SmsProvider($data + ['credentials' => $credentials]);
            try { app(SmsGatewayFactory::class)->make($candidate); }
            catch (\Throwable) { throw ValidationException::withMessages(['base_url'=>'اعتبارنامه یا نشانی درگاه معتبر نیست.']); }
        }
        $provider->fill($data + ['credentials' => $credentials]);
        $provider->save();
        $this->audit->record('sms.provider.saved', $provider, [], ['driver'=>$provider->driver,'enabled'=>$provider->enabled]);
        return back()->with('status','درگاه ذخیره شد.');
    }

    public function credit(SmsProvider $provider)
    {
        abort_unless($provider->enabled, 422);
        try {
            $gateway = app(SmsGatewayFactory::class)->make($provider);
            $credit = $gateway instanceof SmsReportingGateway ? $gateway->credit() : null;
            if ($credit === null) { return back()->withErrors(['credit'=>'اعتبار از درگاه دریافت نشد.']); }
            $provider->update(['credit'=>$credit,'credit_checked_at'=>now()]);
        } catch (\Throwable) { return back()->withErrors(['credit'=>'ارتباط با درگاه ناموفق بود.']); }
        return back()->with('status','اعتبار به‌روزرسانی شد.');
    }

    public function templates()
    {
        return $this->page('templates', ['templates'=>SmsTemplate::orderBy('name')->get()]);
    }

    public function saveTemplate(Request $request, ?SmsTemplate $template = null)
    {
        $data = $request->validate(['name'=>['required','string','max:150'], 'category'=>['required',Rule::in(array_keys(SmsManagement::CATEGORIES))],
            'body'=>['required','string','max:1000'], 'enabled'=>['required','boolean']]);
        $this->sms->validateTemplate($data['body']);
        $template ??= new SmsTemplate;
        $template->fill($data)->save();
        $this->audit->record('sms.template.saved', $template);
        return back()->with('status','قالب ذخیره شد.');
    }

    public function rules()
    {
        return $this->page('rules', ['rules'=>SmsRule::with('template')->get(),'templates'=>SmsTemplate::where('enabled',true)->get()]);
    }

    public function saveRule(Request $request, ?SmsRule $rule = null)
    {
        $data = $request->validate(['name'=>['required','string','max:150'], 'template_id'=>['required','integer',Rule::exists('sms_templates','id')->where('enabled',true)->where('category','appointment')],
            'minutes_before'=>['required','integer','min:1','max:43200'], 'enabled'=>['required','boolean']]);
        $rule ??= new SmsRule;
        $rule->fill($data + ['event'=>'appointment_reminder'])->save();
        $this->audit->record('sms.rule.saved', $rule);
        return back()->with('status','قانون ذخیره شد.');
    }

    public function messages(Request $request, bool $scheduled = false)
    {
        $filters = $request->validate(['status'=>['nullable',Rule::in(['queued','scheduled','sending','sent','delivered','failed','uncertain','cancelled'])],
            'category'=>['nullable',Rule::in(array_keys(SmsManagement::CATEGORIES))], 'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d','after_or_equal:from']]);
        $query = SmsMessage::with('provider')->latest();
        if ($scheduled) { $query->whereIn('status',['scheduled','queued']); }
        foreach (['status','category'] as $field) {
            if (! empty($filters[$field])) { $query->where($field, $filters[$field]); }
        }
        if (! empty($filters['from'])) { $query->whereDate('scheduled_at','>=',$filters['from']); }
        if (! empty($filters['to'])) { $query->whereDate('scheduled_at','<=',$filters['to']); }
        return $this->page($scheduled ? 'scheduled' : 'history', ['messages'=>$query->paginate(30)->withQueryString()]);
    }

    public function cancel(SmsMessage $message)
    {
        $changed = SmsMessage::whereKey($message->id)->whereIn('status',['queued','scheduled'])->update(['status'=>'cancelled','error_code'=>'operator_cancelled']);
        abort_unless($changed, 409);
        $this->audit->record('sms.cancelled', $message);
        return back()->with('status','پیام لغو شد.');
    }

    public function reconcile(Request $request, SmsMessage $message)
    {
        $data = $request->validate(['status'=>['required',Rule::in(['delivered','failed'])]]);
        $changed = SmsMessage::whereKey($message->id)->whereIn('status',['sent','uncertain'])->update([
            'status'=>$data['status'],'delivered_at'=>$data['status'] === 'delivered' ? now() : null, 'checked_at'=>now()]);
        abort_unless($changed, 409);
        $this->audit->record('sms.reconciled', $message, [], $data);
        return back()->with('status','وضعیت بررسی‌شده ثبت شد.');
    }

    public function compose()
    {
        return $this->page('compose', ['templates'=>SmsTemplate::where('enabled',true)->get()]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['client_ids'=>['required','string','max:10000'], 'category'=>['required',Rule::in(['manual','bulk'])],
            'body'=>['required','string','max:1000'], 'scheduled_at'=>['nullable','date','after:now'], 'confirm'=>['accepted']]);
        $ids = array_values(array_unique(array_filter(array_map('trim', explode(',', $data['client_ids'])), fn ($id) => $id !== '')));
        $limit = (int) $this->sms->settings()['bulk_limit'];
        if (! $ids || count($ids) > ($data['category'] === 'manual' ? 1 : $limit) || array_filter($ids, fn ($id) => ! ctype_digit($id))) {
            throw ValidationException::withMessages(['client_ids'=>'شناسه‌ها یا تعداد مراجعان معتبر نیست.']);
        }
        $this->sms->validateTemplate($data['body']);
        $clients = Client::whereIn('id',$ids)->get();
        if ($clients->count() !== count($ids)) { throw ValidationException::withMessages(['client_ids'=>'برخی مراجعان پیدا نشدند.']); }
        $at = ! empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : now();
        DB::transaction(function () use ($clients, $data, $at, $request) {
            foreach ($clients as $client) { $this->sms->enqueue($client, $data['body'], $data['category'], $at, $request->user()->id); }
        });
        $this->audit->record('sms.queued', null, [], ['count'=>count($ids),'category'=>$data['category']]);
        return back()->with('status','پیام‌ها در صف ثبت شدند.');
    }

    public function settings()
    {
        return $this->page('settings', ['settings'=>$this->sms->settings(), 'providers'=>SmsProvider::where('enabled',true)->get()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['enabled'=>['required','boolean'], 'default_provider_id'=>['nullable','integer',Rule::exists('sms_providers','id')->where('enabled',true)],
            'daily_limit'=>['required','integer','min:1','max:100000'], 'bulk_limit'=>['required','integer','min:1','max:5000'],
            'segment_cost'=>['nullable','numeric','min:0','max:999999999']]);
        if ($data['enabled'] && empty($data['default_provider_id'])) {
            throw ValidationException::withMessages(['default_provider_id'=>'درگاه پیش‌فرض را انتخاب کنید.']);
        }
        $this->sms->saveSettings($data, $request->user()->id);
        $this->audit->record('sms.settings.saved', null, [], $data);
        return back()->with('status','تنظیمات ذخیره شد.');
    }

    public function consent(Request $request)
    {
        $data = $request->validate(['client_id'=>['required','integer','exists:clients,id'],
            'type'=>['required',Rule::in(['sms_transactional','sms_bulk'])], 'granted'=>['required','boolean'], 'confirm_consent'=>['accepted']]);
        $client = Client::findOrFail($data['client_id']);
        $client->consents()->updateOrCreate(['consent_type'=>$data['type']], [
            'is_granted'=>(bool) $data['granted'], 'granted_at'=>$data['granted'] ? now() : null]);
        $this->audit->record('sms.consent.updated', $client, [], ['type'=>$data['type'],'granted'=>$data['granted']]);
        return back()->with('status','رضایت پیامک ثبت شد.');
    }
}
