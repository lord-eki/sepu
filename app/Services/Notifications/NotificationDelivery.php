<?php

namespace App\Services\Notifications;

use App\Exceptions\DeliveryFailed;
use App\Models\Notification;
use App\Services\EmailService;
use App\Services\Sms\SmsGateway;
use App\Support\PhoneNumber;
use Throwable;

class NotificationDelivery
{
    public function __construct(
        private SmsGateway $sms,
        private EmailService $email,
    ) {}

    public function deliver(Notification $notification): string
    {
        if (in_array($notification->status, ['sent', 'delivered'], true)) {
            return $notification->status;
        }

        return match ($notification->channel) {
            'sms' => $this->deliverSms($notification),
            'email' => $this->deliverEmail($notification),
            default => $this->record($notification, 'sent'),
        };
    }

    private function deliverSms(Notification $notification): string
    {
        $phone = PhoneNumber::normalise($notification->user?->phone);

        if (! $phone) {
            return $this->record($notification, 'failed', 'The user has no valid phone number.');
        }

        $result = $this->sms->send($phone, $notification->message);

        if ($result->status === 'failed' && $result->retryable) {
            throw new DeliveryFailed($result->error);
        }

        return $this->record($notification, $result->status, $result->error, $result->reference);
    }

    private function deliverEmail(Notification $notification): string
    {
        $address = $notification->user?->email;

        if (! $address) {
            return $this->record($notification, 'failed', 'The user has no email address.');
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return $this->record($notification, 'skipped', 'No mail server is configured.');
        }

        try {
            $this->email->send($address, $notification->title, $notification->message);
        } catch (Throwable $e) {
            throw new DeliveryFailed('The mail server did not accept the message.', 0, $e);
        }

        return $this->record($notification, 'sent');
    }

    private function record(Notification $notification, string $status, ?string $error = null, ?string $reference = null): string
    {
        $notification->update([
            'status' => $status,
            'sent_at' => $status === 'sent' ? now() : null,
            'metadata' => array_merge($notification->metadata ?? [], array_filter([
                'error' => $error,
                'provider_reference' => $reference,
            ])),
        ]);

        return $status;
    }
}
