# SMS management

## Setup

1. Back up the database and application encryption key. Run `php artisan migrate --force` and `php artisan db:seed --class=CoreSeeder --force`. The seeder adds permissions and grants them to the administrator role.
2. Grant `sms.view`, `sms.send` and `sms.manage` to appropriate staff roles. All SMS pages require `sms.view`. Management includes access to message bodies and provider configuration.
3. Configure a provider in **مدیریت پیامک‌ها → درگاه‌های پیامک**. Credentials are encrypted with Laravel's `APP_KEY`. Keep the key stable and protected alongside backups.
4. Choose the default provider and enable sending in SMS settings. Configure daily and bulk limits and, if known, estimated cost per segment in toman. The module starts disabled.
5. Record the client's actual transactional or bulk consent in SMS settings. These are separate permissions. Revocation and mobile changes are checked again before sending.
6. Create appointment templates and enable reminder rules. Supported variables are `{{ first_name }}`, `{{ clinic_name }}`, `{{ appointment_date }}` and `{{ appointment_time }}`. Dates in messages use ISO Gregorian format and times use clinic local time.

## Processing

Run Laravel's scheduler every minute in production, using the application user and working directory.

```cron
* * * * * cd /path/to/zeediet && php artisan schedule:run >> /dev/null 2>&1
```

The Docker development compose file includes a `scheduler` service running `schedule:work`. The scheduler invokes `sms:process` every minute and `sms:process --reports` every ten minutes. Configure a shared cache for scheduler locks when running multiple application hosts. Monitor scheduler execution and the history page for `uncertain` messages.

The database outbox is independent of `QUEUE_CONNECTION`. A message is claimed before the provider request. A timeout or interrupted worker produces an uncertain result and is never automatically resent. Check the provider's records before recording a reconciled outcome. Accepted messages remain sent until a delivery report confirms the outcome. A provider rejection is recorded as failed when the adapter can establish rejection.

Appointment reminders are deduplicated by rule, appointment, date and start time. Cancelled or rescheduled appointments and revoked consent are checked before dispatch. Already queued message bodies are snapshots. Disabling a rule prevents its pending reminders from sending. The daily limit counts message attempts across providers, and excess messages remain queued for a later day.

## Gateways

The configured driver registry is in `config/sms.php`. Implement `ConfiguredSmsGateway` and register its class, label and credential fields to add a driver. Implement `SmsReportingGateway` for delivery and credit where supported. The legacy environment-based `SmsGateway` binding remains available for existing callers.

The MeliPayamak adapter uses the provider's [REST client examples](https://github.com/Melipayamak/melipayamak-Asp.net-Core/blob/master/RestClientAsync.cs). Delivery codes must be verified against the clinic's account and configured as a JSON object in `SMS_MELI_DELIVERY_MAP`, mapping verified values to `delivered` or `failed`. Without a mapping, reports stay unknown and can be reconciled manually. Credit is refreshed explicitly on the provider page. Verify API behavior and credit units with the provider before enabling production sending.

The JSON adapter supports an operator-managed HTTPS service. Set `SMS_JSON_ALLOWED_HOSTS` to a comma-separated list of trusted exact hostnames in the server environment. Redirects and custom ports are rejected. Restrict network egress to the intended service. The endpoint contract uses bearer authentication and the configured base URL.

| Request | Successful JSON response |
| --- | --- |
| `POST /messages` with `to`, `text`, `sender` | `{"reference":"unique-id"}` |
| `GET /messages/{reference}` | `{"status":"delivered"}` or `{"status":"failed"}` or a pending status |
| `GET /credit` | `{"credit":123.45}` |

For this contract, HTTP 422 on submission must mean the message was rejected before acceptance. Other ambiguous responses are not retried automatically.

## Operations and privacy

Message bodies and recipients are encrypted at rest. History masks recipients by default. Restrict management access, protect database backups, and configure a retention policy appropriate to the clinic before deployment. Avoid medical details in SMS templates. Cost is an estimate based on Unicode segments, and provider billing may differ. Credit is a last-checked value.

Run `php tests/sms-management-smoke.php` with PHP 8.3 and SQLite to exercise migrations, encrypted storage, fake provider calls, reminder deduplication, consent revocation and all eight pages. The test uses an in-memory database and never sends real messages.
