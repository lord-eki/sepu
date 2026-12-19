<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\Account;
use App\Models\Member;
use App\Services\Accounts\AccountBalanceService;
use App\Support\ErrorMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Exception;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;

class TransactionController extends Controller
{
    /**
     * Display a listing of transactions.
     */
    public function index(Request $request)
    {
        $query = Transaction::with(['account', 'member', 'processedBy'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('member_id')) {
            $query->where('member_id', $request->member_id);
        }

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', $request->min_amount);
        }

        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', $request->max_amount);
        }

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('transaction_id', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('reference_number', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('payment_reference', 'LIKE', "%{$searchTerm}%")
                    ->orWhereHas('member', function ($memberQuery) use ($searchTerm) {
                        $memberQuery->where('first_name', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('last_name', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('membership_id', 'LIKE', "%{$searchTerm}%");
                    });
            });
        }

        $statsQuery = (clone $query);

        $transactions = $query->paginate(20);

        $statistics = [
            'total_transactions' => $statsQuery->count(),
            'total_amount' => $statsQuery->sum('amount'),
            'pending_count' => (clone $statsQuery)->where('status', 'pending')->count(),
            'completed_count' => (clone $statsQuery)->where('status', 'completed')->count(),
            'failed_count' => (clone $statsQuery)->where('status', 'failed')->count(),
            'reversed_count' => (clone $statsQuery)->where('status', 'reversed')->count(),
        ];

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'statistics' => $statistics,
            'transactionTypes' => $this->getTransactionTypes(),
            'filters' => [
                'search' => $request->query('search', ''),
                'member_id' => $request->query('member_id', ''),
                'account_id' => $request->query('account_id', ''),
                'transaction_type' => $request->query('transaction_type', ''),
                'status' => $request->query('status', ''),
                'start_date' => $request->query('start_date', ''),
                'end_date' => $request->query('end_date', ''),
                'min_amount' => $request->query('min_amount', ''),
                'max_amount' => $request->query('max_amount', ''),
            ],
        ]);
    }

    /**
     * Show the form for creating a new transaction.
     */
    public function create()
    {
        return Inertia::render('Transactions/Create', [
            'accounts' => Account::with('member')
                ->where('is_active', true)
                ->whereHas('member', function ($q) {
                    $q->where('membership_status', 'active');
                })
                ->get(),
            'members' => Member::where('membership_status', 'active')->get(),
            'transactionTypes' => $this->getManualTransactionTypes(),
            'paymentMethods' => array_diff_key($this->getPaymentMethods(), ['system_transfer' => true]),
        ]);
    }

    // Records a deposit or withdrawal request that another user must approve.
    public function store(StoreTransactionRequest $request, AccountBalanceService $balances)
    {
        $data = $request->validated();
        $account = Account::with('member')->findOrFail($data['account_id']);

        try {
            if ($account->member->membership_status !== 'active') {
                throw new DomainException('Member account is not active');
            }

            $balances->requestPending($account->id, $this->typeFor($account, $data['transaction_type']), $data['amount'], [
                'description' => $data['description'],
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
            ], Auth::user());

            return redirect()->route('transactions.index')->with('success', 'Transaction submitted for approval.');
        } catch (DomainException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified transaction.
     */
    public function show(int $id)
    {
        $transaction = Transaction::with(['account', 'member', 'processedBy', 'loanRepayment'])
            ->findOrFail($id);

        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction
        ]);
    }

    /**
     * Show the form for editing the specified transaction.
     */
    public function edit(int $id)
    {
        $transaction = Transaction::with(['account', 'member'])
            ->findOrFail($id);

        if ($transaction->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending transactions can be edited'
            ], 400);
        }

        ($this->getTransactionTypes());

        return response()->json([
            'success' => true,
            'data' => [
                'transaction' => $transaction,
                'transactionTypes' => $this->getManualTransactionTypes(),
                'paymentMethods' => array_diff_key($this->getPaymentMethods(), ['system_transfer' => true]),
            ]
        ]);
    }

    // Edits a pending transaction; the editor becomes its maker, so someone else must approve it.
    public function update(UpdateTransactionRequest $request, int $id)
    {
        $transaction = Transaction::findOrFail($id);

        if ($transaction->status !== 'pending') {
            return $this->updateFailed($request, 'Only pending transactions can be updated', 400);
        }

        try {
            $transaction->update(array_merge($request->validated(), ['created_by' => Auth::id()]));
        } catch (Exception $e) {
            return $this->updateFailed($request, 'Transaction update failed: ' . ErrorMessage::from($e), 400);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaction updated successfully',
                'data' => $transaction->load(['account', 'member', 'processedBy']),
            ]);
        }

        return redirect()->route('transactions.index')->with('success', 'Transaction updated. Another user must now approve it.');
    }

    // Answers a failed edit as JSON for API calls or as a flash error for the page.
    private function updateFailed(UpdateTransactionRequest $request, string $message, int $status)
    {
        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], $status);
        }

        return back()->withErrors(['error' => $message]);
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(int $id)
    {
        $transaction = Transaction::findOrFail($id);

        if ($transaction->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending transactions can be deleted'
            ], 400);
        }

        try {
            DB::beginTransaction();

            $transaction->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transaction deleted successfully'
            ]);
        } catch (Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Transaction deletion failed: ' . ErrorMessage::from($e)
            ], 400);
        }
    }

    // Picks the ledger-aware transaction type for a manual deposit or withdrawal on the account.
    private function typeFor(Account $account, string $requested): string
    {
        if ($account->account_type !== 'share_capital') {
            return $requested;
        }

        return $requested === 'deposit' ? 'share_capital_contribution' : 'share_sale';
    }

    public function approve(int $id, AccountBalanceService $balances)
    {
        try {
            $balances->settlePending(Transaction::findOrFail($id), Auth::user());

            return redirect()
                ->route('transactions.index')
                ->with('success', 'Transaction approved successfully.');
        } catch (\Exception $e) {
            return back()->withErrors([
                'general' => 'Transaction approval failed: ' . ErrorMessage::from($e),
            ]);
        }
    }

    /**
     * Reject a pending transaction.
     */
    public function reject(Request $request, int $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $transaction = Transaction::whereKey($id)->lockForUpdate()->firstOrFail();

                if ($transaction->status !== 'pending') {
                    throw new \DomainException('Only pending transactions can be rejected.');
                }

                $transaction->update([
                    'status'   => 'failed',
                    'metadata' => array_merge($transaction->metadata ?? [], [
                        'rejection_reason' => $request->rejection_reason,
                        'rejected_by'      => Auth::id(),
                        'rejected_at'      => now()->toDateTimeString(),
                    ]),
                ]);
            });

            return redirect()
                ->route('transactions.index')
                ->with('success', 'Transaction rejected successfully.');
        } catch (\Exception $e) {
            return back()->withErrors([
                'general' => 'Transaction rejection failed: ' . ErrorMessage::from($e),
            ]);
        }
    }

    // Lists the transaction types staff may enter by hand; every other type is created by its own process.
    private function getManualTransactionTypes(): array
    {
        return ['deposit' => 'Deposit', 'withdrawal' => 'Withdrawal'];
    }

    /**
     * Reverse a completed transaction.
     */
    public function reverse(Request $request, int $id, AccountBalanceService $balances)
    {
        $request->validate([
            'reversal_reason' => 'required|string|max:500',
        ]);

        try {
            $balances->reverse(Transaction::findOrFail($id), $request->reversal_reason, Auth::user());

            return redirect()
                ->route('transactions.index')
                ->with('success', 'Transaction reversed successfully.');
        } catch (\Exception $e) {
            return back()->withErrors([
                'general' => 'Transaction reversal failed: ' . ErrorMessage::from($e),
            ]);
        }
    }



    public function myStatement(Request $request)
    {
        $member = Auth::user()->member;

        $from = $request->from
            ? Carbon::parse($request->from)->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $to = $request->to
            ? Carbon::parse($request->to)->endOfDay()
            : now()->endOfDay();

        $openingBalance = Transaction::where('member_id', $member->id)
            ->where('created_at', '<', $from)
            ->latest()
            ->value('balance_after') ?? 0;

        $transactions = Transaction::with('account')
            ->where('member_id', $member->id)
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();

        $closingBalance = $transactions->last()->balance_after ?? $openingBalance;

        return Inertia::render('Transactions/Statement', [
            'member' => $member,
            'transactions' => $transactions,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'period' => [
                'from' => $from->toDateString(),
                'to'   => $to->toDateString(),
            ]
        ]);
    }


    public function myStatementPdf(Request $request)
    {
        $member = Auth::user()->member;

        $from = $request->from
            ? Carbon::parse($request->from)->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $to = $request->to
            ? Carbon::parse($request->to)->endOfDay()
            : now()->endOfDay();

        $openingBalance = Transaction::where('member_id', $member->id)
            ->where('created_at', '<', $from)
            ->latest()
            ->value('balance_after') ?? 0;

        $transactions = Transaction::with('account')
            ->where('member_id', $member->id)
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();

        $closingBalance = $transactions->last()->balance_after ?? $openingBalance;

        $pdf = Pdf::loadView('pdf.statement', [
            'member' => $member,
            'transactions' => $transactions,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'from' => $from->toDateString(),
            'to' => $to->toDateString()
        ]);

        return $pdf->stream('transaction-statement.pdf');
    }



    /**
     * Get transaction statistics.
     */
    public function statistics(Request $request)
    {
        $query = Transaction::query();

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $totalTransactions = $query->count();
        $totalAmount = $query->sum('amount');

        $statistics = [
            'total_transactions' => $totalTransactions,
            'total_amount' => $totalAmount,
            'by_status' => [
                'pending' => $query->where('status', 'pending')->count(),
                'completed' => $query->where('status', 'completed')->count(),
                'failed' => $query->where('status', 'failed')->count(),
                'reversed' => $query->where('status', 'reversed')->count(),
            ],
            'by_type' => [
                'deposits' => $query->where('transaction_type', 'deposit')->sum('amount'),
                'withdrawals' => $query->where('transaction_type', 'withdrawal')->sum('amount'),
                'transfers' => $query->where('transaction_type', 'transfer')->sum('amount'),
                'loan_disbursements' => $query->where('transaction_type', 'loan_disbursement')->sum('amount'),
                'loan_repayments' => $query->where('transaction_type', 'loan_repayment')->sum('amount'),
                'dividend_payments' => $query->where('transaction_type', 'dividend_payment')->sum('amount'),
            ],
            'by_payment_method' => [
                'cash' => $query->where('payment_method', 'cash')->sum('amount'),
                'mobile_money' => $query->where('payment_method', 'mobile_money')->sum('amount'),
                'bank_transfer' => $query->where('payment_method', 'bank_transfer')->sum('amount'),
                'cheque' => $query->where('payment_method', 'cheque')->sum('amount'),
                'system_transfer' => $query->where('payment_method', 'system_transfer')->sum('amount'),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $statistics
        ]);
    }

    /**
     * Get available transaction types.
     */
    private function getTransactionTypes(): array
    {
        return [
            'deposit' => 'Deposit',
            'withdrawal' => 'Withdrawal',
            'share_capital_contribution' => 'Share Capital',
            'transfer' => 'Transfer',
            'loan_disbursement' => 'Loan Disbursement',
            'loan_repayment' => 'Loan Repayment',
            'dividend_payment' => 'Dividend Payment',
        ];
    }

    /**
     * Get available payment methods.
     */
    private function getPaymentMethods(): array
    {
        return [
            'cash' => 'Cash',
            'mobile_money' => 'Mobile Money',
            'bank_transfer' => 'Bank Transfer',
            'cheque' => 'Cheque',
            'system_transfer' => 'System Transfer',
        ];
    }
}
