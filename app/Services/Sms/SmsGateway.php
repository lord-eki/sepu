<?php

namespace App\Services\Sms;

interface SmsGateway
{
    public function send(string $to, string $message): SmsResult;
}
