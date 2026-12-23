# ZeeDiet Smart Clinic

SMS administration, scheduling, provider configuration and deployment instructions are in [docs/09-sms-management.md](docs/09-sms-management.md). Sending is disabled until an administrator configures and enables it.

سامانه مدیریت کلینیک تغذیه، راست‌چین و مبتنی بر Laravel به‌صورت Modular Monolith.

## وضعیت توسعه

- فاز صفر و معماری/ERD فاز یک توسط کارفرما تأیید شده‌اند.
- کدنویسی فاز دو آغاز شده و برش اولیه‌ی Laravel، ورود امن، کاربران/نقش‌ها، تنظیمات و Audit Log نوشته شده است.
- برش‌های پرونده، نوبت، خدمات/تعرفه، دستگاه، بادی‌آنالیز، پیگیری، برنامه غذایی نسخه‌دار، بسته‌ها/جلسات، مالی اولیه و پنل فقط‌خواندنی مراجع نوشته شده‌اند؛ اتصال فنی ملی پیامک نیز آماده اما ارسال آن خاموش است؛ گزارش مدیریتی تجمیعی و تقویم هفتگی شمسی نوبت‌ها با ساعات کاری قابل‌ویرایش نیز افزوده شده‌اند. ساعات نوبت به زیردسته و نیازهای خدمت (دستگاه/متخصص/اپراتور) وابسته است؛ کاتالوگ پایه ۱۴۶ خدمت مطابق فهرست کارفرما و ساختار دسته/زیردسته دارد، بدون مدت‌های ساختگی یا اتصال دستگاه به دستگاه فیزیکی ناموجود. جزئیات و محدودیت‌ها در `docs/07-domain-modules-progress.md` و `docs/08-sms-provider-integration.md`.
- هنوز هیچ دیتابیس واقعی یا اطلاعات مراجعه‌کننده‌ای در مخزن قرار ندارد.
- اجرای برنامه و تست‌ها در حال حاضر انجام نشده است.

## پیش‌نیاز محیط توسعه

- PHP 8.3 با افزونه‌های Laravel و `pdo_mysql`
- Composer 2
- MySQL 8 با `utf8mb4`
- Node.js و npm برای ساخت دارایی‌های رابط کاربری

## Docker development

From the project directory, install PHP dependencies with Composer, then copy the Docker environment template and generate a local application key.

```powershell
composer install
Copy-Item .env.docker.example .env.docker
php artisan key:generate --show
```

Set `APP_KEY` in `.env.docker` to the generated value, then run `docker compose up -d --build`. Open [the local preview](http://localhost:8000). The app runs migrations and seeders on startup. The database and credentials in the template are for local development only. Keep `.env.docker` out of Git.

Create an administrator with `docker compose exec app php artisan app:create-admin`. Stop the services with `docker compose down` to retain the database volume.

## راه‌اندازی محلی (پس از فراهم‌شدن پیش‌نیازها)

```bash
cp .env.example .env
composer install
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan app:create-admin
```

مقادیر اتصال دیتابیس را فقط در `.env` محلی تنظیم کنید. **فایل `.env` واقعی نباید commit شود.** در محیط عملیاتی، `APP_DEBUG=false` و `SESSION_SECURE_COOKIE=true` را فعال کنید و HTTPS را اجباری کنید. فرمان `app:create-admin` اطلاعات مدیر نخست را به‌صورت تعاملی می‌گیرد و رمز را در کد یا فایل نمی‌نویسد. بعد از ساخت مدیر، ورود به `/login` با موبایل و رمز امکان‌پذیر است.

### ورود PDF بادی‌آنالیز

- PDFهای متنی با `smalot/pdfparser` خوانده می‌شوند. برای PDFهای تصویری، سرور باید Poppler (`pdftoppm`) و Tesseract OCR داشته باشد؛ نام باینری‌ها و زبان OCR از متغیرهای `BODY_ASSESSMENT_PDF_*` در `.env` قابل تنظیم است (پیش‌فرض زبان `eng`).
- سقف پیش‌فرض ورودی ۱۰ مگابایت و ۵ صفحه است. فایل فقط در فضای موقت پردازش می‌شود و PDF یا متن کامل آن ذخیره نمی‌شود.
- مقادیر شناسایی‌شده پس از بازبینی و تأیید اپراتور به جداول آنالیز می‌روند. مقادیر نمودارهای ناحیه‌ای و تیپ بدنی باید دستی بررسی/تکمیل شوند.

برای توسعه رابط کاربری می‌توان از `npm run dev` و برای اجرای محلی Laravel از `php artisan serve --host=0.0.0.0` استفاده کرد؛ این فرمان‌ها هنوز در این محیط اجرا نشده‌اند.

## معماری و اسناد

اسناد طراحی در [`docs/README.md`](docs/README.md) قرار دارند. Migrationها منبع یگانه تغییرات ساختار دیتابیس هستند؛ رمزها Hash می‌شوند؛ عملیات مدیریتی در Audit Log ثبت می‌شوند؛ و Seed اولیه نقش‌ها/مجوزها، تنظیمات پایه و کاتالوگ مصوب خدمات را ایجاد می‌کند؛ داده مراجعه‌کننده یا دستگاه واقعی ساختگی ندارد.
