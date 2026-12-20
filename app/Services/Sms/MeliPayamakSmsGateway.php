<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MeliPayamakSmsGateway implements SmsGateway
{
    private const SEND_ENDPOINT = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';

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
        if ($receipt === '' || preg_match('/^-\d+$/', $receipt)) {
            throw new RuntimeException('درگاه پیامک ارسال را نپذیرفت.');
        }

        return $receipt;
    }
}
