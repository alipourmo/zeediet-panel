<?php

namespace App\Services\Sms;

use App\Contracts\SmsReportingGateway;
use App\Contracts\ConfiguredSmsGateway;
use App\Contracts\SmsGateway;
use App\Models\SmsProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MeliPayamakSmsGateway implements SmsReportingGateway, ConfiguredSmsGateway
{
    private const SEND_ENDPOINT = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';

    public static function fromProvider(SmsProvider $provider): SmsGateway
    {
        $credentials = $provider->credentials ?? [];
        return new self((string) ($credentials['username'] ?? ''), (string) ($credentials['password'] ?? ''), (string) $provider->sender);
    }

    public function __construct(
        private readonly string $username,
        private readonly string $password,
        private readonly string $from,
        private readonly int $timeout = 10,
    ) {
        if ($this->username === '' || $this->password === '' || $this->from === '') {
            throw new RuntimeException('تنظیمات درگاه پیامک ملی پیامک کامل نیست.');
        }
    }

    public function send(string $to, string $text): string
    {
        $recipient = preg_replace('/[\s()\-]/u', '', trim($to)) ?? trim($to);
        $message = trim($text);
        if (! preg_match('/^\+?[0-9]{8,15}$/', $recipient)) {
            throw new RuntimeException('شماره گیرنده پیامک معتبر نیست.');
        }
        if ($message === '' || mb_strlen($message) > 5000) {
            throw new RuntimeException('متن پیامک خالی است یا از حد مجاز سامانه بیشتر است.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withoutRedirecting()
                ->connectTimeout(min(5, $this->timeout))
                ->timeout($this->timeout)
                ->post(self::SEND_ENDPOINT, [
                    'username' => $this->username,
                    'password' => $this->password,
                    'to' => $recipient,
                    'from' => $this->from,
                    'text' => $message,
                    'isflash' => false,
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('ارتباط با درگاه پیامک برقرار نشد.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('درگاه پیامک پاسخ موفق برنگرداند.');
        }

        $result = $response->json('Value');
        if (! is_string($result) && ! is_int($result)) {
            throw new RuntimeException('پاسخ درگاه پیامک قابل تشخیص نیست.');
        }

        $receipt = trim((string) $result);
        if (preg_match('/^-\d+$/', $receipt)) {
            throw new SmsRejected('درگاه پیامک ارسال را نپذیرفت.');
        }
        if ($receipt === '') {
            throw new RuntimeException('رسید معتبر دریافت نشد.');
        }

        return $receipt;
    }

    private function report(string $operation, array $parameters = []): mixed
    {
        $response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout($this->timeout)
            ->post('https://rest.payamak-panel.com/api/SendSMS/'.$operation, [
                'UserName' => $this->username, 'PassWord' => $this->password, ...$parameters,
            ]);
        if (! $response->successful()) {
            throw new RuntimeException('دریافت گزارش درگاه ناموفق بود.');
        }
        return $response->json('Value');
    }

    public function delivery(string $reference): ?string
    {
        if (! ctype_digit($reference)) {
            return null;
        }
        $value = $this->report('GetDeliveries2', ['recID' => $reference]);
        // Map only codes verified for the clinic's provider account.
        $status = is_scalar($value) ? (config('sms.meli_delivery_map')[(string) $value] ?? null) : null;
        return in_array($status, ['delivered', 'failed'], true) ? $status : null;
    }

    public function credit(): ?string
    {
        $value = $this->report('GetCredit');
        return is_numeric($value) && (float) $value >= 0 ? (string) $value : null;
    }
}
