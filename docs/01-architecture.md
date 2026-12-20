# معماری تفصیلی سیستم ZeeDiet

**نسخه:** 1.0
**تاریخ:** 2026-12-20
**مبنا:** سند فنی §4

---

## ۱. سبک معماری: Modular Monolith

تمام ماژول‌ها در یک پروژه Laravel و روی یک دیتابیس مرکزی قرار می‌گیرند، اما مسئولیت هر ماژول از نظر منطق تجاری، ساختار کد و دسترسی‌ها تفکیک می‌شود. در نسخه اول نیازی به Microservices نیست.

### چرا Modular Monolith؟
- مناسب زیرساخت cPanel/LiteSpeed (بدون نیاز به سرویس‌های جداگانه)
- یک دیتابیس مرکزی = سازگار با هدف سند (§1: «یک سامانه و دیتابیس مرکزی»)
- توسعه سریع‌تر MVP
- امکان استخراج ماژول به سرویس جدا در آینده بدون بازنویسی

---

## ۲. لایه‌بندی (Layered Architecture)

```
┌─────────────────────────────────────────────┐
│  Presentation (Blade Views + Alpine.js)     │  ← فقط نمایش، بدون منطق تجاری
├─────────────────────────────────────────────┤
│  HTTP Layer (Controllers + Form Requests)   │  ← اعتبارسنجی ورودی، فراخوانی Service
├─────────────────────────────────────────────┤
│  Application / Service Layer                │  ← منطق تجاری، Transaction، Policy
├─────────────────────────────────────────────┤
│  Domain / Models (Eloquent)                 │  ← روابط، Scope، Accessor
├─────────────────────────────────────────────┤
│  Infrastructure (Storage, SMS, Scheduler)   │  ← Driver Pattern برای سرویس‌های خارجی
└─────────────────────────────────────────────┘
```

### قوانین لایه‌بندی
1. **Controller** فقط درخواست را می‌گیرد، اعتبارسنجی می‌کند (Form Request)، Service را صدا می‌زند و View/Redirect برمی‌گرداند. هیچ منطق تجاری در Controller نیست.
2. **Service** محل منطق تجاری است. عملیات حساس (مصرف جلسه، پرداخت، انتشار رژیم) در Transaction انجام می‌شود.
3. **Model** فقط روابط، Scope و Accessor/Mutator را نگه می‌دارد.
4. **Policy/Gate** کنترل دسترسی سمت سرور را انجام می‌دهد. مخفی کردن دکمه در UI به‌تنهایی کنترل محسوب نمی‌شود.

---

## ۳. ساختار پوشه‌ها

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # پنل کارکنان
│   │   ├── Client/         # پنل مراجع
│   │   └── Auth/
│   ├── Requests/           # Form Requests (اعتبارسنجی)
│   └── Middleware/
├── Models/
├── Services/               # منطق تجاری
│   ├── AppointmentService.php
│   ├── PackageService.php
│   ├── PaymentService.php
│   ├── FollowUpService.php
│   └── ...
├── Policies/               # کنترل دسترسی
├── Notifications/
├── Jobs/                   # کارهای زمان‌بندی‌شده
├── Console/Commands/
└── Providers/

database/
├── migrations/
├── seeders/
└── factories/

resources/
├── views/
│   ├── layouts/
│   ├── components/         # کامپوننت‌های مشترک (Stat Card, Status Badge, ...)
│   ├── admin/
│   └── client/
└── js/ / css/

routes/
├── web.php
├── admin.php
└── client.php

config/
tests/
├── Feature/
└── Unit/
```

---

## ۴. ماژول‌های اصلی و مسئولیت‌ها

| ماژول | مسئولیت | جداول |
|---|---|---|
| Core | تنظیمات، Audit Log، فایل‌ها | system_settings, audit_logs |
| Authentication | ورود/خروج، نشست، محدودیت تلاش | users |
| User Management | مدیریت کاربران و کارکنان | users, user_profiles |
| Roles & Permissions | نقش‌ها و مجوزها | roles, permissions, role_user, permission_role |
| Client Management | پرونده دیجیتال مراجع | clients, client_notes, client_consents, client_attachments |
| Appointments | نوبت‌دهی و پذیرش | appointments, appointment_services, appointment_status_histories |
| Reception | پذیرش روزانه، حضور/عدم حضور | (از Appointments استفاده می‌کند) |
| Follow-up Management | کارتابل پیگیری | follow_up_tasks, follow_up_histories, follow_up_reminders |
| Services | خدمات و تعرفه‌ها | services, service_categories, service_prices |
| Body Assessment | آنالیز بدن و اندازه‌گیری‌ها | body_assessments, body_measurements, assessment_approvals |
| Measurements | اندازه‌گیری‌های اختصاصی | body_measurements |
| Devices | دستگاه‌ها | devices, device_services |
| Device Sessions | جلسات دستگاه | device_sessions, device_session_measurements |
| Packages | بسته‌ها و موجودی جلسات | packages, package_services, client_packages, package_transactions |
| Nutrition Plans | رژیم غذایی و نسخه‌ها | nutrition_plans, nutrition_plan_versions, nutrition_plan_attachments |
| Payments | پرداخت‌ها | payments, refunds |
| Invoices | فاکتورها | invoices, invoice_items |
| Notifications | اعلان‌ها و پیامک | notifications, notification_templates, notification_logs |
| Reports | گزارش‌های پایه | (Query روی ماژول‌های دیگر) |
| Client Portal | پنل مراجع | (نمایش داده‌های تأییدشده) |
| Audit Logs | ثبت رویدادها | audit_logs |
| System Settings | تنظیمات سیستم | system_settings |

---

## ۵. فناوری‌ها

| لایه | فناوری | نسخه |
|---|---|---|
| Backend | Laravel | 11.x |
| زبان | PHP | 8.3 |
| دیتابیس | MySQL | 8.0 |
| Frontend | Blade | — |
| CSS | Tailwind CSS | 3.x |
| JavaScript | Alpine.js | 3.x |
| Charts | Chart.js | 4.x |
| Authentication | Laravel Authentication (Session) | — |
| Authorization | Policies / Gates | — |
| ORM | Eloquent | — |
| Scheduling | Laravel Scheduler | — |
| File Storage | Private Local Storage | — |
| Deployment | cPanel / LiteSpeed | — |

**دلیل انتخاب Blade + Alpine.js:** بدون نیاز به Build پیچیده روی هاست cPanel، سازگار با محدودیت‌های زیرساخت، و کافی برای MVP. React/Vue در MVP استفاده نمی‌شود.

**هویت بصری تأییدشده:** رنگ‌های پایه `#ee475e` (اصلی)، `#21201f` (متن تیره)، `#6f212c` (تأکیدی تیره) و `#ff99a7` (تأکیدی روشن). لوگو و آیکن دریافتی در `docs/reference-assets/` نگهداری می‌شوند. انتخاب فونت فارسی هنوز باز است.

**پیکربندی خدمات و تعرفه:** واحد پول تومان است. تعرفه آغازین هر خدمت ۱٬۰۰۰٬۰۰۰ تومان بوده و مدیر مجاز به تغییر آن است؛ هر تغییر، رکورد مؤثر جدید می‌سازد تا فاکتورهای پیشین ثابت بمانند. چهار عنوان کویتیشن، RF، بادی آنالیز و آنالیز کوانتومی RNA به‌عنوان انواع دستگاه ثبت می‌شوند؛ نسبت‌دادن خدمت/مدل به دستگاه تا دریافت جزئیات تأییدشده قطعی نمی‌شود.

---

## ۶. امنیت (مبنی بر سند §10)

- HTTPS الزامی
- Hash امن رمزها (bcrypt/argon2 — پیش‌فرض Laravel)
- محدودیت تلاش ناموفق ورود (Rate Limiting)
- حساب مراجع با موبایل و رمز عبورِ ساخته‌شده توسط مدیر؛ رمز فقط به‌صورت Hash ذخیره شود و رمز موقت در اولین ورود تغییر کند.
- ورود با پیامک/OTP قابلیت اختیاری و غیرفعال اولیه است؛ پس از انتخاب درگاه، باید Rate Limit، انقضا و مصرف یک‌باره کد و ثبت رخدادهای امنیتی پیاده شود.
- مدیریت امن نشست‌ها (Session)
- کنترل دسترسی سمت سرور (Policy در هر Controller/Service)
- جلوگیری از دسترسی مراجع به پرونده دیگران (Scope بر اساس user_id)
- محدودسازی دسترسی اپراتور (Policy اختصاصی)
- ذخیره خصوصی فایل‌ها + دانلود از طریق کنترل دسترسی
- اعتبارسنجی نوع (MIME) و حجم فایل
- Audit Log برای عملیات حساس
- عدم ورود اطلاعات حساس به لاگ
- بکاپ منظم و قابل بازیابی

---

## ۷. مدیریت فایل‌ها (مبنی بر سند §11)

- ذخیره در فضای خصوصی (`storage/app/private`)
- نگهداری مسیر فایل در دیتابیس
- بررسی MIME و حجم هنگام آپلود
- نام‌گذاری غیرقابل حدس (UUID)
- دانلود فقط از طریق Controller با کنترل دسترسی
- امکان انتقال به فضای خارجی در آینده (Driver Pattern)

---

## ۸. اعلان‌ها و پیامک (مبنی بر سند §12)

- رویدادها: ثبت نوبت، یادآوری یک روز قبل، تغییر/لغو نوبت، تأیید آنالیز، انتشار رژیم، نزدیک شدن موعد پیگیری، ثبت پرداخت
- ارسال پیامک از طریق API سرویس‌دهنده معتبر
- **Driver Pattern:** تعویض سرویس‌دهنده بدون بازنویسی منطق اصلی
- زمان‌بندی: Laravel Scheduler + Cron
- بدون WebSocket یا Worker دائمی در MVP

---

## ۹. گردش کارهای حساس (خلاصه)

### ۹.۱ مصرف جلسه دستگاه
```
1. انتخاب مراجع دارای بسته فعال
2. بررسی remaining_sessions > 0
3. ثبت شروع جلسه (device_sessions)
4. ثبت اطلاعات جلسه
5. تکمیل جلسه → status = completed
6. ثبت تراکنش مصرف (package_transactions)
7. به‌روزرسانی used/remaining در client_packages
   ↑ همه در یک Transaction
```

### ۹.۲ ثبت پرداخت
```
1. انتخاب خدمت یا بسته
2. ایجاد فاکتور (invoice + invoice_items با Snapshot قیمت)
3. محاسبه مبلغ
4. ثبت پرداخت (payments)
5. به‌روزرسانی مانده حساب
6. ارائه رسید
   ↑ کنترل: مجموع پرداخت‌ها ≤ مبلغ فاکتور
```

### ۹.۳ تأیید آنالیز
```
1. ثبت توسط اپراتور → status = pending_review
2. بررسی توسط متخصص
3. تأیید → status = approved + assessment_approvals
4. نمایش در پنل مراجع + به‌روزرسانی نمودار
   ↑ گزارش تأییدنشده هرگز برای مراجع قابل مشاهده نیست
```

### ۹.۴ انتشار رژیم
```
1. بررسی پرونده و آنالیزها
2. ثبت برنامه غذایی (draft)
3. ذخیره نسخه (nutrition_plan_versions)
4. تأیید و انتشار → status = published
5. نمایش در پنل مراجع + ارسال اعلان
   ↑ نسخه قبلی حذف نمی‌شود
```

---

## ۱۰. استانداردهای توسعه (مبنی بر سند §14)

1. کد تمیز و قابل نگهداری
2. منطق تجاری جدا از Controller (Service Layer)
3. اعتبارسنجی سمت سرور (Form Request)
4. Eloquent اصولی
5. جلوگیری از Queryهای غیرضروری و N+1 (Eager Loading)
6. عملیات حساس در Transaction
7. جلوگیری از تکرار منطق (DRY)
8. نام‌گذاری استاندارد
9. تست برای عملیات مهم
10. قابلیت نمایشی تحویل داده نمی‌شود

### تست‌های ضروری (خلاصه — جزئیات در سند §14)
ورود/خروج، کنترل دسترسی، جلوگیری از دسترسی به پرونده دیگران، ایجاد/ویرایش پرونده، ثبت نوبت، جلوگیری از تداخل، لغو/جابه‌جایی، ثبت آنالیز، تأیید گزارش، ثبت جلسه دستگاه، محاسبه جلسات باقی‌مانده، ثبت پرداخت، جلوگیری از پرداخت تکراری، انتشار رژیم، دسترسی امن به فایل، Audit Log، ثبت/تکمیل وظیفه پیگیری، تاریخچه تماس و تعویق.
