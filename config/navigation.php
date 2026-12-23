<?php

return [
    ['label' => 'داشبورد', 'route' => 'admin.dashboard', 'permission' => 'dashboard.view', 'icon' => 'layout-dashboard', 'group' => 'نمای کلی'],
    ['label' => 'نوبت‌ها', 'route' => 'admin.appointments.index', 'permission' => 'appointments.view', 'icon' => 'calendar-days', 'group' => 'عملیات'],
    ['label' => 'مراجعان', 'route' => 'admin.clients.index', 'permission' => 'clients.view', 'icon' => 'users-round', 'group' => 'عملیات'],
    ['label' => 'پیگیری مراجعان', 'route' => 'admin.followups.index', 'permission' => 'followups.view', 'icon' => 'refresh-cw', 'group' => 'عملیات'],
    ['label' => 'خدمات و تعرفه‌ها', 'route' => 'admin.services.index', 'permission' => 'services.manage', 'icon' => 'list-checks', 'group' => 'عملیات'],
    ['label' => 'دستگاه‌ها', 'route' => 'admin.devices.index', 'permission' => 'devices.manage', 'icon' => 'monitor', 'group' => 'عملیات'],
    ['label' => 'جلسات دستگاه', 'route' => 'admin.sessions.index', 'permission' => 'sessions.view', 'icon' => 'activity', 'group' => 'عملیات'],
    ['label' => 'تعریف بسته‌ها', 'route' => 'admin.packages.index', 'permission' => 'packages.manage', 'icon' => 'package', 'group' => 'عملیات'],
    ['label' => 'بسته‌های مراجعان', 'route' => 'admin.client-packages.index', 'permission' => 'packages.manage', 'icon' => 'package-open', 'group' => 'عملیات'],
    ['label' => 'فاکتورها', 'route' => 'admin.invoices.index', 'permission' => 'finance.view', 'icon' => 'receipt-text', 'group' => 'مالی'],
    ['label' => 'فهرست آنالیزها', 'route' => 'admin.assessments.index', 'permission' => 'assessments.view', 'icon' => 'activity', 'group' => 'تخصصی'],
    ['label' => 'ثبت آنالیز', 'route' => 'admin.assessments.create', 'permission' => 'assessments.create', 'icon' => 'plus', 'group' => 'تخصصی'],
    ['label' => 'برنامه‌های غذایی', 'route' => 'admin.nutrition-plans.index', 'permission' => 'nutrition_plans.view', 'icon' => 'utensils', 'group' => 'تخصصی'],
    ['label' => 'کاربران و کارکنان', 'route' => 'admin.users.index', 'permission' => 'users.manage', 'icon' => 'users', 'group' => 'مدیریت'],
    ['label' => 'نقش‌ها و مجوزها', 'route' => 'admin.roles.index', 'permission' => 'roles.manage', 'icon' => 'key-round', 'group' => 'مدیریت'],
    ['label' => 'تنظیمات سیستم', 'route' => 'admin.settings.edit', 'permission' => 'settings.manage', 'icon' => 'settings', 'group' => 'مدیریت'],
    ['label' => 'گزارش‌های مدیریتی', 'route' => 'admin.reports.index', 'permission' => 'reports.view', 'icon' => 'chart-column', 'group' => 'مدیریت'],
    ['label' => 'گزارش ممیزی', 'route' => 'admin.audit.index', 'permission' => 'audit.view', 'icon' => 'clipboard-list', 'group' => 'مدیریت'],
];
