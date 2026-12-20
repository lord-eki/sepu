<?php

namespace App\Support;

final class PhoneNumber
{
    public static function normalise(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        $code = (string) config('sms.default_country_code', '254');

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, $code)) {
            $local = substr($digits, strlen($code));
        } elseif (str_starts_with($digits, '0')) {
            $local = substr($digits, 1);
        } else {
            $local = $digits;
        }

        return preg_match('/^[71]\d{8}$/', $local) ? "+{$code}{$local}" : null;
    }
}
