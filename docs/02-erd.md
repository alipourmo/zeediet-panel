# ERD — مدل داده ZeeDiet

**نسخه:** 1.0
**تاریخ:** 2026-12-20
**مبنا:** سند فنی §5

---

## ۱. اصول طراحی

- نام‌گذاری جدول‌ها و ستون‌ها: انگلیسی، جمع (plural) برای جدول‌ها
- Charset: `utf8mb4`
- کلید اصلی: `id` (BIGINT UNSIGNED AUTO_INCREMENT)
- کلید خارجی: با `ON DELETE` مشخص (RESTRICT برای داده‌های حساس، SET NULL برای موارد اختیاری)
- Soft Delete: برای `clients`، `appointments`، `payments`، `invoices` (در موارد مناسب)
- مبالغ: `DECIMAL(15,2)` — هرگز Float نیست
- داده ناموجود: `NULL` — هرگز صفر
- ایندکس روی ستون‌های جست‌وجوشونده (موبایل، کد ملی، تاریخ، وضعیت)
- تاریخچه تغییرات: جدول‌های اختصاصی برای موارد حساس

---

## ۲. نمودار ERD (Mermaid)

```mermaid
erDiagram
    users ||--o| user_profiles : "has one"
    users ||--o{ roles : "belongs to many via role_user"
    roles ||--o{ permissions : "belongs to many via permission_role"
    users ||--o{ clients : "owns (portal)"
    users ||--o{ audit_logs : "performs"
    users ||--o{ notifications : "receives"

    clients ||--o{ client_notes : "has"
    clients ||--o{ client_consents : "has"
    clients ||--o{ client_attachments : "has"
    clients ||--o{ appointments : "has"
    clients ||--o{ body_assessments : "has"
    clients ||--o{ device_sessions : "has"
    clients ||--o{ client_packages : "has"
    clients ||--o{ nutrition_plans : "has"
    clients ||--o{ invoices : "has"
    clients ||--o{ follow_up_tasks : "has"

    appointments ||--o{ appointment_services : "includes"
    devices ||--o{ appointments : "reserved by"
    appointments ||--o{ appointment_status_histories : "has"
    appointments ||--o{ device_sessions : "linked to"
    services ||--o{ appointment_services : "included in"
    services ||--o{ service_prices : "has history"
    service_categories ||--o{ services : "contains"
    service_categories ||--o{ service_categories : "parent / child"
    services ||--o{ service_body_regions : "targets"
    body_regions ||--o{ service_body_regions : "labels"

    body_assessments ||--o{ body_measurements : "has"
    body_assessments ||--o{ assessment_approvals : "has"

    devices ||--o{ device_services : "supports"
    services ||--o{ device_services : "supported by"
    devices ||--o{ device_sessions : "used in"
    device_sessions ||--o{ device_session_measurements : "has"

    packages ||--o{ package_services : "includes"
    services ||--o{ package_services : "included in"
    packages ||--o{ client_packages : "purchased as"
    client_packages ||--o{ package_transactions : "has"
    client_packages ||--o{ device_sessions : "consumed by"

    nutrition_plans ||--o{ nutrition_plan_versions : "has versions"
    nutrition_plan_versions ||--o{ nutrition_plan_attachments : "has"

    invoices ||--o{ invoice_items : "contains"
    invoices ||--o{ payments : "paid by"
    payments ||--o{ refunds : "refunded by"

    follow_up_tasks ||--o{ follow_up_histories : "has"
    follow_up_tasks ||--o{ follow_up_reminders : "has"

    notification_templates ||--o{ notification_logs : "used in"
    users ||--o{ notification_logs : "recipient"
    clients ||--o{ notification_logs : "recipient"
```

---

## ۳. تعریف جداول

### ۳.۱ کاربران و دسترسی‌ها

#### users
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(255) | نام نمایشی |
| email | VARCHAR(255) UNIQUE NULL | |
| password | VARCHAR(255) | Hash امن |
| mobile | VARCHAR(20) UNIQUE NULL | برای ورود مراجع |
| is_active | BOOLEAN | |
| last_login_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

#### roles
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(100) UNIQUE | admin, receptionist, nutritionist, operator, client |
| display_name | VARCHAR(100) | نام فارسی |
| created_at / updated_at | TIMESTAMP | |

#### permissions
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(100) UNIQUE | مثل `appointments.create` |
| display_name | VARCHAR(100) | |
| created_at / updated_at | TIMESTAMP | |

#### role_user
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| user_id | FK → users | |
| role_id | FK → roles | |
| created_at / updated_at | TIMESTAMP | |

#### permission_role
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| permission_id | FK → permissions | |
| role_id | FK → roles | |
| created_at / updated_at | TIMESTAMP | |

#### user_profiles
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| user_id | FK → users UNIQUE | |
| avatar | VARCHAR(255) NULL | مسیر فایل |
| phone | VARCHAR(20) NULL | |
| address | TEXT NULL | |
| created_at / updated_at | TIMESTAMP | |

---

### ۳.۲ مراجعان

#### clients
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| user_id | FK → users NULL | حساب پنل مراجع (اختیاری) |
| file_number | VARCHAR(24) UNIQUE | شماره پرونده خودکار (`ZD` + شناسه ترتیبی) |
| first_name | VARCHAR(100) | |
| last_name | VARCHAR(100) | |
| mobile | VARCHAR(20) UNIQUE | **اعتبارسنجی یکتایی برای جلوگیری از پرونده تکراری** |
| national_code | VARCHAR(10) NULL | کد ملی |
| birth_date | DATE NULL | |
| gender | ENUM(male, female, other) NULL | |
| registration_date | DATE | تاریخ ثبت‌نام |
| referral_source | VARCHAR(100) NULL | منبع معرفی |
| status | ENUM(active, inactive, archived) | |
| created_by | FK → users | ثبت‌کننده |
| created_at / updated_at | TIMESTAMP | |
| deleted_at | TIMESTAMP NULL | Soft Delete |

**ایندکس‌ها:** mobile, national_code, file_number, last_name

#### client_notes
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| user_id | FK → users | نویسنده |
| note_type | ENUM(general, medical, private) | |
| content | TEXT | |
| created_at / updated_at | TIMESTAMP | |

**محدودیت دسترسی:** یادداشت medical فقط با مجوز حساس؛ private فقط برای ثبت‌کننده و مدیر. متن یادداشت وارد Audit Log نمی‌شود.

#### client_consents
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| consent_type | VARCHAR(100) | نوع رضایت |
| is_granted | BOOLEAN | |
| granted_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

#### client_attachments
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| file_path | VARCHAR(500) | مسیر در فضای خصوصی |
| file_name | VARCHAR(255) | نام اصلی |
| mime_type | VARCHAR(100) | |
| file_size | BIGINT | بایت |
| uploaded_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |

---

### ۳.۳ نوبت‌ها

#### appointments
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| assigned_staff_id | FK → users NULL | مسئول/متخصص تغذیه |
| assigned_operator_id | FK → users NULL | اپراتور اجرایی؛ جدا از متخصص |
| device_id | FK → devices NULL | دستگاه فیزیکی رزروشده برای خدمت دستگاهی |
| appointment_date | DATE | |
| start_time | TIME | |
| end_time | TIME | |
| status | ENUM(pending, confirmed, checked_in, in_progress, completed, cancelled, no_show) | |
| notes | TEXT NULL | |
| created_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |
| deleted_at | TIMESTAMP NULL | Soft Delete |

**ایندکس‌ها:** (appointment_date, start_time), client_id, status, assigned_staff_id, assigned_operator_id
**قاعده تداخل:** بررسی تداخل مراجع، متخصص/مسئول، اپراتور و دستگاه در سطح منطق تجاری (Service)؛ device_id برای رزرو هم‌زمان یک دستگاه به کار می‌رود.

#### appointment_services
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| appointment_id | FK → appointments | |
| service_id | FK → services | |
| duration_minutes | SMALLINT UNSIGNED NULL | Snapshot زمان پیش‌فرض خدمت در زمان رزرو |
| created_at / updated_at | TIMESTAMP | |

**قاعده:** در همان تاریخ و بازه هم‌پوشان، مراجع، مسئول یا دستگاه رزروشده نمی‌تواند نوبت دیگری داشته باشد. منبع زمان‌بندی از دسته خدمت مشخص می‌شود؛ نوبت دستگاهی باید به دستگاه فعالِ متصل به خدمت پیوند بخورد. ساعات و timezone در تنظیمات/محیط کلینیک اعمال می‌شوند.

#### appointment_status_histories
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| appointment_id | FK → appointments | |
| old_status | VARCHAR(30) NULL | |
| new_status | VARCHAR(30) | |
| changed_by | FK → users NULL | |
| reason | TEXT NULL | دلیل تغییر (لغو/عدم حضور) |
| created_at | TIMESTAMP | بدون updated_at |

---

### ۳.۴ خدمات

#### service_categories
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| parent_id | FK → service_categories NULL | ریشه/زیردسته؛ امکان ساخت درخت |
| name | VARCHAR(100) | نام دسته |
| appointment_resource | VARCHAR(32) NULL | `device`, `nutritionist`, or `device_and_nutritionist` |
| sort_order | SMALLINT UNSIGNED | ترتیب نمایش |
| created_at / updated_at | TIMESTAMP | |

**قاعده:** منبع پایه زمان‌بندی از زیردسته خدمت می‌آید؛ نیاز به اپراتور/متخصص نیز در خود خدمت ثبت می‌شود.

#### services
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| code | VARCHAR(40) UNIQUE NULL | کد داخلی پایدار خدمت |
| category_id | FK → service_categories NULL | دسته/زیردسته |
| name | VARCHAR(200) | نام خدمت |
| service_type | VARCHAR(32) NULL | رژیم، مشاوره، ارزیابی، برنامه، دستگاهی یا پیگیری |
| delivery_mode | VARCHAR(20) NULL | حضوری/آنلاین/ترکیبی، در صورت اعلام |
| description | TEXT NULL | |
| duration_minutes | INT NULL | مدت زمان پیش‌فرض؛ در صورت اعلام |
| requires_operator | BOOLEAN | نیاز به اپراتور |
| requires_specialist | BOOLEAN | نیاز به متخصص تغذیه |
| is_active | BOOLEAN | |
| created_at / updated_at | TIMESTAMP | |

#### body_regions و service_body_regions
ناحیه‌های بدن به‌صورت واژگان کنترل‌شده و رابطه چندبه‌چند ذخیره می‌شوند؛ یک خدمت ترکیبی می‌تواند چند ناحیه داشته باشد.

#### service_prices
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| service_id | FK → services | |
| price | DECIMAL(15,2) | مبلغ به تومان؛ مقدار اولیه هر تعرفه ۱٬۰۰۰٬۰۰۰ |
| created_by | FK → users NULL | ثبت‌کننده تغییر تعرفه |
| effective_from | DATE | تاریخ شروع اعتبار |
| effective_to | DATE NULL | تاریخ پایان اعتبار |
| created_at / updated_at | TIMESTAMP | |

**قاعده:** واحد پول کل سامانه تومان است. خدمت جدید با تعرفه پایه ۱٬۰۰۰٬۰۰۰ تومان ثبت می‌شود و مدیر می‌تواند آن را تغییر دهد. تغییر تعرفه با رکورد تاریخ‌دار انجام می‌شود؛ صورتحساب‌های فاز مالی مبلغ را در زمان صدور Snapshot می‌کنند. دقت تاریخ اثر فعلاً روزانه است؛ ویرایش چندباره در همان روز مقدار همان بازه روز را جایگزین می‌کند.

---

### ۳.۵ آنالیز بدن

#### body_assessments
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| device_id | FK → devices NULL | دستگاه ثبت‌کننده (در صورت ثبت از دستگاه) |
| operator_id | FK → users NULL | ثبت‌کننده |
| nutritionist_id | FK → users NULL | متخصص بررسی‌کننده |
| assessment_date | DATETIME | زمان اندازه‌گیری |
| height_cm | DECIMAL(6,2) NULL | قد ثبت‌شده در زمان اندازه‌گیری |
| body_score | DECIMAL(6,2) NULL | امتیاز کلی دستگاه، در صورت ارائه |
| target_weight_kg | DECIMAL(6,2) NULL | وزن هدف پیشنهادی دستگاه |
| weight_control_kg | DECIMAL(6,2) NULL | کنترل وزن پیشنهادی |
| fat_control_kg | DECIMAL(6,2) NULL | کنترل چربی پیشنهادی |
| muscle_control_kg | DECIMAL(6,2) NULL | کنترل عضله پیشنهادی |
| report_file_path | VARCHAR(500) NULL | فایل گزارش خام/اسکن‌شده، فضای خصوصی |
| notes | TEXT NULL | |
| status | ENUM(draft, pending_review, approved, rejected) | |
| approved_by | FK → users NULL | |
| approved_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

**ایندکس‌ها:** (client_id, assessment_date), status

#### body_measurements
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| assessment_id | FK → body_assessments | |
| metric_code | VARCHAR(80) | کلید پایدار انگلیسی مثل `weight`, `body_fat_percentage`, `bmi`, `basal_metabolic_rate` |
| label_snapshot | VARCHAR(150) | عنوانی که دستگاه/فرم در زمان ثبت داشته |
| measurement_group | VARCHAR(50) NULL | مثل composition, obesity, segmental_fat, muscle_balance, impedance |
| body_region | VARCHAR(30) NULL | مثل right_arm, left_arm, trunk, right_leg, left_leg, whole_body |
| frequency_khz | DECIMAL(7,2) NULL | فرکانس امپدانس، در صورت وجود |
| value | DECIMAL(12,4) NULL | مقدار اندازه‌گیری؛ مقادیر ناموجود NULL می‌مانند |
| text_value | VARCHAR(200) NULL | خروجی طبقه‌بندی متنی دستگاه، مثل تیپ بدنی |
| unit | VARCHAR(20) NULL | kg, %, kg/m2, kcal, cm, ohm, year, grade |
| reference_min | DECIMAL(12,4) NULL | حد مرجع نمایش‌داده‌شده توسط دستگاه |
| reference_max | DECIMAL(12,4) NULL | حد مرجع نمایش‌داده‌شده توسط دستگاه |
| evaluation | VARCHAR(50) NULL | برچسب خام دستگاه مانند low, standard, high |
| display_order | SMALLINT UNSIGNED NULL | ترتیب نمایش در گزارش |
| created_at / updated_at | TIMESTAMP | |

**شاخص‌های قابل پوشش بر اساس نمونه ارسالی** (تعریف‌شده به‌صورت داده‌های قابل پیکربندی، نه ستون‌های ثابت): وزن، توده چربی، توده استخوانی، توده پروتئین، آب بدن، توده عضلانی، عضله اسکلتی، درصد چربی، BMI، درجه چربی احشایی، متابولیسم پایه، توده بدون چربی، چربی زیرپوستی، SMI، سن بدن، WHR، هدف/کنترل وزن و چربی/عضله، چربی و توازن عضله بخش‌بندی‌شده اندام‌ها و تنه، تیپ بدنی/تعادل، و امپدانس بیوالکتریکی به تفکیک ناحیه و فرکانس. مقدارهای داخل تصویر نمونه به‌عنوان داده سیستم استفاده نمی‌شوند. هر شاخص غایب از مدل خاص دستگاه NULL می‌ماند.

**قاعده مدل داده:** گزارش‌های دستگاه‌های مختلف می‌توانند شاخص‌های متفاوتی داشته باشند؛ بنابراین مقدارها در `body_measurements` با کد، واحد، ناحیه و مرجع ذخیره می‌شوند. مقادیر متداول برای نمودار روند ممکن است از این فهرست استخراج شوند؛ از ذخیره همه شاخص‌ها به‌صورت ستون ثابت پرهیز می‌شود. گزارش برای مراجع فقط پس از تأیید قابل مشاهده است. ایندکس جست‌وجوی پیشنهادی: `(assessment_id, metric_code, body_region)`.

#### assessment_approvals
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| assessment_id | FK → body_assessments | |
| approver_id | FK → users | |
| action | ENUM(approved, rejected) | |
| comment | TEXT NULL | |
| created_at | TIMESTAMP | بدون updated_at |

---

### ۳.۶ دستگاه‌ها و جلسات

#### devices
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(200) | نام/شناسه نمایشی دستگاه واقعی |
| device_type | VARCHAR(50) | نوع از فهرست تأییدشده: cavitation, rf, body_analysis, quantum_rna |
| model | VARCHAR(200) NULL | |
| serial_number | VARCHAR(100) UNIQUE NULL | شناسه سریال واقعی، در صورت وجود |
| description | TEXT NULL | |
| is_active | BOOLEAN | |
| created_at / updated_at | TIMESTAMP | |

#### device_services
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| device_id | FK → devices | |
| service_id | FK → services | |
| created_at / updated_at | TIMESTAMP | |

#### device_sessions
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| device_id | FK → devices | |
| service_id | FK → services | |
| client_package_id | FK → client_packages NULL | بسته اعتبار مصرفی |
| session_number | INT UNSIGNED NULL | شماره تکمیل‌شده در بسته؛ تا پیش از تکمیل NULL است |
| operator_id | FK → users NULL | |
| appointment_id | FK → appointments NULL | |
| session_date | DATE | |
| status | VARCHAR(20) | scheduled, completed, cancelled, missed |
| status_note | TEXT NULL | یادداشت تغییر وضعیت |
| notes | TEXT NULL | |
| created_by | FK → users | ثبت‌کننده |
| created_at / updated_at | TIMESTAMP | |

**ایندکس یکتا:** `(client_package_id, session_number)`؛ جلسه مستقل یا هنوز تکمیل‌نشده شماره ندارد.

**قواعد اجرایی فعلی:** نگاشت خدمت به دستگاه فقط از `device_services` و با انتخاب مدیر خوانده می‌شود. جلسه در ابتدا زمان‌بندی‌شده است و با تکمیل، در یک Transaction موجودی دفتر اعتبار بررسی، رکورد مصرف `-1` درج و جلسه تکمیل می‌شود. لغو/عدم حضور فقط وضعیت جلسه را تغییر می‌دهد؛ مدیر سپس تصمیم اعتباری موردی را با دلیل در دفتر تراکنش ثبت می‌کند (بدون تغییر، مصرف یا اصلاح مثبت/منفی).

#### device_session_measurements
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| session_id | FK → device_sessions | |
| measurement_type | VARCHAR(50) | نام آزاد؛ نگاشت به مدل دستگاه حدس زده نمی‌شود |
| value | DECIMAL(6,2) NULL | مقدار عددی |
| text_value | VARCHAR(200) NULL | مقدار متنی |
| unit | VARCHAR(20) NULL | |
| recorded_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |

**قاعده:** دقیقاً یکی از مقدار عددی یا متنی ثبت می‌شود؛ رکورد append-only است و مقدار اندازه‌گیری وارد Audit Log نمی‌شود.

---

### ۳.۷ بسته‌های خدماتی

#### packages
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(200) | |
| description | TEXT NULL | |
| total_sessions | INT | تعداد جلسات |
| price | DECIMAL(15,2) | قیمت فروش |
| validity_days | INT NULL | مدت اعتبار (روز) |
| is_active | BOOLEAN | |
| created_at / updated_at | TIMESTAMP | |

**قاعده فعلی:** `validity_days` در فرم ورود داده نمی‌شود و هیچ انقضای خودکاری بر مبنای آن انجام نمی‌شود تا سیاست کلینیک تعیین شود.

#### package_services
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| package_id | FK → packages | |
| service_id | FK → services | |
| created_at / updated_at | TIMESTAMP | |

#### client_packages
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| package_id | FK → packages | |
| invoice_id | FK → invoices NULL UNIQUE | پیش‌نویس فاکتور مرتبط |
| purchased_sessions | INT | جلسات خریداری‌شده (Snapshot) |
| paid_amount | DECIMAL(15,2) | جمع خالص پرداخت‌های تکمیل‌شده فاکتور مرتبط؛ همگام‌شده با ماژول مالی |
| purchase_date | DATE | |
| start_date | DATE NULL | |
| expiry_date | DATE NULL | تا تعیین سیاست، خودکار مقداردهی/اعمال نمی‌شود |
| status | VARCHAR(20) | active, expired, completed, cancelled |
| created_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |

**موجودی:** ستون used/remaining ذخیره نمی‌شود؛ مانده از مجموع `package_transactions.sessions` به‌دست می‌آید و تراکنش مصرف دارای مقدار منفی است. مقدار جلسه خریداری‌شده در زمان تخصیص Snapshot می‌شود. تخصیص بسته یک پیش‌نویس فاکتور با قیمت Snapshot بسته می‌سازد؛ پرداخت خودکار ثبت نمی‌شود.

#### package_transactions
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_package_id | FK → client_packages | |
| transaction_type | VARCHAR(20) | purchase, consumption, refund, adjustment | |
| sessions | INT | تعداد جلسات (+/-) |
| reference_type | VARCHAR(50) NULL | مثل device_session |
| reference_id | BIGINT UNSIGNED NULL | |
| notes | TEXT NULL | |
| created_by | FK → users | |
| created_at | TIMESTAMP | بدون updated_at |

**قاعده:** `remaining_sessions` همیشه از روی تراکنش‌ها قابل بازسازی است. لغو موردی بسته نیازمند دلیل و انتخاب مدیر برای حفظ مانده یا اصلاح آن به صفر است؛ این ثبت به‌تنهایی بازپرداخت مالی نیست. طبق تصمیم کارفرما هیچ انقضای خودکاری وجود ندارد.

---

### ۳.۸ برنامه غذایی

#### nutrition_plans
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| nutritionist_id | FK → users | نویسنده |
| title | VARCHAR(200) | |
| status | ENUM(draft, published, archived) | |
| published_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

#### nutrition_plan_versions
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| plan_id | FK → nutrition_plans | |
| version_number | INT | شماره نسخه |
| content | TEXT | محتوای برنامه (JSON یا متن) |
| notes | TEXT NULL | |
| created_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |

#### nutrition_plan_attachments
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| version_id | FK → nutrition_plan_versions | |
| file_path | VARCHAR(500) | |
| file_name | VARCHAR(255) | |
| mime_type | VARCHAR(100) | |
| file_size | BIGINT | |
| created_at / updated_at | TIMESTAMP | |

**قاعده:** انتشار نسخه جدید، نسخه قبلی را حذف نمی‌کند؛ محتوای هر نسخه نگه‌داری می‌شود. برای امن‌ماندن انتشار، نسخه تازه یک برنامه منتشرشده برنامه را به پیش‌نویس برمی‌گرداند و انتشار دوباره صریح است. پیوست در ERD آینده‌نگرانه است و هنوز migration/آپلود آن پیاده‌سازی نشده.

---

### ۳.۹ امور مالی

#### invoice_sequences
| ستون | نوع | توضیح |
|---|---|---|
| name | VARCHAR(50) PK | ردیف ثابت `invoice` |
| next_number | BIGINT UNSIGNED | شماره افزایشی قفل‌شده در Transaction |
| created_at / updated_at | TIMESTAMP | |

**شماره‌گذاری:** شماره داخلی `ZD-INV-000001` از sequence تراکنشی ساخته می‌شود؛ rollback شماره را مصرف نمی‌کند. شماره قانونی/سالانه جداگانه تعریف نشده است.

#### invoices
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| invoice_number | VARCHAR(50) UNIQUE | شماره فاکتور |
| status | ENUM(draft, issued, paid, partially_paid, cancelled) | |
| total_amount | DECIMAL(15,2) | |
| discount_amount | DECIMAL(15,2) DEFAULT 0 | |
| tax_amount | DECIMAL(15,2) DEFAULT 0 | |
| due_date | DATE NULL | |
| created_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |
| deleted_at | TIMESTAMP NULL | Soft Delete |

#### invoice_items
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| invoice_id | FK → invoices | |
| description | VARCHAR(500) | شرح (Snapshot نام خدمت) |
| quantity | DECIMAL(10,2) | |
| unit_price | DECIMAL(15,2) | قیمت واحد در زمان صدور |
| total | DECIMAL(15,2) | |
| created_at / updated_at | TIMESTAMP | |

#### payments
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| invoice_id | FK → invoices NULL | |
| client_id | FK → clients | |
| amount | DECIMAL(15,2) | |
| payment_method | ENUM(cash, card, transfer, online) | |
| payment_date | DATE | |
| reference_number | VARCHAR(100) NULL | شماره پیگیری |
| status | ENUM(completed, pending, failed, refunded) | |
| received_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |
| deleted_at | TIMESTAMP NULL | Soft Delete |

#### refunds
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| payment_id | FK → payments | |
| amount | DECIMAL(15,2) | |
| reason | TEXT | |
| refunded_by | FK → users | |
| created_at / updated_at | TIMESTAMP | |

---

### ۳.۱۰ پیگیری مراجعان

#### follow_up_tasks
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| client_id | FK → clients | |
| appointment_id | FK → appointments NULL | نوبت مرتبط |
| assigned_to | FK → users NULL | مسئول پیگیری |
| task_type | VARCHAR(100) | نوع پیگیری |
| title | VARCHAR(200) | |
| description | TEXT NULL | |
| due_at | DATETIME | موعد پیگیری |
| status | VARCHAR(20) | open, waiting, completed, cancelled |
| priority | VARCHAR(20) | low, normal, high |
| created_by | FK → users | ایجادکننده |
| completed_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

**ایندکس‌ها:** `(status, due_at)`, `(assigned_to, status, due_at)`.

#### follow_up_histories
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| task_id | FK → follow_up_tasks | |
| action | VARCHAR(30) | created, contact, deferred, completed |
| channel | VARCHAR(24) NULL | call, sms, in_person, other؛ صرفاً ثبت دستی |
| outcome | VARCHAR(50) NULL | نتیجه تماس |
| summary | TEXT NULL | یادداشت اقدام؛ در Audit Log کپی نمی‌شود |
| follow_up_at | DATETIME NULL | موعد بعدی یا زمان مرتبط |
| user_id | FK → users | ثبت‌کننده اقدام |
| created_at | TIMESTAMP | بدون updated_at |

#### follow_up_reminders
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| task_id | FK → follow_up_tasks | |
| remind_at | DATETIME | زمان یادآوری |
| sent_at | TIMESTAMP NULL | |
| status | VARCHAR(20) | scheduled یا sent |
| created_at / updated_at | TIMESTAMP | |

**وضعیت پیاده‌سازی:** کارتابل، ایجاد وظیفه، تاریخچه تماس دستی، تعویق و تکمیل فراهم شده است. ارسال پیامک و زمان‌بندی خودکار تا تعیین درگاه/سیاست اطلاع‌رسانی انجام نمی‌شود.

---

### ۳.۱۱ اعلان‌ها، ممیزی و تنظیمات

#### notifications
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| user_id | FK → users NULL | گیرنده کارمند |
| client_id | FK → clients NULL | گیرنده مراجع |
| type | VARCHAR(100) | نوع اعلان |
| title | VARCHAR(200) | |
| message | TEXT | |
| data | JSON NULL | داده اضافی |
| read_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

#### notification_templates
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(100) UNIQUE | |
| channel | ENUM(sms, in_app, email) | |
| subject | VARCHAR(200) NULL | |
| body | TEXT | قالب با متغیرها |
| is_active | BOOLEAN | |
| created_at / updated_at | TIMESTAMP | |

#### notification_logs
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| template_id | FK → notification_templates NULL | |
| user_id | FK → users NULL | |
| client_id | FK → clients NULL | |
| channel | VARCHAR(50) | |
| status | ENUM(queued, sent, failed) | |
| provider_response | TEXT NULL | پاسخ سرویس‌دهنده |
| sent_at | TIMESTAMP NULL | |
| created_at / updated_at | TIMESTAMP | |

#### audit_logs
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| user_id | FK → users NULL | انجام‌دهنده |
| action | VARCHAR(100) | مثل `client.created` |
| entity_type | VARCHAR(100) | مثل `Client` |
| entity_id | BIGINT UNSIGNED NULL | |
| old_values | JSON NULL | |
| new_values | JSON NULL | |
| ip_address | VARCHAR(45) NULL | |
| created_at | TIMESTAMP | بدون updated_at |

**قاعده:** رمزها، توکن‌ها و اطلاعات احراز هویت هرگز وارد لاگ نمی‌شوند.

#### system_settings
| ستون | نوع | توضیح |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| key | VARCHAR(100) UNIQUE | |
| value | TEXT NULL | |
| created_at / updated_at | TIMESTAMP | |

**کلیدهای اولیه:** currency (واحد پول)، currency_display، clinic_name، clinic_working_hours، sms_provider، upload_max_size

---

## ۴. روابط کلیدی و قواعد یکپارچگی

| رابطه | قاعده |
|---|---|
| Client ↔ User (پنل مراجع) | یک مراجع حداکثر یک حساب کاربری دارد؛ حساب کاربری فقط به پرونده خودش دسترسی دارد |
| Appointment ↔ Client | هر نوبت به یک مراجع متعلق است؛ حذف مراجع دارای نوبت ممنوع (RESTRICT) |
| DeviceSession ↔ ClientPackage | مصرف جلسه فقط با بسته فعال و موجودی کافی؛ در Transaction |
| Invoice ↔ Payment | مجموع پرداخت‌ها نباید از مبلغ فاکتور بیشتر شود (کنترل در Service) |
| BodyAssessment ↔ Client Portal | فقط وضعیت `approved` برای مراجع قابل مشاهده است |
| NutritionPlan ↔ Client Portal | فقط وضعیت `published` برای مراجع قابل مشاهده است |
| FollowUpTask ↔ FollowUpHistory | هر تغییر وضعیت وظیفه، یک رکورد تاریخچه ایجاد می‌کند |

---

## ۵. موارد نیازمند تصمیم کارفرما (مرتبط با مدل داده)

1. فیلدهای اختصاصی پرونده مراجع (بیش از فیلدهای پایه §5.2)
2. شاخص‌های واقعی دستگاه آنالیز بدن (فیلدهای body_assessments)
3. ساختار برنامه غذایی (فرمت content در nutrition_plan_versions)
4. واحد پول و روش نمایش
5. سیاست لغو نوبت و لغو جلسات (تأثیر بر موجودی بسته)
6. سیاست انقضای بسته‌ها

جزئیات کامل در `docs/05-decisions-needed.md`.
