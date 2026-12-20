<?php

namespace App\Services\Sms;

final class SmsResult
{
    private function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,
        public readonly ?string $error = null,
        public readonly bool $retryable = false,
    ) {}

    public static function sent(?string $reference = null): self
    {
        return new self('sent', $reference);
    }

    public static function skipped(string $reason): self
    {
        return new self('skipped', null, $reason);
    }

    public static function failed(string $error, bool $retryable = false): self
    {
        return new self('failed', null, $error, $retryable);
    }
}
