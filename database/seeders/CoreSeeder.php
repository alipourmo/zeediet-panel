<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'admin', 'display_name' => 'مدیر سیستم', 'description' => 'دسترسی کامل مدیریتی', 'is_system' => true],
            ['name' => 'receptionist', 'display_name' => 'منشی', 'description' => 'مدیریت پذیرش و اطلاعات پایه', 'is_system' => true],
            ['name' => 'nutritionist', 'display_name' => 'متخصص تغذیه', 'description' => 'مدیریت امور تخصصی تغذیه', 'is_system' => true],
            ['name' => 'operator', 'display_name' => 'اپراتور', 'description' => 'اجرای خدمات و ثبت جلسات', 'is_system' => true],
            ['name' => 'client', 'display_name' => 'مراجع', 'description' => 'دسترسی به حساب شخصی', 'is_system' => true],
        ];

        foreach ($roles as $attributes) {
            Role::updateOrCreate(['name' => $attributes['name']], $attributes);
        }

        $permissions = [
            'sms.view' => ['مشاهده پیامک‌ها', 'sms'],
            'sms.send' => ['ارسال و لغو پیامک', 'sms'],
            'sms.manage' => ['مدیریت پیامک و رضایت', 'sms'],
            'dashboard.view' => ['مشاهده داشبورد', 'dashboard'],
            'users.manage' => ['مدیریت کاربران', 'users'],
            'roles.manage' => ['مدیریت نقشها و مجوزها', 'roles'],
            'settings.manage' => ['مدیریت تنظیمات', 'settings'],
            'audit.view' => ['مشاهده گزارش ممیزی', 'audit'],
            'reports.view' => ['مشاهده گزارش‌های مدیریتی تجمیعی', 'reports'],
            'clients.view' => ['مشاهده پرونده مراجع', 'clients'],
            'clients.lookup' => ['جست‌وجوی محدود پرونده برای اجرای خدمت', 'clients'],
            'clients.view_sensitive' => ['مشاهده یادداشتهای حساس پرونده', 'clients'],
            'clients.create' => ['ایجاد پرونده مراجع', 'clients'],
            'clients.edit' => ['ویرایش پرونده مراجع', 'clients'],
            'clients.notes.manage' => ['ثبت یادداشت پرونده', 'clients'],
            'appointments.view' => ['مشاهده نوبتها', 'appointments'],
            'appointments.create' => ['ثبت نوبت', 'appointments'],
            'appointments.edit' => ['ویرایش و جابهجایی نوبت', 'appointments'],
            'appointments.status.manage' => ['مدیریت وضعیت نوبت', 'appointments'],
            'services.manage' => ['مدیریت خدمات و تعرفهها', 'services'],
            'devices.manage' => ['مدیریت دستگاهها', 'devices'],
            'assessments.view' => ['مشاهده آنالیز بدن', 'assessments'],
            'assessments.create' => ['ثبت آنالیز بدن', 'assessments'],
            'assessments.approve' => ['تأیید گزارش آنالیز', 'assessments'],
            'followups.view' => ['مشاهده کارتابل پیگیری', 'followups'],
            'followups.manage' => ['مدیریت وظایف پیگیری', 'followups'],
            'nutrition_plans.view' => ['مشاهده برنامه‌های غذایی', 'nutrition_plans'],
            'nutrition_plans.manage' => ['ثبت و نسخه‌بندی برنامه غذایی', 'nutrition_plans'],
            'nutrition_plans.publish' => ['انتشار برنامه غذایی', 'nutrition_plans'],
            'packages.manage' => ['مدیریت بسته‌های خدماتی و ثبت برای مراجع', 'packages'],
            'sessions.view' => ['مشاهده جلسات دستگاه', 'sessions'],
            'sessions.manage' => ['ثبت و مدیریت جلسات دستگاه', 'sessions'],
            'finance.view' => ['مشاهده فاکتورها و پرداخت‌ها', 'finance'],
            'finance.manage' => ['مدیریت پیش‌نویس فاکتور', 'finance'],
            'payments.manage' => ['ثبت پرداخت و بازپرداخت', 'finance'],
        ];

        foreach ($permissions as $name => [$label, $module]) {
            Permission::updateOrCreate(['name' => $name], ['display_name' => $label, 'module' => $module]);
        }

        $admin = Role::where('name', 'admin')->firstOrFail();
        $admin->permissions()->sync(Permission::query()->pluck('permissions.id')->all());

        $rolePermissions = [
            'receptionist' => ['dashboard.view', 'clients.view', 'clients.create', 'clients.edit', 'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.status.manage', 'followups.view', 'followups.manage', 'sessions.view'],
            'nutritionist' => ['dashboard.view', 'clients.view', 'clients.view_sensitive', 'clients.notes.manage', 'appointments.view', 'appointments.status.manage', 'assessments.view', 'assessments.create', 'assessments.approve', 'followups.view', 'followups.manage', 'nutrition_plans.view', 'nutrition_plans.manage', 'nutrition_plans.publish', 'sessions.view', 'sessions.manage'],
            'operator' => ['dashboard.view', 'clients.lookup', 'appointments.view', 'appointments.status.manage', 'assessments.create', 'sessions.view', 'sessions.manage'],
        ];
        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->firstOrFail();
            if (! $role->permissions()->exists()) {
                $role->permissions()->sync(Permission::whereIn('name', $permissionNames)->pluck('id')->all());
            }
        }
        foreach (['receptionist', 'nutritionist'] as $roleName) {
            Role::where('name', $roleName)->firstOrFail()->permissions()
                ->syncWithoutDetaching(Permission::whereIn('name', ['followups.view', 'followups.manage'])->pluck('id')->all());
        }
        Role::where('name', 'nutritionist')->firstOrFail()->permissions()
            ->syncWithoutDetaching(Permission::whereIn('name', ['nutrition_plans.view', 'nutrition_plans.manage', 'nutrition_plans.publish'])->pluck('id')->all());
        foreach (['receptionist', 'nutritionist', 'operator'] as $roleName) {
            Role::where('name', $roleName)->firstOrFail()->permissions()
                ->syncWithoutDetaching(Permission::where('name', 'sessions.view')->pluck('id')->all());
        }
        foreach (['nutritionist', 'operator'] as $roleName) {
            Role::where('name', $roleName)->firstOrFail()->permissions()
                ->syncWithoutDetaching(Permission::where('name', 'sessions.manage')->pluck('id')->all());
        }

        foreach ([
            ['key' => 'clinic_name', 'value' => 'کلینیک تغذیه ZeeDiet', 'value_type' => 'string', 'group' => 'clinic', 'is_public' => true],
            ['key' => 'currency', 'value' => 'TOMAN', 'value_type' => 'string', 'group' => 'finance', 'is_public' => false],
        ] as $setting) {
            SystemSetting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
