<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BodyAssessmentController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientCsvController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\FollowUpController;
use App\Http\Controllers\Admin\NutritionPlanController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PackageTransactionController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\ClientPackageController;
use App\Http\Controllers\Admin\DeviceSessionController;
use App\Http\Controllers\Admin\DeviceSessionMeasurementController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceCategoryController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Client\ClientPortalController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');

    Route::middleware('account.ready')->prefix('portal')->name('client.portal.')->group(function (): void {
        Route::get('/', [ClientPortalController::class, 'index'])->name('dashboard');
        Route::get('/assessments/{assessment}', [ClientPortalController::class, 'assessment'])->name('assessments.show');
        Route::get('/plans/{plan}', [ClientPortalController::class, 'plan'])->name('plans.show');
        Route::get('/invoices/{invoice}', [ClientPortalController::class, 'invoice'])->name('invoices.show');
    });

    Route::middleware('account.ready')->prefix('admin')->name('admin.')->group(function (): void {
        require __DIR__.'/sms.php';
        Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

        Route::middleware('permission:users.manage')->group(function (): void {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
            Route::post('/users/{user}/password-reset', [UserController::class, 'resetPassword'])->name('users.password-reset');
        });

        Route::middleware('permission:roles.manage')->group(function (): void {
            Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
            Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
            Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
            Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
            Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        Route::get('/clients/search', [ClientController::class, 'search'])->name('clients.search');
        Route::middleware('permission:clients.view')->group(function (): void {
            Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
            Route::get('/clients/export', [ClientCsvController::class, 'export'])->name('clients.export');
            Route::get('/clients/{client}', [ClientController::class, 'show'])->whereNumber('client')->name('clients.show');
        });
        Route::middleware('permission:clients.create')->group(function (): void {
            Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
            Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
            Route::get('/clients/import', [ClientCsvController::class, 'form'])->name('clients.import');
            Route::get('/clients/import/template', [ClientCsvController::class, 'template'])->name('clients.import.template');
            Route::post('/clients/import', [ClientCsvController::class, 'import'])->name('clients.import.store');
        });
        Route::middleware('permission:clients.edit')->group(function (): void {
            Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
            Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
            Route::post('/clients/{client}/portal-account', [ClientController::class, 'createPortalAccount'])->name('clients.portal-account');
        });
        Route::post('/clients/{client}/documents', [\App\Http\Controllers\Admin\ClientDocumentController::class, 'store'])
            ->middleware(['permission:clients.view', 'permission:clients.edit', 'permission:clients.view_sensitive'])->name('clients.documents.store');
        Route::get('/clients/{client}/documents/{document}', [\App\Http\Controllers\Admin\ClientDocumentController::class, 'download'])
            ->middleware(['permission:clients.view', 'permission:clients.view_sensitive'])->name('clients.documents.download');
        Route::post('/clients/{client}/notes', [ClientController::class, 'storeNote'])
            ->middleware('permission:clients.notes.manage')->name('clients.notes.store');

        Route::get('/appointments', [AppointmentController::class, 'index'])
            ->middleware('permission:appointments.view')->name('appointments.index');
        Route::get('/appointments/calendar', [AppointmentController::class, 'calendar'])
            ->middleware('permission:appointments.view')->name('appointments.calendar');
        Route::get('/appointments/create', [AppointmentController::class, 'create'])
            ->middleware('permission:appointments.create')->name('appointments.create');
        Route::post('/appointments', [AppointmentController::class, 'store'])
            ->middleware('permission:appointments.create')->name('appointments.store');
        Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])
            ->middleware('permission:appointments.view')->name('appointments.show');
        Route::get('/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])
            ->middleware('permission:appointments.edit')->name('appointments.edit');
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])
            ->middleware('permission:appointments.edit')->name('appointments.update');
        Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])
            ->middleware('permission:appointments.status.manage')->name('appointments.status');

        Route::middleware('permission:services.manage')->group(function (): void {
            Route::get('/service-categories', [ServiceCategoryController::class, 'index'])->name('service-categories.index');
            Route::post('/service-categories', [ServiceCategoryController::class, 'store'])->name('service-categories.store');
            Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
            Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
            Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
            Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
            Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
            Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
            Route::patch('/services/{service}/status', [ServiceController::class, 'toggleStatus'])->name('services.status');
        });

        Route::middleware('permission:devices.manage')->group(function (): void {
            Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
            Route::get('/devices/create', [DeviceController::class, 'create'])->name('devices.create');
            Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
            Route::get('/devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
            Route::put('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
            Route::patch('/devices/{device}/status', [DeviceController::class, 'toggleStatus'])->name('devices.status');
        });

        Route::middleware('permission:packages.manage')->group(function (): void {
            Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
            Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create');
            Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
            Route::get('/packages/{package}', [PackageController::class, 'show'])->name('packages.show');
            Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
            Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
            Route::patch('/packages/{package}/status', [PackageController::class, 'toggleStatus'])->name('packages.status');
            Route::get('/client-packages', [ClientPackageController::class, 'index'])->name('client-packages.index');
            Route::get('/client-packages/create', [ClientPackageController::class, 'create'])->name('client-packages.create');
            Route::post('/client-packages', [ClientPackageController::class, 'store'])->name('client-packages.store');
            Route::get('/client-packages/{clientPackage}', [ClientPackageController::class, 'show'])->name('client-packages.show');
            Route::post('/client-packages/{clientPackage}/cancel', [PackageTransactionController::class, 'cancelClientPackage'])->name('client-packages.cancel');
            Route::get('/client-packages/{clientPackage}/sessions/create', [DeviceSessionController::class, 'createForPackage'])->middleware('permission:sessions.manage')->name('client-packages.sessions.create');
            Route::post('/client-packages/{clientPackage}/sessions', [DeviceSessionController::class, 'storeForPackage'])->middleware('permission:sessions.manage')->name('client-packages.sessions.store');
        });

        Route::post('/sessions/{session}/credit-decision', [PackageTransactionController::class, 'resolveSession'])
            ->middleware(['permission:sessions.view', 'permission:packages.manage'])->name('sessions.credit-decision');

        Route::middleware('permission:sessions.view')->group(function (): void {
            Route::get('/sessions', [DeviceSessionController::class, 'index'])->name('sessions.index');
            Route::get('/sessions/create', [DeviceSessionController::class, 'create'])->middleware('permission:sessions.manage')->name('sessions.create');
            Route::get('/sessions/{session}', [DeviceSessionController::class, 'show'])->name('sessions.show');
            Route::post('/sessions/{session}/measurements', [DeviceSessionMeasurementController::class, 'store'])->middleware('permission:sessions.manage')->name('sessions.measurements.store');
            Route::post('/sessions', [DeviceSessionController::class, 'store'])->middleware('permission:sessions.manage')->name('sessions.store');
            Route::post('/sessions/{session}/complete', [DeviceSessionController::class, 'complete'])->middleware('permission:sessions.manage')->name('sessions.complete');
            Route::post('/sessions/{session}/close', [DeviceSessionController::class, 'close'])->middleware('permission:sessions.manage')->name('sessions.close');
        });

        Route::middleware('permission:finance.view')->group(function (): void {
            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/create', [InvoiceController::class, 'create'])->middleware('permission:finance.manage')->name('invoices.create');
            Route::post('/invoices', [InvoiceController::class, 'store'])->middleware('permission:finance.manage')->name('invoices.store');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->middleware('permission:finance.manage')->name('invoices.edit');
            Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->middleware('permission:finance.manage')->name('invoices.update');
            Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->middleware('permission:finance.manage')->name('invoices.issue');
            Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->middleware('permission:finance.manage')->name('invoices.cancel');
            Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->middleware('permission:payments.manage')->name('invoices.payments.store');
            Route::post('/payments/{payment}/status', [InvoiceController::class, 'resolvePayment'])->middleware('permission:payments.manage')->name('payments.status');
            Route::post('/payments/{payment}/refunds', [InvoiceController::class, 'refund'])->middleware('permission:payments.manage')->name('payments.refunds.store');
        });

        Route::middleware('permission:nutrition_plans.view')->group(function (): void {
            Route::get('/nutrition-plans', [NutritionPlanController::class, 'index'])->name('nutrition-plans.index');
            Route::get('/nutrition-plans/create', [NutritionPlanController::class, 'create'])->middleware('permission:nutrition_plans.manage')->name('nutrition-plans.create');
            Route::post('/nutrition-plans', [NutritionPlanController::class, 'store'])->middleware('permission:nutrition_plans.manage')->name('nutrition-plans.store');
            Route::get('/nutrition-plans/{plan}', [NutritionPlanController::class, 'show'])->name('nutrition-plans.show');
            Route::post('/nutrition-plans/{plan}/versions', [NutritionPlanController::class, 'addVersion'])->middleware('permission:nutrition_plans.manage')->name('nutrition-plans.versions.store');
            Route::post('/nutrition-plans/{plan}/publish', [NutritionPlanController::class, 'publish'])->middleware('permission:nutrition_plans.publish')->name('nutrition-plans.publish');
        });

        Route::middleware('permission:followups.view')->group(function (): void {
            Route::get('/followups', [FollowUpController::class, 'index'])->name('followups.index');
            Route::get('/followups/create', [FollowUpController::class, 'create'])->middleware('permission:followups.manage')->name('followups.create');
            Route::post('/followups', [FollowUpController::class, 'store'])->middleware('permission:followups.manage')->name('followups.store');
            Route::get('/followups/{followup}', [FollowUpController::class, 'show'])->name('followups.show');
            Route::post('/followups/{followup}/contact', [FollowUpController::class, 'contact'])->middleware('permission:followups.manage')->name('followups.contact');
            Route::post('/followups/{followup}/defer', [FollowUpController::class, 'defer'])->middleware('permission:followups.manage')->name('followups.defer');
            Route::post('/followups/{followup}/complete', [FollowUpController::class, 'complete'])->middleware('permission:followups.manage')->name('followups.complete');
        });

        Route::get('/assessments', [BodyAssessmentController::class, 'index'])
            ->middleware('permission:assessments.view')->name('assessments.index');
        Route::get('/assessments/create', [BodyAssessmentController::class, 'create'])
            ->middleware('permission:assessments.create')->name('assessments.create');
        Route::post('/assessments/pdf-preview', [BodyAssessmentController::class, 'previewPdf'])
            ->middleware('permission:assessments.create')->name('assessments.pdf-preview');
        Route::post('/assessments', [BodyAssessmentController::class, 'store'])
            ->middleware('permission:assessments.create')->name('assessments.store');
        Route::get('/assessments/{assessment}', [BodyAssessmentController::class, 'show'])
            ->name('assessments.show');
        Route::post('/assessments/{assessment}/review', [BodyAssessmentController::class, 'review'])
            ->middleware('permission:assessments.approve')->name('assessments.review');

        Route::middleware('permission:settings.manage')->group(function (): void {
            Route::get('/settings', [SystemSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
        });

        Route::get('/reports', [ReportsController::class, 'index'])
            ->middleware('permission:reports.view')->name('reports.index');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')->name('audit.index');
    });
});
