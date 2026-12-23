<?php
namespace App\Services\Sms;

use App\Contracts\SmsReportingGateway;
use App\Contracts\ConfiguredSmsGateway;
use App\Contracts\SmsGateway;
use App\Models\SmsProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Adapter for an operator-managed endpoint implementing docs/09-sms-management.md. */
class JsonSmsGateway implements SmsReportingGateway, ConfiguredSmsGateway
{
    public static function fromProvider(SmsProvider $provider): SmsGateway
    {
        return new self((string) $provider->base_url, (string) ($provider->credentials['token'] ?? ''), (string) $provider->sender);
    }
    public function __construct(private string $baseUrl, private string $token, private string $sender)
    {
        $parts = parse_url($baseUrl);
        $hosts = config('sms.json_allowed_hosts', []);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || ! in_array(strtolower($parts['host'] ?? ''), $hosts, true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || isset($parts['query']) || isset($parts['fragment']) || $token === '' || $sender === '') {
            throw new RuntimeException('نشانی یا اعتبارنامه درگاه JSON معتبر نیست.');
        }
    }

    private function request(string $method, string $path, array $data = []): array
    {
        $response = Http::withToken($this->token)->acceptJson()->withoutRedirecting()
            ->connectTimeout(5)->timeout(10)->send($method, rtrim($this->baseUrl, '/').$path, $method === 'POST' ? ['json' => $data] : []);
        // The JSON adapter contract reserves 422 for rejection before acceptance.
        if ($method === 'POST' && $response->status() === 422) {
            throw new SmsRejected('درگاه پیامک ارسال را نپذیرفت.');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('پاسخ درگاه معتبر نیست.');
        }
        return $response->json();
    }

    public function send(string $to, string $text): string
    {
        $reference = $this->request('POST', '/messages', ['to' => $to, 'text' => $text, 'sender' => $this->sender])['reference'] ?? null;
        if (! is_string($reference) || $reference === '' || strlen($reference) > 190) {
            throw new RuntimeException('رسید معتبر دریافت نشد.');
        }
        return $reference;
    }

    public function delivery(string $reference): ?string
    {
        $status = $this->request('GET', '/messages/'.rawurlencode($reference))['status'] ?? null;
        return in_array($status, ['delivered', 'failed'], true) ? $status : null;
    }

    public function credit(): ?string
    {
        $credit = $this->request('GET', '/credit')['credit'] ?? null;
        return is_numeric($credit) && (float) $credit >= 0 ? (string) $credit : null;
    }
}
