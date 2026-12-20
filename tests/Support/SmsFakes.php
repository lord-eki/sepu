<?php

namespace Tests\Support;

final class SmsFakes
{
    public static function africasTalking(int $code, string $status, ?string $messageId = null): array
    {
        return [
            'SMSMessageData' => [
                'Message' => 'Sent to 1/1',
                'Recipients' => [['statusCode' => $code, 'number' => '+254712345678', 'status' => $status, 'messageId' => $messageId]],
            ],
        ];
    }
}
