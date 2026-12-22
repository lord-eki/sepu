<?php

namespace App\Http\Controllers;

use App\Exceptions\LoanApplicationRejected;
use App\Http\Requests\RecordLoanRepaymentRequest;
use App\Http\Requests\ReverseLoanRepaymentRequest;
use App\Http\Requests\StoreLoanApplicationRequest;
use App\Http\Requests\TopUpCandidatesRequest;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Loan;
use App\Models\LoanGuarantor;
use App\Models\LoanProduct;
use App\Models\LoanRepayment;
use App\Models\Member;
use App\Services\LoanEligibilityService;
use App\Services\Loans\GuaranteeService;
use App\Services\Loans\LoanApplicationService;
use App\Services\Loans\LoanCalculatorService;
use App\Services\Loans\LoanRepaymentReversalService;
use App\Services\Loans\LoanRepaymentService;
use App\Services\Loans\LoanService;
use App\Services\Loans\LoanStatementService;
use App\Services\Loans\TopUpEligibilityService;
use App\Services\NotificationService;
use App\Support\ErrorMessage;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Throwable;

class LoanController extends Controller
{
    /**
     * Display a listing of loans
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $scopeMemberId = null;

        if ($user->role === 'member') {
            $scopeMemberId = $user->member?->id;
            abort_unless($scopeMemberId, 403);
        }

        $query = Loan::with(['member', 'loanProduct', 'approvedBy', 'disbursedBy'])
            ->when($scopeMemberId, fn($q) => $q->where('member_id', $scopeMemberId));

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('member_id') && $request->member_id !== '') {
            $query->where('member_id', $request->member_id);
        }

        if ($request->has('loan_product_id') && $request->loan_product_id !== '') {
            $query->where('loan_product_id', $request->loan_product_id);
        }

        if ($request->has('date_from') && $request->date_from !== '') {
            $query->whereDate('application_date', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to !== '') {
            $query->whereDate('application_date', '<=', $request->date_to);
        }

        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('loan_number', 'like', "%{$search}%")
                    ->orWhereHas('member', function ($memberQuery) use ($search) {
                        $memberQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('membership_id', 'like', "%{$search}%");
                    });
            });
        }

        $loans = $query->orderBy('application_date', 'desc')->paginate(20);

        return Inertia::render('Shared/Loans/Index', [
            'loans' => $loans,
            'summary' => $this->getLoansSummary($scopeMemberId),
            'filters' => $request->only(['status', 'search', 'member_id', 'loan_product_id', 'date_from', 'date_to']),
        ]);
    }

    // Records a staff-entered repayment on a running loan.
    public function recordRepayment(RecordLoanRepaymentRequest $request, Loan $loan, LoanRepaymentService $repayments)
    {
        try {
            $result = $repayments->record(
                $loan,
                (float) $request->validated('amount'),
                $request->validated('source'),
                $request->validated('request_key'),
                Auth::user(),
                $request->validated('reference'),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        if ($result['status'] === 'duplicate') {
            return back()->with('success', 'This repayment was already recorded.');
        }

        $message = 'Repayment of KES ' . number_format($result['amount'], 2) . ' recorded.'
            . ($result['completed'] ? ' The loan is now fully repaid.' : '');

        return back()->with('success', $message);
    }

    // Reverses the latest repayment on a loan; admin only.
    public function reverseRepayment(ReverseLoanRepaymentRequest $request, Loan $loan, LoanRepaymentReversalService $reversals)
    {
        try {
            $result = $reversals->reverseLatest($loan, $request->validated('reason'), Auth::user());
        } catch (DomainException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        $message = 'Repayment of KES ' . number_format($result['amount'], 2) . ' reversed.';

        if ($result['reopened']) {
            $message .= ' The loan was re-opened and its guarantors\' deposits are locked again.';
        }

        return back()->with('success', $message);
    }

    // Shows a loan statement built from the ledger to staff and to the borrower.
    public function statement(Loan $loan, LoanStatementService $statements)
    {
        Gate::authorize('view', $loan);

        return Inertia::render('Shared/Loans/Statement', $statements->build($loan));
    }

    /**
     * Show the form for creating a new loan
     */
    public function create()
    {
        $user = Auth::user()->load('member');

        $loanProducts = LoanProduct::where('is_active', true)->get();
        $members = Member::where('membership_status', 'active')
            ->when($user->role === 'member', fn($q) => $q->where('id', $user->member?->id))
            ->get();

        return Inertia::render('Shared/Loans/Create', [
            'loanProducts' => $loanProducts,
            'members' => $members,
            'auth' => ['user' => $user],
        ]);
    }

    /**
     * Check loan eligibility for a member
     */
    public function checkEligibility(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|exists:members,id',
            'loan_product_id' => 'required|exists:loan_products,id',
            'requested_amount' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $member = Member::findOrFail($request->member_id);
        $loanProduct = LoanProduct::findOrFail($request->loan_product_id);

        $eligibilityService = new LoanEligibilityService;
        $eligibility = $eligibilityService->checkEligibility(
            $member,
            $loanProduct,
            $request->requested_amount
        );

        $maxLoanAmount = $eligibilityService->getMaximumLoanAmount($member, $loanProduct);

        return response()->json([
            'success' => true,
            'data' => array_merge($eligibility, [
                'max_loan_amount' => $maxLoanAmount,
            ]),
        ]);
    }

    // Submits a loan or top-up application and answers in the JSON shape the application form reads.
    public function store(StoreLoanApplicationRequest $request, LoanApplicationService $applications): JsonResponse
    {
        try {
            $loan = $applications->apply($request->validated(), $request->file('documents', []), Auth::user());
        } catch (LoanApplicationRejected $e) {
            return response()->json(array_merge(['success' => false, 'message' => $e->getMessage()], $e->details), 422);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => ErrorMessage::from($e)], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Loan submitted. Waiting for guarantor approvals.',
            'data' => $loan,
        ]);
    }

    // Tells the borrower or staff whether a loan can be topped up and what settling it would cost.
    public function topUpEligibility(Loan $loan, TopUpEligibilityService $topUps): JsonResponse
    {
        Gate::authorize('view', $loan);

        return response()->json($topUps->check($loan));
    }

    // Lists the member's active loans on a product, each with whether it can be topped up and why not.
    public function topUpCandidates(TopUpCandidatesRequest $request, TopUpEligibilityService $topUps): JsonResponse
    {
        $data = $request->validated();
        $user = Auth::user();

        abort_if($user->role === 'member' && (int) $user->member?->id !== (int) $data['member_id'], 403);

        $product = LoanProduct::findOrFail($data['loan_product_id']);

        if (! $product->allow_top_up) {
            return response()->json(['allowed' => false, 'loans' => []]);
        }

        $loans = Loan::where('member_id', $data['member_id'])
            ->where('loan_product_id', $product->id)
            ->where('status', 'active')
            ->orderBy('id')
            ->get()
            ->map(fn(Loan $loan) => array_merge([
                'id' => $loan->id,
                'loan_number' => $loan->loan_number,
                'outstanding_balance' => (float) $loan->outstanding_balance,
                'principal_balance' => (float) $loan->principal_balance,
            ], $topUps->check($loan, $product)));

        return response()->json(['allowed' => true, 'loans' => $loans->values()]);
    }

    // Shows one loan and, for admins, the repayment that could be reversed next.
    public function show(int $id, LoanRepaymentReversalService $reversals)
    {
        $loan = Loan::with([
            'member.user',
            'loanProduct',
            'guarantors.guarantorMember',
            'repayments',
            'approvedBy',
            'disbursedBy',
        ])->findOrFail($id);

        Gate::authorize('view', $loan);

        return Inertia::render('Shared/Loans/Show', [
            'loan' => $loan,
            'reversal' => Auth::user()->role === 'admin' ? $reversals->preview($loan) : null,
        ]);
    }

    /**
     * Show loan repayments
     */
    public function repayments(int $id)
    {
        $loan = Loan::with(['member.user', 'loanProduct'])->findOrFail($id);

        Gate::authorize('view', $loan);

        $repayments = $this->scheduleFor($loan);

        return Inertia::render('Shared/Loans/Repayment', [
            'loan' => $loan,
            'repayments' => $repayments,
        ]);
    }

    /**
     * Show the form for editing the specified loan
     */
    public function edit(int $id)
    {
        $loan = Loan::with(['member', 'loanProduct', 'guarantors.guarantorMember'])->findOrFail($id);

        Gate::authorize('view', $loan);

        if ($loan->status !== 'pending') {
            return redirect()->route('loans.show', $loan->id)
                ->with('error', 'Only pending loans can be edited');
        }

        $loanProducts = LoanProduct::where('is_active', true)->get();
        $members = Member::where('membership_status', 'active')->get();

        return Inertia::render('Shared/Loans/Edit', [
            'loan' => $loan,
            'loanProducts' => $loanProducts,
            'members' => $members,
        ]);
    }

    /**
     * Update the specified loan
     */
    public function update(Request $request, int $id)
    {
        $loan = Loan::findOrFail($id);

        if ($loan->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending loans can be updated',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'applied_amount' => 'sometimes|numeric|min:1',
            'term_months' => 'sometimes|integer|min:1',
            'purpose' => 'sometimes|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            $oldValues = $loan->toArray();

            $principal = $request->applied_amount ?? $loan->applied_amount;
            $termMonths = $request->term_months ?? $loan->term_months;

            $loan->update([
                'applied_amount' => $principal,
                'term_months' => $termMonths,
                'purpose' => $request->purpose,
            ]);
            $loan->load('loanProduct');
            $loanProduct = $loan->loanProduct;
            $processingFee = ($principal * $loanProduct->processing_fee_rate) / 100;
            $insuranceFee = ($principal * $loanProduct->insurance_fee_rate) / 100;
            $monthlyRate = $loanProduct->interest_rate / 100;
            $totalInterest = $principal * $monthlyRate * ($termMonths + 1) / 2;
            $principalPerMonth = $principal / $termMonths;
            $monthlyInterest = $totalInterest / $termMonths;
            $monthlyRepayment = $principalPerMonth + $monthlyInterest;
            $totalRepayable = $monthlyRepayment * $termMonths;

            $loan->update([
                'monthly_repayment' => round($monthlyRepayment, 2),
                'total_repayable' => round($totalRepayable, 2),
                'processing_fee' => round($processingFee, 2),
                'insurance_fee' => round($insuranceFee, 2),
                'outstanding_balance' => round($totalRepayable, 2),
                'principal_balance' => round($principal, 2),
                'interest_balance' => round($totalInterest, 2),
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'loan_updated',
                'model_type' => 'App\Models\Loan',
                'model_id' => $loan->id,
                'old_values' => $oldValues,
                'new_values' => $loan->fresh()->toArray(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Loan updated successfully',
                'data' => $loan->load(['member', 'loanProduct']),
            ]);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error updating loan: ' . ErrorMessage::from($e),
            ], 500);
        }
    }

    /**
     * Approve a loan application
     */
    public function approve(Request $request, int $id, LoanService $loans)
    {
        $validator = Validator::make($request->all(), [
            'approved_amount' => 'required|numeric|min:1',
            'approval_notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed, check all fields',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $loan = $loans->approve((int) $id, (float) $request->approved_amount, Auth::user(), $request->approval_notes);

            return response()->json([
                'success' => true,
                'message' => 'Loan approved successfully',
                'data' => $loan->load(['member', 'loanProduct']),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'Error approving loan. Please try again or contact support.'], 500);
        }
    }

    // Reject a loan application

    public function reject(Request $request, int $id, GuaranteeService $guarantees)
    {
        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $loan = DB::transaction(function () use ($request, $id, $guarantees) {
                $loan = Loan::whereKey($id)->lockForUpdate()->firstOrFail();
                $old = $loan->toArray();

                $loan->transitionTo('rejected', [
                    'rejection_reason' => $request->rejection_reason,
                    'approved_by' => Auth::id(),
                    'approval_date' => now(),
                ]);

                $guarantees->releaseForLoan($loan, 'Loan rejected');

                AuditLog::create([
                    'user_id' => Auth::id(),
                    'action' => 'loan_rejected',
                    'model_type' => Loan::class,
                    'model_id' => $loan->id,
                    'old_values' => $old,
                    'new_values' => $loan->fresh()->toArray(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                return $loan;
            });

            return response()->json([
                'success' => true,
                'message' => 'Loan rejected successfully',
                'data' => $loan->load(['member', 'loanProduct']),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'Error rejecting loan. Please try again or contact support.'], 500);
        }
    }

    // Disburse an approved loan
    public function disburse(Request $request, int $id, LoanService $loans)
    {
        $validator = Validator::make($request->all(), [
            'disbursement_method' => 'required|in:cash,mobile_money,bank_transfer,account',
            'disbursement_reference' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $loans->disburse(
                (int) $id,
                $request->disbursement_method,
                $request->disbursement_reference,
                Auth::user(),
            );

            return response()->json([
                'success' => true,
                'message' => 'Loan disbursed successfully',
                'data' => [
                    'loan' => $result['loan']->load(['member', 'loanProduct']),
                    'transaction' => $result['transaction'],
                    'net_disbursement' => $result['net_disbursement'],
                ],
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'Error disbursing loan. Please try again or contact support.'], 500);
        }
    }

    // Get loan statistics and summary
    private function getLoansSummary(?int $memberId = null)
    {
        $loans = fn() => Loan::query()->when($memberId, fn($q) => $q->where('member_id', $memberId));

        return [
            'total_loans' => $loans()->count(),
            'pending_loans' => $loans()->where('status', 'pending')->count(),
            'approved_loans' => $loans()->where('status', 'approved')->count(),
            'disbursed_loans' => $loans()->whereIn('status', Loan::RUNNING_STATUSES)->count(),
            'total_outstanding_balance' => $loans()->whereIn('status', Loan::RUNNING_STATUSES)->sum('outstanding_balance'),
            'completed_loans' => $loans()->where('status', 'completed')->count(),
            'total_applied_amount' => $loans()->sum('applied_amount'),
            'total_approved_amount' => $loans()->whereNotNull('approved_amount')->sum('approved_amount'),
            'total_disbursed_amount' => $loans()->whereNotNull('disbursed_amount')->sum('disbursed_amount'),
            'overdue_loans' => $loans()->where('days_in_arrears', '>', 0)->count(),
            'this_month_applications' => $loans()->whereMonth('application_date', now()->month)->count(),
            'this_month_disbursements' => $loans()->whereMonth('disbursement_date', now()->month)->count(),
        ];
    }

    // Generate unique account number
    private function generateAccountNumber()
    {
        do {
            $accountNumber = '01' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Account::where('account_number', $accountNumber)->exists());

        return $accountNumber;
    }

    // Loan Schedule
    public function schedule(int $id)
    {
        $loan = Loan::with(['member', 'loanProduct', 'repayments'])->findOrFail($id);

        if ($loan->repayments->isNotEmpty()) {

            $openingBalance = (float) $loan->approved_amount;

            $repayments = $loan->repayments
                ->sortBy('due_date')
                ->values()
                ->map(function ($r, $i) use (&$openingBalance) {

                    $principal = (float) $r->principal_amount;
                    $interest = (float) $r->interest_amount;

                    $expected = (float) ($r->expected_amount ?? ($principal + $interest));

                    $closing = $openingBalance - $principal;

                    $data = [
                        'payment_number' => $i + 1,

                        'payment_date' => $r->payment_date
                            ?? $r->due_date
                            ?? null,

                        'opening_balance' => round($openingBalance, 2),
                        'principal_amount' => round($principal, 2),
                        'interest_amount' => round($interest, 2),
                        'payment_amount' => round($expected, 2),
                        'closing_balance' => round(max(0, $closing), 2),
                        'expected_amount' => $r->expected_amount,
                        'status' => $r->status,
                    ];

                    $openingBalance = $closing;

                    return $data;
                });
        } else {

            $repayments = $this->scheduleFor($loan);
        }

        $totals = [
            'principal' => round($repayments->sum('principal_amount'), 2),
            'interest' => round($repayments->sum('interest_amount'), 2),
            'total' => round($repayments->sum('payment_amount'), 2),
        ];

        return Inertia::render('Shared/Loans/Schedule', [
            'loan' => $loan,
            'repayments' => $repayments,
            'totals' => $totals,
            'message' => $repayments->isEmpty()
                ? 'No repayment schedule generated for this loan yet.'
                : null,
        ]);
    }

    public function myGuarantees()
    {
        $member = Auth::user()->member;

        $guarantees = LoanGuarantor::with('loan.member', 'loan.loanProduct')
            ->where('guarantor_member_id', $member->id)
            ->latest()
            ->get();

        return Inertia::render('Shared/Loans/MyGuarantees', [
            'guarantees' => $guarantees,
        ]);
    }

    public function guarantorRequestPage(Loan $loan)
    {
        $user = Auth::user();

        $loan->load(['member', 'guarantors.guarantorMember']);

        $guarantor = LoanGuarantor::with('guarantorMember')
            ->where('loan_id', $loan->id)
            ->whereHas('guarantorMember', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->first();

        if (! $guarantor) {
            abort(403, 'You are not a guarantor for this loan');
        }

        return Inertia::render('Shared/Loans/GuarantorRequest', [
            'loan' => $loan,
            'guarantor' => $guarantor,
        ]);
    }

    public function allGuarantees(Request $request)
    {
        $query = LoanGuarantor::with([
            'loan.member',
            'guarantorMember',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->whereHas('loan', function ($q2) use ($search) {
                    $q2->where('loan_number', 'like', "%{$search}%")
                        ->orWhereHas('member', function ($q3) use ($search) {
                            $q3->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                })
                    ->orWhereHas('guarantorMember', function ($q4) use ($search) {
                        $q4->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        return Inertia::render('Shared/Loans/Guarantors', [
            'guarantees' => $query->latest()->paginate(20)->withQueryString(),
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function acceptGuarantee(Loan $loan, GuaranteeService $guarantees)
    {
        $member = Auth::user()->member;
        abort_unless($member, 403);

        try {
            $g = $guarantees->accept($loan, $member);

            return redirect()->back()->with(
                'success',
                'Guarantee accepted. KES ' . number_format($g->guaranteed_amount, 2) . ' of your deposits is now locked until the loan is cleared.'
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectGuarantee(Request $request, Loan $loan, GuaranteeService $guarantees)
    {
        $member = Auth::user()->member;
        abort_unless($member, 403);

        try {
            $guarantees->reject($loan, $member, $request->input('comments'));

            $loan->loadMissing('member.user');
            if ($loan->member?->user) {
                app(NotificationService::class)->create(
                    $loan->member->user->id,
                    'Guarantor declined',
                    trim($member->first_name . ' ' . $member->last_name) .
                        " declined to guarantee loan {$loan->loan_number}. Please add another guarantor.",
                    'guarantor_rejected',
                    'system',
                    ['loan_id' => $loan->id]
                );
            }

            return redirect()->back()->with('error', 'You declined this guarantor request.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function guarantors(Loan $loan)
    {
        Gate::authorize('view', $loan);

        return response()->json(
            $loan->guarantors()->with('guarantorMember:id,first_name,last_name')->get()
        );
    }

    public function addGuarantor(Request $request, Loan $loan, GuaranteeService $guarantees)
    {
        Gate::authorize('manageGuarantors', $loan);

        $data = $request->validate([
            'member_id' => 'required|exists:members,id',
            'guaranteed_amount' => 'required|numeric|min:1',
        ]);

        try {
            $g = $guarantees->add($loan, (int) $data['member_id'], (float) $data['guaranteed_amount']);

            $g->loadMissing('guarantorMember.user');
            if ($g->guarantorMember?->user) {
                app(NotificationService::class)->create(
                    $g->guarantorMember->user->id,
                    'Guarantor Request',
                    'You have been requested to guarantee a loan of KES ' . number_format($g->guaranteed_amount),
                    'guarantor_request',
                    'system',
                    ['loan_id' => $loan->id, 'loan_number' => $loan->loan_number]
                );
            }

            return back()->with('success', 'Guarantor request sent.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function removeGuarantor(Loan $loan, LoanGuarantor $guarantor, GuaranteeService $guarantees)
    {
        Gate::authorize('manageGuarantors', $loan);

        try {
            $guarantees->remove($loan, $guarantor);

            return back()->with('success', 'Guarantor removed.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function document(Request $request, Loan $loan, int $index)
    {
        Gate::authorize('view', $loan);

        $doc = $loan->documents[$index] ?? null;
        abort_unless($doc && ! empty($doc['path']), 404);

        $path = $doc['path'];

        abort_if(! str_starts_with($path, 'loan-documents/') || str_contains($path, '..'), 404);

        $disk = Storage::disk('local')->exists($path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);

        $name = $doc['name'] ?? basename($path);

        return $request->boolean('download')
            ? Storage::disk($disk)->download($path, $name)
            : Storage::disk($disk)->response($path, $name);
    }

    // Stored schedule once disbursed
    private function scheduleFor(Loan $loan): Collection
    {
        $stored = LoanRepayment::where('loan_id', $loan->id)->orderBy('due_date')->get();

        if ($stored->isNotEmpty()) {
            $opening = (float) $loan->approved_amount;

            return $stored->values()->map(function ($r, $i) use (&$opening) {
                $principal = (float) $r->principal_amount;

                $row = [
                    'payment_number' => $i + 1,
                    'payment_date' => Carbon::parse($r->due_date)->toDateString(),
                    'opening_balance' => round($opening, 2),
                    'principal_amount' => round($principal, 2),
                    'interest_amount' => round((float) $r->interest_amount, 2),
                    'payment_amount' => round((float) $r->expected_amount, 2),
                    'closing_balance' => round(max(0, $opening - $principal), 2),
                    'expected_amount' => $r->expected_amount,
                    'paid_amount' => $r->paid_amount,
                    'status' => $r->status,
                ];

                $opening -= $principal;

                return $row;
            });
        }

        $principal = (float) ($loan->approved_amount ?: $loan->applied_amount);

        return collect(app(LoanCalculatorService::class)->schedule(
            $principal,
            (float) $loan->interest_rate,
            (int) $loan->term_months,
            now()->addMonthNoOverflow()->toDateString(),
        ));
    }
}
