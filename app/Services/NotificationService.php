<?php

namespace App\Services;

use App\Jobs\SendNotificationJob;
use App\Models\Notification;

class NotificationService
{
    public function create($userId, $title, $message, $type = 'general', $channel = 'system', $metadata = []): Notification
    {
        $inApp = $channel === 'system';

        $notification = Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'channel' => $channel,
            'status' => $inApp ? 'sent' : 'pending',
            'is_read' => false,
            'sent_at' => $inApp ? now() : null,
            'metadata' => $metadata,
        ]);

        if (! $inApp) {
            SendNotificationJob::dispatch($notification->id);
        }

        return $notification;
    }
}
