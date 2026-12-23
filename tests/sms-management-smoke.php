<?php

// Isolated SQLite and fake HTTP only. No real SMS is sent.
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Role;
use App\Models\SmsMessage;
use App\Models\SmsProvider;
use App\Models\SmsRule;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Services\Sms\SmsManagement;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->detectEnvironment(fn () => 'testing');
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
set_exception_handler(function (Throwable $e): void {
    fwrite(STDERR, $e::class.': '.$e->getMessage().PHP_EOL);
    exit(1);
});
$app->instance('request', Request::create('/'));
config(['database.default'=>'sqlite', 'database.connections.sqlite.database'=>':memory:',
    'session.driver'=>'array', 'app.key'=>'base64:'.base64_encode(str_repeat('a',32)),
    'sms.json_allowed_hosts'=>['sms.test']]);

function checkSms(bool $condition, string $message): void
{
    if (! $condition) { throw new RuntimeException($message); }
}

checkSms(Artisan::call('migrate', ['--force'=>true]) === 0, 'Migration failed');
checkSms(Artisan::call('db:seed', ['--class'=>'CoreSeeder','--force'=>true]) === 0, 'Seed failed');
$admin = User::create(['name'=>'Test Admin','mobile'=>'09120000000','password'=>'test-password','is_active'=>true]);
$admin->roles()->attach(Role::where('name','admin')->firstOrFail());
$client = Client::create(['file_number'=>'ZD00000001','first_name'=>'Test','last_name'=>'Client',
    'mobile'=>'09121111111','status'=>'active','registration_date'=>today(),'created_by'=>$admin->id]);
$client->consents()->create(['consent_type'=>'sms_transactional','is_granted'=>true,'granted_at'=>now()]);
Auth::guard()->setUser($admin);
Http::fake(function ($request) {
    if ($request->method() === 'POST' && $request['text'] === 'Reject') { return Http::response([],422); }
    if ($request->method() === 'POST' && $request['text'] === 'Timeout') { throw new \Illuminate\Http\Client\ConnectionException('timeout'); }
    return $request->method() === 'POST' ? Http::response(['reference'=>'ref-1'],200)
        : Http::response(['status'=>'delivered'],200);
});
$response = $kernel->handle(Request::create('/admin/sms/providers', 'POST', [
    'name'=>'Test','identifier'=>'test','driver'=>'json','base_url'=>'https://sms.test/api',
    'sender'=>'1000','credentials'=>['token'=>'test-token'],'enabled'=>'1']));
checkSms($response->getStatusCode() === 302, 'Provider form failed: '.$response->getStatusCode());
$provider = SmsProvider::where('identifier','test')->firstOrFail();
$response = $kernel->handle(Request::create('/admin/sms/providers/'.$provider->id, 'PUT', [
    'name'=>'Updated Test','identifier'=>'test','driver'=>'json','base_url'=>'https://sms.test/api',
    'sender'=>'1000','credentials'=>[], 'enabled'=>'1']));
checkSms($response->getStatusCode() === 302 && $provider->fresh()->credentials['token'] === 'test-token', 'Credential preservation failed');
$sms = app(SmsManagement::class);
$sms->saveSettings(['enabled'=>true,'default_provider_id'=>$provider->id,'daily_limit'=>10,'bulk_limit'=>10,'segment_cost'=>1], $admin->id);
$message = $sms->enqueue($client, 'Hello {{ first_name }}', 'manual', now(), $admin->id);
checkSms($message->body === 'Hello Test', 'Template rendering failed');
checkSms($sms->processOne($message->id), 'Send claim failed');
checkSms(! $sms->processOne($message->id), 'Duplicate send allowed');
$sms->refreshReports();
checkSms($message->fresh()->status === 'delivered', 'Delivery refresh failed');
checkSms(Http::recorded()->count() === 2, 'Unexpected HTTP request count');
$rejected = $sms->enqueue($client, 'Reject', 'manual', now(), $admin->id);
$sms->processOne($rejected->id);
checkSms($rejected->fresh()->status === 'failed', 'Explicit rejection was not recorded');
$uncertain = $sms->enqueue($client, 'Timeout', 'manual', now(), $admin->id);
$sms->processOne($uncertain->id);
checkSms($uncertain->fresh()->status === 'uncertain' && ! $sms->processOne($uncertain->id), 'Ambiguous send was retried');
$requestsBeforeRevocation = Http::recorded()->count();
checkSms(! str_contains((string) $provider->getRawOriginal('credentials'), 'test-token'), 'Credentials not encrypted');
checkSms(! str_contains((string) $message->getRawOriginal('body'), 'Hello'), 'Message not encrypted');
$template = SmsTemplate::create(['name'=>'Reminder','category'=>'appointment','body'=>'{{ appointment_time }}','enabled'=>true]);
SmsRule::create(['name'=>'Reminder','event'=>'appointment_reminder','template_id'=>$template->id,'minutes_before'=>1440,'enabled'=>true]);
Appointment::create(['client_id'=>$client->id,'appointment_date'=>today()->addDay(), 'start_time'=>'16:00:00',
    'end_time'=>'17:00:00','status'=>'confirmed','created_by'=>$admin->id]);
checkSms($sms->scheduleReminders() === 1 && $sms->scheduleReminders() === 0, 'Reminder deduplication failed');
$client->consents()->where('consent_type','sms_transactional')->update(['is_granted'=>false]);
$pending = SmsMessage::whereNotNull('rule_id')->firstOrFail();
$pending->update(['scheduled_at'=>now()->subMinute()]);
$sms->processOne($pending->id);
checkSms($pending->fresh()->status === 'cancelled', 'Revoked consent not enforced');
checkSms(Http::recorded()->count() === $requestsBeforeRevocation, 'Revoked message was sent');
foreach (['','/providers','/rules','/scheduled','/templates','/compose','/history','/settings'] as $path) {
    $response = $kernel->handle(Request::create('/admin/sms'.$path, 'GET'));
    checkSms($response->getStatusCode() === 200, 'Page failed: '.$path.' '.$response->getStatusCode());
}
$outsider = User::create(['name'=>'No SMS Access','mobile'=>'09123333333','password'=>'test-password','is_active'=>true]);
Auth::guard()->setUser($outsider);
$response = $kernel->handle(Request::create('/admin/sms', 'GET'));
checkSms($response->getStatusCode() === 403, 'SMS permission was not enforced');
echo "SMS management smoke tests passed.\n";
