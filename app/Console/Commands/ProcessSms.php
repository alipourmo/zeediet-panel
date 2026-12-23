<?php
namespace App\Console\Commands;

use App\Models\SmsMessage;
use App\Services\Sms\SmsManagement;
use Illuminate\Console\Command;

class ProcessSms extends Command
{
    protected $signature = 'sms:process {--reports : Refresh delivery reports only}';
    protected $description = 'Process due SMS messages and appointment reminders';

    public function handle(SmsManagement $sms): int
    {
        if ($this->option('reports')) {
            $sms->refreshReports();
            return self::SUCCESS;
        }
        // A worker may have died after the provider accepted a request.
        SmsMessage::where('status','sending')->where('claimed_at','<',now()->subMinutes(15))
            ->update(['status'=>'uncertain','error_code'=>'worker_interrupted']);
        $sms->scheduleReminders();
        $deadline = microtime(true) + 40;
        $ids = SmsMessage::whereIn('status',['queued','scheduled'])->where('scheduled_at','<=',now())
            ->orderBy('scheduled_at')->limit(200)->pluck('id');
        foreach ($ids as $id) {
            if (microtime(true) >= $deadline) { break; }
            $sms->processOne($id);
        }
        return self::SUCCESS;
    }
}
