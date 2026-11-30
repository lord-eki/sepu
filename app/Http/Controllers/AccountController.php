<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Member;
use App\Models\Transaction;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Requests\ShareTransferRequest;
use App\Http\Requests\DepositRequest;
use App\Http\Requests\WithdrawalRequest;
use App\Services\Accounts\AccountBalanceService;
use App\Support\ErrorMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\DeactivateAccountRequest;
use App\Services\Accounts\AccountStatusService;
use Closure;
use DomainException;

use Carbon\Carbon;



class AccountController extends Controller
{

    public array $paymentMethods = [
        'cash' => 'Cash',
        'mobile_money' => 'Mobile Money',
        'bank_transfer' => 'Bank Transfer',
        'cheque' => 'Cheque'
    ];

    /**
     * Display a listing of accounts
     */
    public function index(Request $request): Response
    {
        $query = Account::with(['member.user', 'transactions' => function ($q) {
            $q->latest()->limit(3);
        }])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('account_number', 'like', "%{$search}%")
                        ->orWhereHas('member', function ($memberQuery) use ($search) {
                            $memberQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('membership_id', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->account_type, function ($query, $type) {
                $query->where('account_type', $type);
            })
            ->when($request->status, function ($query, $status) {
                $active = $status === 'active';
                $query->where('is_active', $active);
            })
            ->when($request->sortBy, function ($query, $sortBy) use ($request) {
                $direction = $request->sortDirection ?? 'desc';
                $query->orderBy($sortBy, $direction);
            }, function ($query) {
                $query->orderBy('created_at', 'desc');
            });

        $accounts = $query->paginate(20)->withQueryString();

        return Inertia::render('Accounts/Index', [
            'accounts' => $accounts,
            'filters' => $request->only(['search', 'account_type', 'status', 'sortBy', 'sortDirection']),
            'stats' => [
                'total_accounts' => Account::count(),
                'active_accounts' => Account::where('is_active', true)->count(),
                'total_balance' => Account::where('is_active', true)->sum('balance'),
                'share_capital_balance' => Account::where('account_type', 'share_capital')->sum('balance'),
                'share_deposits_balance' => Account::where('account_type', 'share_deposits')->sum('balance'),
            ],
            'accountTypes' => [
                'share_capital'   => 'Share Capital',
                'share_deposits'  => 'Share Deposits',
                'dividend'        => 'Dividend Payout',
                'loan_outstanding' => 'Loan Outstanding'
            ]
        ]);
    }

    /**
     * Show the form for creating a new account
     */
    public function create(): Response
    {
        return Inertia::render('Accounts/Create', [
            'members' => Member::with('user')
                ->where('membership_status', 'active')
                ->get()
                ->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'name' => $member->first_name . ' ' . $member->last_name,
                        'membership_id' => $member->membership_id,
                        'email' => $member->user->email,
                    ];
                }),
            'accountTypes' => [
                'share_capital'   => 'Share Capital',
                'share_deposits'  => 'Share Deposits',
                'dividend'        => 'Dividend Payout',
                'loan_outstanding' => 'Loan Outstanding'
            ]
        ]);
    }

    /**
     * Store a newly created account
     */
    public function store(StoreAccountRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $existingAccount = Account::where('member_id', $request->member_id)
                ->where('account_type', $request->account_type)
                ->first();

            if ($existingAccount) {
                return back()->withErrors(['account_type' => 'Member already has this account type']);
            }

            $account = Account::create([
                'member_id' => $request->member_id,
                'account_number' => $this->generateAccountNumber($request->account_type),
                'account_type' => $request->account_type,
                'balance' => 0,
                'available_balance' => 0,
                'is_active' => true,
            ]);

            Transaction::create([
                'transaction_id' => $this->generateTransactionId(),
                'account_id' => $account->id,
                'member_id' => $request->member_id,
                'transaction_type' => 'account_opening',
                'amount' => 0,
                'balance_before' => 0,
                'balance_after' => 0,
                'description' => "Account opening - {$account->account_type} account",
                'status' => 'completed',
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            DB::commit();

            return redirect()->route('accounts.show', $account)
                ->with('success', 'Account created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create account: ' . ErrorMessage::from($e)]);
        }
    }

    /**
     * Display the specified account
     */
    public function show(Account $account): Response
    {
        $account->load([
            'member.user',
            'transactions' => function ($query) {
                $query->with('processedBy')->latest()->limit(20);
            }
        ]);

        return Inertia::render('Accounts/Show', [
            'account' => $account,
            'recentTransactions' => $account->transactions,
            'stats' => [
                'total_deposits' => $account->transactions()
                    ->whereIn('transaction_type', ['deposit', 'share_purchase', 'share_transfer_in'])
                    ->where('status', 'completed')
                    ->sum('amount'),
                'total_withdrawals' => $account->transactions()
                    ->whereIn('transaction_type', ['withdrawal', 'share_sale', 'share_transfer_out'])
                    ->where('status', 'completed')
                    ->sum('amount'),
                'transaction_count' => $account->transactions()->count(),
                'last_transaction' => $account->last_transaction_at,
            ]
        ]);
    }

    /**
     * Show the form for editing the specified account
     */
    public function edit(Account $account): Response
    {
        $account->load('member.user');

        return Inertia::render('Accounts/Edit', [
            'account' => $account,
            'accountTypes' => [
                'share_capital'   => 'Share Capital',
                'share_deposits'  => 'Share Deposits',
                'loan_outstanding' => 'Loan Outstanding'
            ]
        ]);
    }

    /**
     * Update the specified account
     */
    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        try {
            $account->update($request->validated());

            return redirect()->route('accounts.show', $account)
                ->with('success', 'Account updated successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update account: ' . ErrorMessage::from($e)]);
        }
    }

    /**
     * Remove the specified account
     */
    public function destroy(Account $account): RedirectResponse
    {
        try {
            if ($account->balance > 0) {
                return back()->withErrors(['error' => 'Cannot delete account with balance']);
            }

            if ($account->transactions()->where('status', 'pending')->exists()) {
                return back()->withErrors(['error' => 'Cannot delete account with pending transactions']);
            }

            DB::beginTransaction();

            Transaction::create([
                'transaction_id' => $this->generateTransactionId(),
                'account_id' => $account->id,
                'member_id' => $account->member_id,
                'transaction_type' => 'account_closure',
                'amount' => 0,
                'balance_before' => 0,
                'balance_after' => 0,
                'description' => "Account closure - {$account->account_type} account",
                'status' => 'completed',
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            $account->update(['is_active' => false]);

            DB::commit();

            return redirect()->route('accounts.index')
                ->with('success', 'Account closed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to close account: ' . ErrorMessage::from($e)]);
        }
    }

    /**
     * Show deposit form
     */
    public function showDeposit(Account $account): Response
    {
        return Inertia::render('Accounts/Deposit', [
            'account' => $account->load('member.user'),
            'paymentMethods' => $this->paymentMethods
        ]);
    }

    // Deactivates an account with a recorded reason.
    public function deactivate(DeactivateAccountRequest $request, Account $account, AccountStatusService $statuses): RedirectResponse
    {
        return $this->changeStatus(
            fn() => $statuses->deactivate($account, Auth::user(), $request->validated('reason')),
            'The account was deactivated.'
        );
    }

    // Reactivates an inactive account.
    public function activate(Account $account, AccountStatusService $statuses): RedirectResponse
    {
        return $this->changeStatus(fn() => $statuses->activate($account, Auth::user()), 'The account was activated.');
    }

    // Runs an account status change and returns its message, or the domain error it raised.
    private function changeStatus(Closure $change, string $success): RedirectResponse
    {
        try {
            $change();
        } catch (DomainException $e) {
            return back()->withErrors(['account' => $e->getMessage()]);
        }

        return back()->with('success', $success);
    }

    /**
     * Process deposit
     */
    public function deposit(DepositRequest $request, Account $account): RedirectResponse
    {
        try {

            if (!in_array($account->account_type, ['share_deposits', 'share_capital'])) {
                return back()->withErrors([
                    'error' => 'Deposits are only allowed for Share Deposits or Share Capital accounts'
                ]);
            }

            DB::beginTransaction();

            $transactionType = $account->account_type === 'share_capital' ? 'share_capital_contribution' : 'deposit';

            $description = $request->description ??
                ($account->account_type === 'share_capital' ? 'Share capital contribution' : 'Monthly share deposit');

            Transaction::create([
                'transaction_id' => $this->generateTransactionId(),
                'account_id' => $account->id,
                'member_id' => $account->member_id,
                'transaction_type' => $transactionType,
                'amount' => $request->amount,
                'balance_before' => $account->balance,
                'balance_after' => $account->balance,
                'description' => $description,
                'payment_method' => $request->payment_method,
                'payment_reference' => $request->payment_reference,
                'status' => 'pending',
                'processed_by' => null,
                'processed_at' => null,
                'created_by' => Auth::id()
            ]);

            DB::commit();

            return redirect()
                ->route('accounts.show', $account)
                ->with('success', 'Deposit submitted and is awaiting verification');
        } catch (\Exception $e) {

            DB::rollBack();

            return back()->withErrors([
                'error' => 'Failed to submit deposit: ' . ErrorMessage::from($e)
            ]);
        }
    }



    /**
     * Show withdrawal form
     */
    public function showWithdrawal(Account $account): Response
    {
        return Inertia::render('Accounts/Withdrawal', [
            'account' => $account->load('member.user'),
            'paymentMethods' => $this->paymentMethods
        ]);
    }


    /**
     * Process withdrawal
     */
    public function withdrawal(WithdrawalRequest $request, Account $account, AccountBalanceService $balances): RedirectResponse
    {
        try {
            $type = $account->account_type === 'share_capital' ? 'share_sale' : 'withdrawal';

            $balances->requestPending($account->id, $type, $request->amount, [
                'description'       => $request->description ?? "Withdrawal from {$account->account_type} account",
                'payment_method'    => $request->payment_method,
                'payment_reference' => $request->payment_reference,
            ], Auth::user());

            return redirect()->route('accounts.show', $account)->with('success', 'Withdrawal submitted for approval.');
        } catch (\DomainException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['error' => 'Failed to submit withdrawal. Please try again or contact support.']);
        }
    }

    /**
     * Show share transfer form for share capital only
     */
    public function showShareTransfer(Account $account)
    {
        if ($account->account_type !== 'share_capital') {
            return redirect()->route('accounts.show', $account)
                ->with('error', 'Share transfer is only available for Share Capital accounts');
        }

        return Inertia::render('Accounts/ShareTransfer', [
            'account' => $account->load('member.user'),
            'members' => Member::with('user')
                ->where('membership_status', 'active')
                ->where('id', '!=', $account->member_id)
                ->get()
                ->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'name' => $member->first_name . ' ' . $member->last_name,
                        'membership_id' => $member->membership_id,
                    ];
                })
        ]);
    }

    /**
     * Process share transfer for exiting members
     */
    public function shareTransfer(ShareTransferRequest $request, Account $account): RedirectResponse
    {
        try {
            if ($account->account_type !== 'share_capital') {
                return back()->withErrors(['error' => 'Share transfer is only available for Share Capital accounts']);
            }

            DB::beginTransaction();

            $data = $request->validated();
            $amount = $data->amount;
            $recipientMember = Member::findOrFail($data->recipient_member_id);

            if ($account->balance < $amount) {
                return back()->withErrors(['amount' => 'Insufficient balance']);
            }

            $recipientAccount = Account::firstOrCreate([
                'member_id' => $recipientMember->id,
                'account_type' => 'share_capital',
            ], [
                'account_number' => $this->generateAccountNumber('share_capital'),
                'balance' => 0,
                'available_balance' => 0,
                'is_active' => true,
            ]);

            $senderBalanceBefore = $account->balance;
            $senderBalanceAfter = $senderBalanceBefore - $amount;

            Transaction::create([
                'transaction_id' => $this->generateTransactionId(),
                'account_id' => $account->id,
                'member_id' => $account->member_id,
                'transaction_type' => 'share_transfer_out',
                'amount' => $amount,
                'balance_before' => $senderBalanceBefore,
                'balance_after' => $senderBalanceAfter,
                'description' => "Share capital transfer to {$recipientMember->first_name} {$recipientMember->last_name} - Member exiting",
                'payment_method' => 'system_transfer',
                'payment_reference' => "TRANSFER-{$recipientMember->membership_id}",
                'status' => 'completed',
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            $account->update([
                'balance' => $senderBalanceAfter,
                'available_balance' => $senderBalanceAfter,
                'last_transaction_at' => now(),
            ]);

            $recipientBalanceBefore = $recipientAccount->balance;
            $recipientBalanceAfter = $recipientBalanceBefore + $amount;

            Transaction::create([
                'transaction_id' => $this->generateTransactionId(),
                'account_id' => $recipientAccount->id,
                'member_id' => $recipientMember->id,
                'transaction_type' => 'share_purchase',
                'amount' => $amount,
                'balance_before' => $recipientBalanceBefore,
                'balance_after' => $recipientBalanceAfter,
                'description' => "Share capital purchase from exiting member {$account->member->first_name} {$account->member->last_name}",
                'payment_method' => 'system_transfer',
                'payment_reference' => "TRANSFER-{$account->member->membership_id}",
                'status' => 'completed',
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            $recipientAccount->update([
                'balance' => $recipientBalanceAfter,
                'available_balance' => $recipientBalanceAfter,
                'last_transaction_at' => now(),
            ]);

            DB::commit();

            return redirect()->route('accounts.show', $account)
                ->with('success', 'Share capital transfer completed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process share transfer: ' . ErrorMessage::from($e)]);
        }
    }

    // Account's statement
    public function statement(int $id)
    {
        $account = Account::with(['member', 'transactions' => function ($q) {
            $q->orderBy('date', 'desc');
        }])->findOrFail($id);

        return Inertia::render('Accounts/Statement', [
            'account' => $account,
            'transactions' => $account->transactions
        ]);
    }

    // Individual Account's statement
    public function myStatement(int $memberId, int $accountId)
    {
        $loggedInMemberId = Auth::user()->member->id ?? null;

        if ($loggedInMemberId != $memberId) {
            abort(403, "You cannot view other members' accounts.");
        }

        $from = request()->query('from') ?? Carbon::now()->subDays(30)->toDateString();
        $to   = request()->query('to') ?? Carbon::now()->toDateString();

        $account = Account::where('id', $accountId)
            ->where('member_id', $memberId)
            ->with(['member', 'transactions' => function ($query) use ($from, $to) {
                $query->whereBetween('created_at', [
                    $from . ' 00:00:00',
                    $to . ' 23:59:59'
                ])->orderBy('created_at', 'desc');
            }])->firstOrFail();

        return Inertia::render('Accounts/Statement', [
            'account' => $account,
            'transactions' => $account->transactions,
            'period' => [
                'from' => $from,
                'to' => $to,
            ]
        ]);
    }

    /**
     * Generate PDF of the statement for the selected period
     */
    public function statementPdf(Request $request, int $accountId)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $memberId = Auth::user()->member->id ?? null;

        $from = $request->from ?? Carbon::now()->subDays(30)->toDateString();
        $to = $request->to ?? Carbon::now()->toDateString();

        $account = Account::where('id', $accountId)
            ->where('member_id', $memberId)
            ->with(['member', 'transactions' => function ($q) use ($from, $to) {
                $q->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
                    ->orderBy('created_at', 'desc');
            }])->firstOrFail();

        $pdf = Pdf::loadView('accounts.pdf.statement', [
            'account' => $account,
            'transactions' => $account->transactions,
            'period' => ['from' => $from, 'to' => $to],
        ])
            ->setPaper('A4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true);

        return $pdf->stream("statement-{$account->account_number}.pdf");
    }
    /**
     * Get account transactions
     */
    public function transactions(Account $account, Request $request): Response
    {
        $query = $account->transactions()
            ->with('processedBy')
            ->when($request->transaction_type, function ($query, $type) {
                $query->where('transaction_type', $type);
            })->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })->when($request->date_from, function ($query, $date) {
                $query->whereDate('created_at', '>=', $date);
            })->when($request->date_to, function ($query, $date) {
                $query->whereDate('created_at', '<=', $date);
            })->latest();

        $transactions = $query->paginate(15)->withQueryString();

        return Inertia::render('Accounts/Transactions', [
            'account' => $account->load('member.user'),
            'transactions' => $transactions,
            'filters' => $request->only(['transaction_type', 'status', 'date_from', 'date_to']),
            'transactionTypes' => [
                'deposit' => 'Deposit',
                'withdrawal' => 'Withdrawal',
                'share_purchase' => 'Share Purchase',
                'share_sale' => 'Share Sale',
                'share_transfer_in' => 'Share Transfer In',
                'share_transfer_out' => 'Share Transfer Out',
                'loan_disbursement' => 'Loan Disbursement',
                'loan_repayment' => 'Loan Repayment',
                'dividend_payment' => 'Dividend Payment',
                'account_opening' => 'Account Opening',
                'account_closure' => 'Account Closure',
            ],
            'statuses' => [
                'pending' => 'Pending',
                'completed' => 'Completed',
                'failed' => 'Failed',
                'reversed' => 'Reversed',
            ]
        ]);
    }

    /**
     * Generate account number
     */
    private function generateAccountNumber(string $accountType): string
    {
        $prefix = match ($accountType) {
            'share_capital' => 'SHC',
            'share_deposits' => 'SHD',
            default => 'ACC'
        };

        do {
            $number = $prefix . str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
        } while (Account::where('account_number', $number)->exists());

        return $number;
    }

    /**
     * Generate transaction ID
     */
    private function generateTransactionId(): string
    {
        do {
            $id = 'TXN' . date('Ymd') . str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (Transaction::where('transaction_id', $id)->exists());

        return $id;
    }
}
