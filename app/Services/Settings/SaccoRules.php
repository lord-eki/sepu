<?php

namespace App\Services\Settings;

use App\Models\SystemSetting;

class SaccoRules
{
    private const DEFAULTS = [
        'activation_min_deposits' => 7500,
        'activation_min_share_capital' => 5000,
        'loan_min_share_capital' => 5000,
        'loan_min_membership_months' => 6,
        'loan_max_deduction_percent' => 67,
    ];

    private array $cache = [];

    // Returns the deposits a member must hold before activation.
    public function activationDeposits(): float
    {
        return (float) $this->value('activation_min_deposits');
    }

    // Returns the share capital a member must hold before activation.
    public function activationShareCapital(): float
    {
        return (float) $this->value('activation_min_share_capital');
    }

    // Returns the share capital a member needs before they can borrow.
    public function loanMinShareCapital(): float
    {
        return (float) $this->value('loan_min_share_capital');
    }

    // Returns the months of membership a member needs before they can borrow.
    public function loanMinMembershipMonths(): int
    {
        return (int) $this->value('loan_min_membership_months');
    }

    // Returns the share of monthly income that loan deductions may take, as a fraction such as 0.67.
    public function maxDeductionRatio(): float
    {
        return (float) $this->value('loan_max_deduction_percent') / 100;
    }

    // Returns every rule with its current value, for the settings page.
    public function all(): array
    {
        return collect(self::DEFAULTS)->map(fn ($default, $key) => $this->value($key))->all();
    }

    // Returns the amounts the sign-up screens show to members and staff.
    public function activationRequirements(): array
    {
        return [
            'deposits' => $this->activationDeposits(),
            'share_capital' => $this->activationShareCapital(),
        ];
    }

    // Reads one rule, falling back to its default when it has not been saved.
    private function value(string $key): int|float
    {
        if (! array_key_exists($key, $this->cache)) {
            $stored = SystemSetting::where('key', $key)->value('value');

            $this->cache[$key] = is_numeric($stored) ? $stored + 0 : self::DEFAULTS[$key];
        }

        return $this->cache[$key];
    }
}