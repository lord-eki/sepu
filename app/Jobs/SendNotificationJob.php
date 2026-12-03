<?php

namespace App\Jobs;

use App\Exceptions\DeliveryFailed;
use App\Models\Notification;
use App\Services\Notifications\NotificationDelivery;
use App\Support\ErrorMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;


    public function __construct(public int $notificationId) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(NotificationDelivery $delivery): void
    {
        $notification = Notification::find($this->notificationId);

        if ($notification) {
            $delivery->deliver($notification);
        }
    }

    public function failed(Throwable $exception): void
    {
        $notification = Notification::find($this->notificationId);

        $notification?->update([
            'status' => 'failed',
            'metadata' => array_merge($notification->metadata ?? [], [
                'error' => $exception instanceof DeliveryFailed ? $exception->getMessage() : ErrorMessage::from($exception),
            ]),
        ]);
    }
}