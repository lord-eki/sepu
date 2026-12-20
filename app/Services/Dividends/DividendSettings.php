<?php

namespace App\Services\Dividends;

use App\Models\DividendSetting;
use DomainException;

class DividendSettings
{
    private const REQUIRED = ['share_dividend_rate', 'deposit_interest_rate', 'tax_rate', 'processing_fee', 'excise_duty'];

    // Loads the dividend settings and refuses to continue when a required one is missing.
    public function load(): array
    {
        $rows = DividendSetting::pluck('value', 'key')->toArray();

        foreach (self::REQUIRED as $key) {
            if (! array_key_exists($key, $rows)) {
                throw new DomainException("Dividend setting '{$key}' is not configured. Set it under the dividend settings first.");
            }
        }

        return [
            'share_dividend_rate' => (float) $rows['share_dividend_rate'],
            'deposit_interest_rate' => (float) $rows['deposit_interest_rate'],
            'tax_rate' => (float) $rows['tax_rate'],
            'processing_fee' => (float) $rows['processing_fee'],
            'excise_duty' => (float) $rows['excise_duty'],
            'statutory_reserve_percent' => (float) ($rows['statutory_reserve_percent'] ?? 0),
        ];
    }
}
