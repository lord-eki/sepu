<?php

namespace App\Services\Dividends;

final class DividendDeductions
{
    // Takes tax first, then the processing fee and excise duty only as far as the dividend can cover them.
    public static function calculate(float $gross, float $taxRate, float $processingFee, float $exciseDuty): array
    {
        $tax = round($gross * $taxRate / 100, 2);
        $afterTax = max(0, round($gross - $tax, 2));
        $fee = round(min($processingFee, $afterTax), 2);
        $excise = round(min($exciseDuty, $afterTax - $fee), 2);

        return [
            'tax' => $tax,
            'processing_fee' => $fee,
            'excise_duty' => $excise,
            'net_payable' => round($afterTax - $fee - $excise, 2),
            'uncollected_deductions' => round(($processingFee - $fee) + ($exciseDuty - $excise), 2),
        ];
    }
}
