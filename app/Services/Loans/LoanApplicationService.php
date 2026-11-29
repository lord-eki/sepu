<?php

namespace App\Services\Loans;

use App\Exceptions\LoanApplicationRejected;
use App\Models\Loan;
use App\Models\LoanGuarantor;
use App\Models\LoanProduct;
use App\Models\Member;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\LoanEligibilityService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class LoanApplicationService
{
    public function __construct(
        private LoanEligibilityService $eligibility,
        private TopUpEligibilityService $topUps,
        private LoanSettlementService $settlements,
        private LoanCalculatorService $calculator,
        private GuaranteeService $guarantees,
        private NotificationService $notifications,
        private AuditRecorder $audit,
    ) {}

    // Stores the uploaded documents, creates the application, and removes the documents again if it fails.
    public function apply(array $data, array $files, User $by): Loan
    {
        $documents = $this->storeDocuments($files, $data['document_types'] ?? []);

        try {
            return DB::transaction(fn () => $this->create($data, $documents, $by));
        } catch (Throwable $e) {
            $this->discardDocuments($documents);

            throw $e;
        }
    }

    // Checks every rule for a new loan or a top-up, then saves the loan and its guarantor requests.
    private function create(array $data, array $documents, User $by): Loan
    {
        $product = LoanProduct::findOrFail($data['loan_product_id']);
        $member = Member::with('user')->findOrFail($data['member_id']);
        $amount = round((float) $data['applied_amount'], 2);
        $term = (int) $data['term_months'];
        $parent = $this->parentLoan($data, $member);

        $this->assertEligible($member, $product, $amount, $parent);
        $this->assertWithinProductLimits($product, $amount, $term);
        $this->assertNoOtherOpenLoan($member, $product, $parent);

        $summary = $this->calculator->summary(
            $amount,
            (float) $product->interest_rate,
            $term,
            (float) $product->processing_fee_rate,
            (float) $product->insurance_rate,
        );

        if ($parent) {
            $this->assertTopUpAmount($product, $parent, $amount, $summary);
        }

        $this->assertGuarantors($member, $product, $parent, $amount, $data['guarantors']);

        $loan = Loan::create([
            'loan_number' => $this->nextLoanNumber(),
            'member_id' => $member->id,
            'loan_product_id' => $product->id,
            'applied_amount' => $amount,
            'interest_rate' => $product->interest_rate,
            'term_months' => $term,
            'monthly_repayment' => $summary['monthly_payment'],
            'total_repayable' => $summary['total_repayable'],
            'processing_fee' => $summary['processing_fee'],
            'insurance_fee' => $summary['insurance_fee'],
            'purpose' => $data['purpose'],
            'status' => 'pending_guarantor_approval',
            'application_date' => now(),
            'documents' => $documents,
            'outstanding_balance' => 0,
            'principal_balance' => 0,
            'interest_balance' => 0,
            'penalty_balance' => 0,
            'days_in_arrears' => 0,
            'parent_loan_id' => $parent?->id,
            'application_type' => $parent ? 'top_up' : 'new',
        ]);

        $this->requestGuarantors($loan, $member, $data['guarantors']);
        $this->audit->record('loan_application_created', $loan, $by, [], $loan->toArray());

        return $loan->load(['member', 'loanProduct', 'guarantors.guarantorMember']);
    }

    // Returns the loan being topped up, or null for a new loan, refusing a loan that is not the applicant's.
    private function parentLoan(array $data, Member $member): ?Loan
    {
        if (($data['application_type'] ?? 'new') !== 'top_up') {
            return null;
        }

        $parent = Loan::find($data['parent_loan_id'] ?? null);

        if (! $parent || (int) $parent->member_id !== (int) $member->id) {
            throw new LoanApplicationRejected('The loan being topped up does not belong to the applicant.');
        }

        return $parent;
    }

    // Checks the member's eligibility, and for a top-up also that the parent loan may be topped up.
    private function assertEligible(Member $member, LoanProduct $product, float $amount, ?Loan $parent): void
    {
        $result = $this->eligibility->checkEligibility($member, $product, $amount, $parent?->id);

        if (! $result['eligible']) {
            throw new LoanApplicationRejected('Member is not eligible for this loan', ['eligibility' => $result]);
        }

        if (! $parent) {
            return;
        }

        $topUp = $this->topUps->check($parent, $product);

        if (! $topUp['eligible']) {
            throw new LoanApplicationRejected('This loan cannot be topped up: ' . implode(' ', $topUp['reasons']), ['top_up' => $topUp]);
        }
    }

    // Checks the amount and the term sit inside the product's limits.
    private function assertWithinProductLimits(LoanProduct $product, float $amount, int $term): void
    {
        if ($amount < (float) $product->min_amount || $amount > (float) $product->max_amount) {
            throw new LoanApplicationRejected('Loan amount outside allowed range.');
        }

        if ($term < (int) $product->min_term_months || $term > (int) $product->max_term_months) {
            throw new LoanApplicationRejected('Loan term outside allowed range.');
        }
    }

    // Refuses the application while the member has another open loan, pointing to a top-up when one would be allowed.
    private function assertNoOtherOpenLoan(Member $member, LoanProduct $product, ?Loan $parent): void
    {
        $open = Loan::where('member_id', $member->id)
            ->whereIn('status', Loan::OPEN_STATUSES)
            ->when($parent, fn ($query) => $query->where('id', '!=', $parent->id))
            ->get();

        if ($open->isEmpty()) {
            return;
        }

        $sameProduct = $open->first(fn ($loan) => $loan->status === 'active' && (int) $loan->loan_product_id === (int) $product->id);

        if (! $parent && $sameProduct && $product->allow_top_up) {
            throw new LoanApplicationRejected('Member has an active loan under this product. Apply for a top-up instead.', [
                'top_up' => $this->topUps->check($sameProduct, $product),
                'top_up_loan_id' => $sameProduct->id,
            ]);
        }

        throw new LoanApplicationRejected('Member has existing active loan applications.');
    }

    // Checks the top-up stays under the product cap and, when it settles the parent, still leaves money to pay out.
    private function assertTopUpAmount(LoanProduct $product, Loan $parent, float $amount, array $summary): void
    {
        if ($product->max_top_up_amount !== null && $amount > (float) $product->max_top_up_amount) {
            throw new LoanApplicationRejected('The top-up amount cannot exceed KES ' . number_format((float) $product->max_top_up_amount, 2) . '.');
        }

        if (! $product->settle_existing_balance) {
            return;
        }

        $settlement = $this->settlements->quote($parent)['total'];
        $net = round($amount - $summary['processing_fee'] - $summary['insurance_fee'] - $settlement, 2);

        if ($net <= 0) {
            throw new LoanApplicationRejected('The requested amount must exceed the KES ' . number_format($settlement, 2) . ' needed to settle the existing loan, plus fees.');
        }
    }

    // Checks the guarantors cover the amount, are not repeated or the applicant, and have the deposits to back it.
    private function assertGuarantors(Member $member, LoanProduct $product, ?Loan $parent, float $amount, array $guarantors): void
    {
        $rows = collect($guarantors);

        if ($rows->sum('guaranteed_amount') < $amount) {
            throw new LoanApplicationRejected('Total guarantor amount must equal or exceed requested loan amount.');
        }

        if ($rows->pluck('member_id')->unique()->count() !== $rows->count()) {
            throw new LoanApplicationRejected('A member can only be listed once as a guarantor.');
        }

        foreach ($rows as $row) {
            if ((int) $row['member_id'] === (int) $member->id) {
                throw new LoanApplicationRejected('Applicant cannot be their own guarantor.');
            }

            $guarantor = Member::findOrFail($row['member_id']);
            $guaranteed = (float) $row['guaranteed_amount'];
            $available = (float) $guarantor->accounts()->where('account_type', 'share_deposits')->sum('available_balance')
                + $this->guarantees->carryableFrom($parent?->id, $product, $guarantor->id, $guaranteed);

            if ($available + 0.005 < $guaranteed) {
                throw new LoanApplicationRejected($guarantor->first_name . ' has insufficient deposits to guarantee requested amount.');
            }
        }
    }

    // Records each guarantor request and notifies the guarantor.
    private function requestGuarantors(Loan $loan, Member $borrower, array $guarantors): void
    {
        foreach ($guarantors as $row) {
            $guarantor = Member::with('user')->findOrFail($row['member_id']);

            LoanGuarantor::create([
                'loan_id' => $loan->id,
                'guarantor_member_id' => $guarantor->id,
                'guaranteed_amount' => $row['guaranteed_amount'],
                'status' => 'pending',
            ]);

            if (! $guarantor->user) {
                continue;
            }

            $this->notifications->create(
                $guarantor->user->id,
                'Guarantor Request',
                'You have been requested to guarantee a loan of KES ' . number_format((float) $row['guaranteed_amount']),
                'guarantor_request',
                'system'
            )->update([
                'metadata' => [
                    'loan_id' => $loan->id,
                    'loan_number' => $loan->loan_number,
                    'guaranteed_amount' => $row['guaranteed_amount'],
                    'borrower' => $borrower->first_name . ' ' . $borrower->last_name,
                ],
            ]);
        }
    }

    // Builds the next loan number for the month, locking the latest one so two applications cannot share it.
    private function nextLoanNumber(): string
    {
        $prefix = 'LN' . date('Ym');

        $last = Loan::where('loan_number', 'like', "{$prefix}%")
            ->orderBy('loan_number', 'desc')
            ->lockForUpdate()
            ->first();

        $next = $last ? intval(substr($last->loan_number, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    // Saves the uploaded files on the private disk and returns their details for the loan.
    private function storeDocuments(array $files, array $types): array
    {
        $documents = [];

        foreach ($files as $index => $file) {
            $path = $file->storeAs('loan-documents', Str::uuid() . '.' . $file->extension(), 'local');

            $documents[] = [
                'type' => $types[$index] ?? 'Document',
                'name' => $file->getClientOriginalName(),
                'path' => $path,
                'disk' => 'local',
            ];
        }

        return $documents;
    }

    // Deletes stored documents when the application did not go through.
    private function discardDocuments(array $documents): void
    {
        Storage::disk('local')->delete(array_column($documents, 'path'));
    }
}