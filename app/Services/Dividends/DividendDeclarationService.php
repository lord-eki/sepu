<?php

namespace App\Services\Dividends;

use App\Models\Dividend;
use App\Models\MemberDividend;
use App\Models\User;
use App\Services\Accounts\LedgerService;
use App\Services\Audit\AuditRecorder;
use DomainException;
use Illuminate\Support\Facades\DB;

class DividendDeclarationService
{
    public function __construct(
        private DividendSettings $settings,
        private LedgerService $ledger,
        private AuditRecorder $audit,
    ) {}

    // Approves a calculated dividend against a certified surplus, moving the statutory reserve first and booking the declaration.
    public function declare(Dividend $dividend, User $by, float $surplus, ?string $notes = null): Dividend
    {
        return DB::transaction(function () use ($dividend, $by, $surplus, $notes) {
            $dividend = Dividend::whereKey($dividend->id)->lockForUpdate()->firstOrFail();

            $this->assertCanApprove($dividend, $by);

            $gross = $this->declaredGross($dividend);
            $reserve = round($surplus * $this->settings->load()['statutory_reserve_percent'] / 100, 2);

            if ($gross > round($surplus - $reserve, 2)) {
                throw new DomainException(
                    'Declared dividends of KES ' . number_format($gross, 2) . ' exceed the distributable surplus of KES ' .
                    number_format($surplus - $reserve, 2) . ' after a statutory reserve of KES ' . number_format($reserve, 2) . '.'
                );
            }

            $this->postDeclaration($dividend, $gross, $reserve, $by);

            $dividend->update([
                'status' => 'approved',
                'approval_date' => now(),
                'approved_by' => $by->id,
                'approval_notes' => $notes,
                'distributable_surplus' => round($surplus, 2),
                'statutory_reserve' => $reserve,
            ]);

            $this->audit->record('dividend.approved', $dividend, $by, [], ['gross' => $gross, 'reserve' => $reserve, 'surplus' => $surplus]);

            return $dividend;
        });
    }

    // Throws unless the dividend is calculated and approved by someone other than whoever calculated it when maker-checker is on.
    private function assertCanApprove(Dividend $dividend, User $by): void
    {
        if ($dividend->status !== 'calculated') {
            throw new DomainException('Only calculated dividends can be approved.');
        }

        if (config('sepu.maker_checker') && (int) $dividend->calculated_by === $by->id) {
            throw new DomainException('The person who calculated the dividend cannot approve it.');
        }
    }

    // Adds up the gross dividend declared across the members, refusing figures saved without their breakdown.
    private function declaredGross(Dividend $dividend): float
    {
        $members = MemberDividend::where('dividend_id', $dividend->id)->get();

        if ($members->isEmpty() || $members->contains(fn ($member) => ! isset($member->metadata['gross']))) {
            throw new DomainException('This dividend has no member breakdown. Calculate it again before approving.');
        }

        return round((float) $members->sum(fn ($member) => $member->metadata['gross']), 2);
    }

    // Posts Dr appropriation against Cr dividends payable, and the statutory reserve transfer when there is one.
    private function postDeclaration(Dividend $dividend, float $gross, float $reserve, User $by): void
    {
        $description = "Dividend declared for {$dividend->dividend_year}";

        $this->ledger->post([
            ['account' => 'dividend_appropriation', 'type' => 'debit', 'amount' => $gross, 'description' => $description],
            ['account' => 'dividends_payable', 'type' => 'credit', 'amount' => $gross, 'description' => $description],
        ], $description, $dividend, "dividend:{$dividend->id}:declaration", $by->id);

        if ($reserve > 0) {
            $this->ledger->post([
                ['account' => 'dividend_appropriation', 'type' => 'debit', 'amount' => $reserve, 'description' => 'Statutory reserve transfer'],
                ['account' => 'statutory_reserve', 'type' => 'credit', 'amount' => $reserve, 'description' => 'Statutory reserve transfer'],
            ], "Statutory reserve for {$dividend->dividend_year}", $dividend, "dividend:{$dividend->id}:reserve", $by->id);
        }
    }
}