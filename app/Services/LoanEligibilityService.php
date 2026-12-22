<?php

namespace App\Services;

use App\Models\LoanProduct;
use App\Models\Member;
use App\Services\Loans\LoanCalculatorService;
use App\Services\Settings\SaccoRules;
use Carbon\Carbon;

class LoanEligibilityService
{
    // Returns the share capital a member needs before they can borrow.
    private function minimumShareCapital(): float
    {
        return app(SaccoRules::class)->loanMinShareCapital();
    }

    // Returns the months of membership a member needs before they can borrow.
    private function minimumMembershipMonths(): int
    {
        return app(SaccoRules::class)->loanMinMembershipMonths();
    }

    // Returns the share of monthly income that loan deductions may take.
    private function maxDeductionRatio(): float
    {
        return app(SaccoRules::class)->maxDeductionRatio();
    }

    public function checkEligibility(Member $member, LoanProduct $loanProduct, float $requestedAmount, ?int $excludeLoanId = null): array
    {
        $checks = [
            'is_active_member' => $this->isActiveMember($member),
            'has_regular_deposits' => $this->hasRegularDeposits($member),
            'meets_share_capital' => $this->meetsShareCapitalRequirement($member),
            'meets_membership_duration' => $this->meetsMembershipDuration($member),
            'has_income_source' => $this->hasIncomeSource($member),
            'has_good_credit_history' => $this->hasGoodCreditHistory($member),
            'deductions_within_limit' => $this->deductionsWithinLimit($member, $requestedAmount, $loanProduct, $excludeLoanId),
        ];

        $eligible = ! in_array(false, $checks, true);

        return [
            'eligible' => $eligible,
            'checks' => $checks,
            'messages' => $this->getEligibilityMessages($checks),
            'requirements' => $this->getRequirements($member, $loanProduct),
        ];
    }

    /**
     * Check if member is active
     */
    private function isActiveMember(Member $member): bool
    {
        return $member->membership_status === 'active' &&
            $member->user->is_active === true;
    }

    /**
     * Check if member has regular deposits/contributions
     */
    private function hasRegularDeposits(Member $member): bool
    {
        $savingsAccount = $member->accounts()
            ->where('account_type', 'share_deposits')
            ->first();

        if (! $savingsAccount) {
            return false;
        }

        $recentDeposits = $savingsAccount->transactions()
            ->where('transaction_type', 'deposit')
            ->where('created_at', '>=', Carbon::now()->subMonths(3))
            ->count();

        return $recentDeposits >= 2;
    }

    /**
     * Check if member meets minimum share capital requirement
     */
    private function meetsShareCapitalRequirement(Member $member): bool
    {
        $sharesAccount = $member->accounts()
            ->where('account_type', 'share_capital')
            ->first();

        if (! $sharesAccount) {
            return false;
        }

        return $sharesAccount->balance >= $this->minimumShareCapital();
    }

    /**
     * Check if member has been a member for at least 6 months
     */
    private function meetsMembershipDuration(Member $member): bool
    {
        if (! $member->membership_date) {
            return false;
        }

        $membershipMonths = Carbon::parse($member->membership_date)
            ->diffInMonths(Carbon::now());

        return $membershipMonths >= $this->minimumMembershipMonths();
    }

    /**
     * Check if member has a regular source of income
     */
    private function hasIncomeSource(Member $member): bool
    {
        return ! empty($member->occupation) &&
            ! empty($member->employer) &&
            $member->monthly_income > 0;
    }

    /**
     * Check if member has good credit history (no adverse CRB listing)
     */
    private function hasGoodCreditHistory(Member $member): bool
    {
        $badLoans = $member->loans()
            ->whereIn('status', ['defaulted', 'written_off'])
            ->exists();

        if ($badLoans) {
            return false;
        }

        $loansInArrears = $member->loans()
            ->where('status', 'active')
            ->where('days_in_arrears', '>', 90)
            ->exists();

        return ! $loansInArrears;
    }

    /**
     * Check if total deductions don't exceed 2/3 of gross salary
     */
    private function deductionsWithinLimit(Member $member, float $requestedAmount, LoanProduct $loanProduct, ?int $excludeLoanId = null): bool
    {
        if ($member->monthly_income <= 0) {
            return false;
        }

        $proposedRepayment = $this->calculateMonthlyRepayment(
            $requestedAmount,
            $loanProduct->interest_rate,
            $loanProduct->max_term_months
        );

        $existingLoansRepayment = $member->loans()
            ->where('status', 'active')
            ->when($excludeLoanId, fn($query) => $query->where('id', '!=', $excludeLoanId))
            ->sum('monthly_repayment');

        $totalDeductions = $existingLoansRepayment + $proposedRepayment;

        $maxAllowedDeduction = $member->monthly_income * $this->maxDeductionRatio();

        return $totalDeductions <= $maxAllowedDeduction;
    }

    /**
     * Get eligibility messages
     */
    private function getEligibilityMessages(array $checks, ?Member $member = null, ?LoanProduct $loanProduct = null, float $requestedAmount = 0): array
    {
        $messages = [];

        if (! $checks['is_active_member']) {
            $messages[] = 'Member account is inactive. Please activate the account to proceed.';
        }

        if (! $checks['has_regular_deposits']) {
            $messages[] = 'No consistent deposits detected. At least 2 contributions in the last 3 months are required.';
        }

        if (! $checks['meets_share_capital']) {
            $sharesAccount = $member?->accounts()
                ->where('account_type', 'share_capital')
                ->first();

            $current = $sharesAccount?->balance ?? 0;

            $messages[] = 'Insufficient share capital. Current: KES '
                . number_format($current)
                . ', Required: KES '
                . number_format($this->minimumShareCapital()) . '.';
        }

        if (! $checks['meets_membership_duration']) {
            $months = $member?->membership_date
                ? Carbon::parse($member->membership_date)->diffInMonths(Carbon::now())
                : 0;

            $messages[] = 'Membership period is too short ('
                . $months . ' months). Minimum required is '
                . $this->minimumMembershipMonths() . ' months.';
        }

        if (! $checks['has_income_source']) {
            $messages[] = 'No valid income source found. Please update employment and income details.';
        }

        if (! $checks['has_good_credit_history']) {
            $messages[] = 'Member has defaulted loans or active arrears exceeding 90 days.';
        }

        if (! $checks['deductions_within_limit']) {
            $existingRepayment = $member?->loans()
                ->where('status', 'active')
                ->sum('monthly_repayment') ?? 0;

            $proposedRepayment = $this->calculateMonthlyRepayment(
                $requestedAmount,
                $loanProduct->interest_rate,
                $loanProduct->max_term_months
            );

            $total = $existingRepayment + $proposedRepayment;
            $maxAllowed = $member?->monthly_income * $this->maxDeductionRatio();

            $messages[] = 'Repayment capacity exceeded. Total deductions (KES '
                . number_format($total)
                . ') exceed allowed limit (KES '
                . number_format($maxAllowed)
                . ').';
        }

        if ($member && $loanProduct && $requestedAmount > 0) {
            $maxLoan = $this->getMaximumLoanAmount($member, $loanProduct);

            if ($requestedAmount > $maxLoan) {
                $messages[] = 'Requested amount (KES '
                    . number_format($requestedAmount)
                    . ') exceeds eligible loan limit (KES '
                    . number_format($maxLoan) . ').';
            }
        }

        if (empty($messages)) {
            $messages[] = 'Member meets all eligibility requirements.';
        }

        return $messages;
    }

    /**
     * Get detailed requirements
     */
    private function getRequirements(Member $member, LoanProduct $loanProduct): array
    {
        $sharesAccount = $member->accounts()
            ->where('account_type', 'share_capital')
            ->first();

        $currentShareCapital = $sharesAccount ? $sharesAccount->balance : 0;
        $membershipMonths = $member->membership_date
            ? Carbon::parse($member->membership_date)->diffInMonths(Carbon::now())
            : 0;

        $existingLoansRepayment = $member->loans()
            ->where('status', 'active')
            ->sum('monthly_repayment');

        $maxAllowedDeduction = $member->monthly_income * $this->maxDeductionRatio();
        $availableDeduction = $maxAllowedDeduction - $existingLoansRepayment;

        return [
            'share_capital' => [
                'required' => $this->minimumShareCapital(),
                'current' => $currentShareCapital,
                'met' => $currentShareCapital >= $this->minimumShareCapital(),
            ],
            'membership_duration' => [
                'required_months' => $this->minimumMembershipMonths(),
                'current_months' => $membershipMonths,
                'met' => $membershipMonths >= $this->minimumMembershipMonths(),
            ],
            'income_verification' => [
                'monthly_income' => $member->monthly_income,
                'occupation' => $member->occupation,
                'employer' => $member->employer,
                'met' => ! empty($member->occupation) && $member->monthly_income > 0,
            ],
            'deduction_limit' => [
                'max_allowed' => $maxAllowedDeduction,
                'current_deductions' => $existingLoansRepayment,
                'available' => $availableDeduction,
                'percentage_used' => $member->monthly_income > 0
                    ? ($existingLoansRepayment / $member->monthly_income) * 100
                    : 0,
            ],
        ];
    }

    /**
     * Get maximum loan amount member can qualify for
     */
    public function getMaximumLoanAmount(Member $member, LoanProduct $loanProduct): float
    {
        if ($member->monthly_income <= 0) {
            return 0;
        }

        $existingLoansRepayment = $member->loans()
            ->where('status', 'active')
            ->sum('monthly_repayment');

        $maxAllowedDeduction = $member->monthly_income * $this->maxDeductionRatio();
        $availableDeduction = $maxAllowedDeduction - $existingLoansRepayment;

        if ($availableDeduction <= 0) {
            return 0;
        }

        $monthlyRate = ($loanProduct->interest_rate / 100) / 12;
        $months = $loanProduct->max_term_months;

        if ($monthlyRate == 0) {
            $maxPrincipal = $availableDeduction * $months;
        } else {
            $maxPrincipal = $availableDeduction *
                (pow(1 + $monthlyRate, $months) - 1) /
                ($monthlyRate * pow(1 + $monthlyRate, $months));
        }

        if ($maxPrincipal > $loanProduct->max_amount) {
            $maxPrincipal = $loanProduct->max_amount;
        }

        if ($maxPrincipal < $loanProduct->min_amount) {
            return 0;
        }

        return round($maxPrincipal, 2);
    }

    private function calculateMonthlyRepayment(float $principal, float $annualRate, int $months): float
    {
        return app(LoanCalculatorService::class)
            ->installmentCents((int) round($principal * 100), $annualRate, $months) / 100;
    }
}
