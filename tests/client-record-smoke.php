<?php

// Run with PHP 8.3. All database operations use an in-memory SQLite database.
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->detectEnvironment(fn () => 'testing');
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
set_exception_handler(function (Throwable $exception): void {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);
    exit(1);
});
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'session.driver' => 'array',
    'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
]);

function checkResult(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

checkResult(Artisan::call('migrate', ['--force' => true]) === 0, 'Migration failed');
checkResult(Artisan::call('db:seed', ['--class' => 'CoreSeeder', '--force' => true]) === 0, 'Seed failed');
$user = User::create(['name' => 'Test Admin', 'mobile' => '09120000000', 'password' => 'test-password', 'is_active' => true]);
$user->roles()->attach(Role::where('name', 'admin')->firstOrFail());
$client = Client::create([
    'file_number' => 'ZD00000001', 'first_name' => 'Test', 'last_name' => 'Client',
    'mobile' => '09121111111', 'status' => 'active', 'registration_date' => today(),
    'created_by' => $user->id, 'city' => 'Tehran', 'marital_status' => 'single',
]);
$other = Client::create([
    'file_number' => 'ZD00000002', 'first_name' => 'Other', 'last_name' => 'Client',
    'mobile' => '09122222222', 'status' => 'active', 'registration_date' => today(), 'created_by' => $user->id,
]);
$app->instance('request', Request::create('/'));
Auth::guard()->setUser($user);
Vite::useHotFile(storage_path('framework/testing/nonexistent-vite-hot'));
foreach (['specs', 'info', 'appointments', 'history', 'assessments', 'labs', 'documents', 'plans', 'invoices'] as $tab) {
    $request = Request::create('/admin/clients/'.$client->id.'?tab='.$tab, 'GET');
    $response = $kernel->handle($request);
    checkResult($response->getStatusCode() === 200, 'Tab '.$tab.' returned '.$response->getStatusCode());
    checkResult(str_contains($response->getContent(), 'record-tabs'), 'Missing navigation on '.$tab);
    if ($tab === 'specs' && getenv('CLIENT_RECORD_SNAPSHOT')) {
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/s', '', $response->getContent());
        $base = 'file:///'.str_replace('\\', '/', public_path());
        $html = preg_replace('~(?:https?://[^/"]+)?/(build|images)/~', $base.'/$1/', $html);
        file_put_contents($directory.'/client-record-preview.html', $html);
    }
    $kernel->terminate($request, $response);
}
$request = Request::create('/admin/clients/'.$client->id, 'PUT', [
    'first_name' => 'Test', 'last_name' => 'Client', 'mobile' => '09121111111',
    'status' => 'active', 'email' => 'test@example.com', 'city' => 'Tehran', 'marital_status' => 'married',
]);
$response = $kernel->handle($request);
checkResult($response->getStatusCode() === 302, 'Profile update failed');
checkResult($client->fresh()->email === 'test@example.com' && $client->fresh()->marital_status === 'married', 'Profile fields were not saved');
foreach (['/admin/clients/'.$client->id.'/edit', '/admin/services/create'] as $url) {
    $response = $kernel->handle(Request::create($url, 'GET'));
    checkResult($response->getStatusCode() === 200, 'Editor failed: '.$url);
}
Storage::fake('local');
$file = UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\nTest report");
$request = Request::create('/admin/clients/'.$client->id.'/documents', 'POST', ['category' => 'lab'], [], ['file' => $file]);
$response = $kernel->handle($request);
checkResult($response->getStatusCode() === 302, 'Upload returned '.$response->getStatusCode());
$document = $client->documents()->firstOrFail();
checkResult(Storage::disk('local')->exists($document->path), 'Private file missing');
$request = Request::create('/admin/clients/'.$client->id.'/documents/'.$document->id, 'GET');
$response = $kernel->handle($request);
checkResult($response->getStatusCode() === 200, 'Download failed');
$request = Request::create('/admin/clients/'.$other->id.'/documents/'.$document->id, 'GET');
$response = $kernel->handle($request);
checkResult($response->getStatusCode() === 404, 'Cross-client download must be denied');
$limitedRole = Role::create(['name' => 'limited-test', 'display_name' => 'Limited test']);
$limitedRole->permissions()->attach(\App\Models\Permission::where('name', 'clients.view')->firstOrFail());
$limitedUser = User::create(['name' => 'Limited', 'mobile' => '09123333333', 'password' => 'test-password', 'is_active' => true]);
$limitedUser->roles()->attach($limitedRole);
Auth::guard()->setUser($limitedUser);
$response = $kernel->handle(Request::create('/admin/clients/'.$client->id.'/documents/'.$document->id, 'GET'));
checkResult($response->getStatusCode() === 403, 'Sensitive document must require permission');
Auth::guard()->setUser($user);
$service = \App\Models\Service::create(['name' => 'Test service', 'is_active' => true]);
foreach (['/admin/packages', '/admin/packages/create', '/admin/client-packages/create'] as $url) {
    $response = $kernel->handle(Request::create($url, 'GET'));
    checkResult($response->getStatusCode() === 200, 'Package page failed: '.$url);
}
$packageData = [
    'name' => 'Test package', 'total_sessions' => 5, 'price' => '150000.00',
    'service_ids' => [$service->id], 'description' => 'Test description',
];
$response = $kernel->handle(Request::create('/admin/packages', 'POST', $packageData));
checkResult($response->getStatusCode() === 302, 'Package creation failed');
$package = \App\Models\Package::where('name', 'Test package')->firstOrFail();
checkResult($package->services()->whereKey($service->id)->exists(), 'Service selection was not saved');
$packageData['total_sessions'] = 6;
$response = $kernel->handle(Request::create('/admin/packages/'.$package->id, 'PUT', $packageData));
checkResult($response->getStatusCode() === 302 && $package->fresh()->total_sessions === 6, 'Package update failed');
$response = $kernel->handle(Request::create('/admin/client-packages', 'POST', [
    'client_id' => $client->id, 'package_id' => $package->id, 'purchase_date' => today()->format('Y-m-d'),
]));
checkResult($response->getStatusCode() === 302, 'Package assignment failed');
checkResult($package->clientPackages()->count() === 1, 'Assignment was not persisted');
foreach (['/admin/packages/'.$package->id, '/admin/packages?q=Test&status=all', '/admin/client-packages'] as $url) {
    $response = $kernel->handle(Request::create($url, 'GET'));
    checkResult($response->getStatusCode() === 200, 'Package display failed: '.$url);
}
$response = $kernel->handle(Request::create('/admin/packages/'.$package->id, 'PUT', $packageData));
checkResult($response->getStatusCode() === 422, 'Assigned package must remain locked');
$response = $kernel->handle(Request::create('/admin/packages/'.$package->id.'/status', 'PATCH'));
checkResult($response->getStatusCode() === 302 && ! $package->fresh()->is_active, 'Package status change failed');
$response = $kernel->handle(Request::create('/admin/services/'.$service->id.'/edit', 'GET'));
checkResult($response->getStatusCode() === 200 && str_contains($response->getContent(), 'حذف خدمت'), 'Delete control missing');
$response = $kernel->handle(Request::create('/admin/services/'.$service->id, 'DELETE'));
checkResult($response->getStatusCode() === 302 && $service->fresh() !== null, 'Referenced service must remain');
$unused = \App\Models\Service::create(['name' => 'Unused test service', 'is_active' => true]);
$unused->prices()->create(['price' => '100.00', 'effective_from' => today(), 'created_by' => $user->id]);
$response = $kernel->handle(Request::create('/admin/services/'.$unused->id, 'DELETE'));
checkResult($response->getStatusCode() === 302 && ! \App\Models\Service::whereKey($unused->id)->exists(), 'Unused service was not deleted');
checkResult(\App\Models\AuditLog::where('action', 'services.deleted')->where('auditable_id', $unused->id)->exists(), 'Deletion audit missing');
Schema::drop('client_documents');
foreach (['specs', 'documents', 'labs'] as $tab) {
    $request = Request::create('/admin/clients/'.$client->id.'?tab='.$tab, 'GET');
    $response = $kernel->handle($request);
    checkResult($response->getStatusCode() === 200, 'Pending migration fallback failed for '.$tab);
}
echo "Client records, packages and service deletion checks passed.\n";
