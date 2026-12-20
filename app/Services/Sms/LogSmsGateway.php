<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): SmsResult
    {
        Log::info('SMS not sent: no SMS gateway is configured.', ['to' => $to, 'message' => $message]);

        return SmsResult::skipped('No SMS gateway is configured.');
    }
}
