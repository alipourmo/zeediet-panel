<?php
namespace App\Services\Sms;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\SmsMessage;
use App\Models\SmsProvider;
use App\Models\SmsRule;
use App\Models\SmsTemplate;
use App\Models\SystemSetting;
use App\Services\MobileNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SmsManagement
{
    public const CATEGORIES = ['appointment' => 'نوبت', 'manual' => 'دستی', 'bulk' => 'گروهی'];
    public const VARIABLES = ['first_name', 'appointment_date', 'appointment_time', 'clinic_name'];

    public function settings(): array
    {
        $raw = SystemSetting::where('key', 'sms_management')->value('value');
        return array_replace(['enabled' => false, 'default_provider_id' => null, 'daily_limit' => 100,
            'bulk_limit' => 100, 'segment_cost' => null], json_decode($raw ?? '{}', true) ?: []);
    }

    public function saveSettings(array $values, ?int $actor): void
    {
        SystemSetting::updateOrCreate(['key' => 'sms_management'], ['value' => json_encode($values, JSON_THROW_ON_ERROR),
            'value_type' => 'json', 'group' => 'sms', 'is_public' => false, 'updated_by' => $actor]);
    }

    public function validateTemplate(string $body): void
    {
        preg_match_all('/\{\{\s*([^{}]+?)\s*\}\}/u', $body, $matches);
        foreach ($matches[1] as $name) {
            if (! in_array($name, self::VARIABLES, true)) {
                throw ValidationException::withMessages(['body' => 'متغیر قالب پشتیبانی نمی‌شود.']);
            }
        }
        if (str_contains(preg_replace('/\{\{\s*[^{}]+?\s*\}\}/u', '', $body), '{{')) {
            throw ValidationException::withMessages(['body' => 'ساختار متغیر قالب معتبر نیست.']);
        }
    }

    public function render(string $body, Client $client, ?Appointment $appointment = null): string
    {
        $values = ['first_name' => $client->first_name, 'clinic_name' => SystemSetting::where('key', 'clinic_name')->value('value') ?: 'ZeeDiet',
            'appointment_date' => $appointment?->appointment_date?->format('Y-m-d') ?? '',
            'appointment_time' => $appointment ? substr($appointment->start_time, 0, 5) : ''];
        return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/u', fn ($m) => (string) ($values[$m[1]] ?? ''), $body);
    }

    public function consented(Client $client, string $category): bool
    {
        $type = $category === 'bulk' ? 'sms_bulk' : 'sms_transactional';
        return $client->status === 'active' && $client->consents()->where('consent_type', $type)->where('is_granted', true)->exists();
    }

    public function enqueue(Client $client, string $body, string $category, Carbon $at, ?int $actor = null,
        ?Appointment $appointment = null, ?SmsRule $rule = null, ?string $dedupe = null): SmsMessage
    {
        $settings = $this->settings();
        $provider = SmsProvider::whereKey($settings['default_provider_id'])->where('enabled', true)->first();
        if (! $settings['enabled'] || ! $provider) {
            throw ValidationException::withMessages(['provider' => 'ارسال پیامک یا درگاه پیش‌فرض فعال نیست.']);
        }
        if (! $this->consented($client, $category)) {
            throw ValidationException::withMessages(['client_ids' => 'رضایت پیامک برای مراجع ثبت نشده است.']);
        }
        $recipient = MobileNumber::normalize($client->mobile);
        if (! preg_match('/^09[0-9]{9}$/', $recipient)) {
            throw ValidationException::withMessages(['client_ids' => 'شماره موبایل معتبر نیست.']);
        }
        $body = $this->render($body, $client, $appointment);
        if (trim($body) === '' || mb_strlen($body) > 1000) {
            throw ValidationException::withMessages(['body' => 'متن پیامک باید بین ۱ تا ۱۰۰۰ نویسه باشد.']);
        }
        // Conservative Unicode segment estimate, not a provider invoice.
        $units = strlen(mb_convert_encoding($body, 'UTF-16BE', 'UTF-8')) / 2;
        $segments = $units <= 70 ? 1 : (int) ceil($units / 67);
        $attributes = ['provider_id' => $provider->id, 'client_id' => $client->id, 'appointment_id' => $appointment?->id,
            'rule_id' => $rule?->id, 'created_by' => $actor, 'category' => $category, 'recipient' => $recipient,
            'body' => $body, 'status' => $at->isFuture() ? 'scheduled' : 'queued', 'scheduled_at' => $at,
            'segments' => $segments, 'estimated_cost' => $settings['segment_cost'] === null ? null : round($segments * (float) $settings['segment_cost'], 4)];
        return $dedupe ? SmsMessage::firstOrCreate(['dedupe_key' => $dedupe], $attributes) : SmsMessage::create($attributes);
    }

    public function reminderKey(Appointment $appointment, SmsRule $rule): string
    {
        return hash('sha256', implode('|', [$rule->id, $appointment->id, $appointment->appointment_date->format('Y-m-d'), $appointment->start_time]));
    }

    public function scheduleReminders(): int
    {
        if (! $this->settings()['enabled']) { return 0; }
        $count = 0;
        foreach (SmsRule::where('enabled', true)->where('event', 'appointment_reminder')->with('template')->get() as $rule) {
            if (! $rule->template?->enabled || $rule->minutes_before < 1) { continue; }
            $until = now()->addMinutes($rule->minutes_before)->addDay()->toDateString();
            Appointment::whereBetween('appointment_date', [today()->toDateString(), $until])
                ->whereIn('status', ['pending', 'confirmed'])->with('client')->chunkById(200, function ($appointments) use ($rule, &$count) {
                    foreach ($appointments as $appointment) {
                        $start = Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->start_time, config('app.timezone'));
                        if ($start->isPast() || ! $appointment->client || ! $this->consented($appointment->client, 'appointment')) { continue; }
                        $at = $start->copy()->subMinutes($rule->minutes_before);
                        $key = $this->reminderKey($appointment, $rule);
                        if (SmsMessage::where('dedupe_key', $key)->exists()) { continue; }
                        try {
                            $this->enqueue($appointment->client, $rule->template->body, 'appointment', $at, null, $appointment, $rule, $key);
                            $count++;
                        } catch (\Illuminate\Validation\ValidationException) {
                            // Configuration or consent changed during the scan.
                        }
                    }
                });
        }
        return $count;
    }

    public function stillEligible(SmsMessage $message): bool
    {
        $client = $message->client;
        if (! $client || ! $this->consented($client, $message->category)
            || MobileNumber::normalize($client->mobile) !== $message->recipient) { return false; }
        if ($message->rule_id) {
            $rule = SmsRule::with('template')->find($message->rule_id);
            $appointment = $message->appointment;
            if (! $rule?->enabled || ! $rule->template?->enabled || ! $appointment
                || ! in_array($appointment->status, ['pending', 'confirmed'], true)
                || $this->reminderKey($appointment, $rule) !== $message->dedupe_key) { return false; }
            return Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->start_time, config('app.timezone'))->isFuture();
        }
        return true;
    }

    public function processOne(int $id): bool
    {
        $message = DB::transaction(function () use ($id) {
            // Serialize claims across workers using a single settings row.
            SystemSetting::firstOrCreate(['key' => 'sms_management'], ['value' => '{}', 'value_type' => 'json', 'group' => 'sms', 'is_public' => false]);
            SystemSetting::where('key', 'sms_management')->lockForUpdate()->firstOrFail();
            $settings = $this->settings();
            $message = SmsMessage::whereKey($id)->lockForUpdate()->first();
            if (! $message || ! in_array($message->status, ['queued', 'scheduled'], true) || $message->scheduled_at->isFuture() || ! $settings['enabled']) { return null; }
            if (! $message->provider?->enabled || ! $this->stillEligible($message)) {
                $message->update(['status' => 'cancelled', 'error_code' => 'ineligible']);
                return null;
            }
            $used = SmsMessage::whereDate('claimed_at', today())->whereIn('status', ['sending', 'sent', 'delivered', 'failed', 'uncertain'])->count();
            if ($used >= (int) $settings['daily_limit']) { return null; }
            $message->update(['status' => 'sending', 'claimed_at' => now()]);
            return $message;
        });
        if (! $message) { return false; }
        try {
            $reference = app(SmsGatewayFactory::class)->make($message->provider)->send($message->recipient, $message->body);
            $message->update(['status' => 'sent', 'provider_reference' => $reference, 'sent_at' => now()]);
        } catch (SmsRejected) {
            $message->update(['status'=>'failed', 'error_code'=>'provider_rejected']);
        } catch (\Throwable) {
            // A timeout may occur after provider acceptance. Never automatically resend.
            $message->update(['status' => 'uncertain', 'error_code' => 'send_outcome_unknown']);
        }
        return true;
    }

    public function refreshReports(): void
    {
        foreach (SmsMessage::where('status', 'sent')->whereNotNull('provider_reference')
            ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', now()->subMinutes(10)))->limit(100)->get() as $message) {
            try {
                if (! $message->provider?->enabled) { continue; }
                $gateway = app(SmsGatewayFactory::class)->make($message->provider);
                $status = $gateway instanceof \App\Contracts\SmsReportingGateway ? $gateway->delivery($message->provider_reference) : null;
                if ($status) {
                    SmsMessage::whereKey($message->id)->where('status', 'sent')->update([
                        'status' => $status, 'delivered_at' => $status === 'delivered' ? now() : null, 'checked_at' => now()]);
                }
            } catch (\Throwable) {
                // Keep the last known status and retry the report later.
            } finally {
                SmsMessage::whereKey($message->id)->where('status', 'sent')->update(['checked_at' => now()]);
            }
        }
    }
}
