# اتصال درگاه پیامک ملی پیامک

For the SMS management module, see [09-sms-management.md](09-sms-management.md). The environment-based integration below describes the legacy gateway binding.

## وضعیت

- درگاه با قرارداد `App\Contracts\SmsGateway` و پیاده‌سازی `MeliPayamakSmsGateway` به container لاراول متصل شده است.
- پیاده‌سازی REST برای ارسال یک پیام در هر فراخوانی است؛ هیچ ارسال خودکار، زمان‌بندی‌شده یا پیام OTP فعال نشده است.
- درگاه به‌صورت پیش‌فرض خاموش است (`SMS_DRIVER=disabled`) و تا تعیین گردش‌کار/مجوز ارسال، هیچ پیامی ارسال نمی‌شود.
- برای رعایت TLS، از Laravel HTTP Client با اعتبارسنجی گواهی پیش‌فرض استفاده شده است. Wrapper نمونه‌ی PHP در مخزن ارائه‌دهنده TLS verification را خاموش می‌کند؛ بنابراین در این مرحله به‌جای آن از پیاده‌سازی مستقیمِ endpoint REST استفاده می‌شود.

## تنظیم در محیط اجرا

مقادیر را فقط در `.env` خارج از Git تنظیم کنید؛ آن‌ها را در کد، Audit Log یا چت نگذارید:

```dotenv
SMS_DRIVER=melipayamak
MELIPAYAMAK_USERNAME=
MELIPAYAMAK_PASSWORD=
MELIPAYAMAK_FROM=
MELIPAYAMAK_TIMEOUT=10
```

`MELIPAYAMAK_FROM` باید یکی از خطوط مجاز همان حساب باشد. پس از تغییر env در محیط production، cache تنظیمات Laravel باید طبق روش deploy همان محیط بازسازی شود. این تنظیمات هیچ درخواست آزمایشی یا پیام واقعی ارسال نمی‌کنند.

## قرارداد برنامه

```php
use App\Contracts\SmsGateway;

$receipt = app(SmsGateway::class)->send($recipientMobile, $messageText);
```

خروجی، مقدار `Value` پاسخ درگاه (شناسه/رسید ارسال) است. خطای ارتباط، پاسخ ناموفق HTTP، پاسخ غیرقابل‌تشخیص و مقدار خطای عددی منفیِ provider به استثنای کنترل‌شده تبدیل می‌شود. اعتبار حساب یا تحویل نهایی پیام از این پاسخ تضمین نمی‌شود.

Endpoint ثابت HTTPS و مطابق نمونه REST رسمی است: `https://rest.payamak-panel.com/api/SendSMS/SendSMS`. اعتبارنامه‌ها فقط در POST form استفاده می‌شوند؛ بدنه درخواست و پاسخ provider عمداً در exception/log وارد نمی‌شوند.

مرجع فنی: [نمونه‌های رسمی PHP](https://github.com/Melipayamak/melipayamak-php) و [معرفی وب‌سرویس‌ها](https://github.com/Melipayamak/Webservices).

## مواردی که برای فعال‌سازی گردش‌کار باید تعیین شوند

- کاربرد آغازین: پیامک دستی در پیگیری، تأیید/یادآوری نوبت، یا OTP ورود.
- متن/قالب‌های مجاز، sender line مجاز برای آن‌ها و الزام رضایت مراجع/سیاست opt-out.
- آیا ارسال در همین درخواست synchronous باشد یا پس از افزودن outbox و worker به‌صورت صفی انجام شود.
- روش نگهداری رسید، وضعیت تحویل و تاریخچه حداقلی بدون ثبت متن حساس پیامک.

هیچ‌کدام از این تصمیم‌ها از مستندات provider به‌تنهایی قابل استنتاج نیست؛ فعال‌سازی گردش‌کارهای بالا تا تعیین آن‌ها انجام نشده است.
