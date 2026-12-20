<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AfricasTalkingGateway implements SmsGateway
{
    private const LIVE_URL = 'https://api.africastalking.com/version1/messaging';

    private const SANDBOX_URL = 'https://api.sandbox.africastalking.com/version1/messaging';

    private const ACCEPTED_CODES = [100, 101, 102];

    public function send(string $to, string $message): SmsResult
    {
        $username = config('sms.africastalking.username');
        $apiKey = config('sms.africastalking.api_key');

        if (! $username || ! $apiKey) {
            return SmsResult::skipped("Africa's Talking credentials are not configured.");
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['apiKey' => $apiKey, 'Accept' => 'application/json'])
                ->timeout(15)
                ->post($this->endpoint(), array_filter([
                    'username' => $username,
                    'to' => $to,
                    'message' => $message,
                    'from' => config('sms.africastalking.sender_id'),
                ]));
        } catch (ConnectionException) {
            return SmsResult::failed("Could not reach Africa's Talking.", true);
        }

        if ($response->serverError()) {
            return SmsResult::failed("Africa's Talking is unavailable (HTTP {$response->status()}).", true);
        }

        if (! $response->successful()) {
            return SmsResult::failed("Africa's Talking refused the request (HTTP {$response->status()}).");
        }

        $recipient = $response->json('SMSMessageData.Recipients.0');

        if (in_array((int) ($recipient['statusCode'] ?? 0), self::ACCEPTED_CODES, true)) {
            return SmsResult::sent($recipient['messageId'] ?? null);
        }

        return SmsResult::failed($recipient['status'] ?? "Africa's Talking gave no delivery status.");
    }

    private function endpoint(): string
    {
        return config('sms.africastalking.sandbox') ? self::SANDBOX_URL : self::LIVE_URL;
    }
}
