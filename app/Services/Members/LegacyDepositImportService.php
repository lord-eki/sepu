<?php

namespace App\Services\Members;

use App\Models\Account;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Accounts\AccountNumberGenerator;
use App\Services\Accounts\LedgerService;
use App\Services\Audit\AuditRecorder;
use App\Support\ErrorMessage;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class LegacyDepositImportService
{
    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'april' => 4, 'may' => 5, 'june' => 6,
        'july' => 7, 'aug' => 8, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];

    public function __construct(
        private AccountBalanceService $balances,
        private LedgerService $ledger,
        private AccountNumberGenerator $numbers,
        private AuditRecorder $audit,
    ) {}

    // Imports every row of the spreadsheet and returns a summary with per-row errors.
    public function import(string $path, int $year, User $by): array
    {
        [$headers, $rows] = $this->readSheet($path);
        $columns = $this->columns($headers);
        $summary = ['members' => 0, 'deposits' => 0, 'shares' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];

        foreach ($rows as $offset => $row) {
            $rowNumber = $offset + 2;
            $name = trim((string) ($row[$columns['name']] ?? ''));

            if ($name === '') {
                $summary['skipped']++;
                $summary['errors'][] = ['row' => $rowNumber, 'name' => 'Unknown Member', 'errors' => ['Name is missing']];

                continue;
            }

            try {
                $member = $this->findMember($name, $this->text($row, $columns['membership_id']));
                $recorded = $this->importRow($member, $this->amount($row, $columns['shares']), $this->monthlyAmounts($row, $columns['months']), $year, $by);

                if ($recorded['shares'] + $recorded['deposits'] === 0) {
                    $summary['skipped']++;
                    $summary['errors'][] = ['row' => $rowNumber, 'name' => $name, 'errors' => ['Nothing new to import (no amounts, or already imported)']];

                    continue;
                }

                $summary['members']++;
                $summary['deposits'] += $recorded['deposits'];
                $summary['shares'] += $recorded['shares'];
            } catch (DomainException $e) {
                $summary['failed']++;
                $summary['errors'][] = ['row' => $rowNumber, 'name' => $name, 'errors' => [$e->getMessage()]];
            } catch (Throwable $e) {
                report($e);
                $summary['failed']++;
                $summary['errors'][] = ['row' => $rowNumber, 'name' => $name, 'errors' => [ErrorMessage::from($e)]];
            }
        }

        $this->audit->record('legacy_deposits_imported', $by, $by, [], ['year' => $year] + array_diff_key($summary, ['errors' => true]));

        return $summary;
    }

    // Reads the first sheet into normalised headers and the non-empty data rows, keeping their row positions.
    private function readSheet(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $rows = $sheet->rangeToArray('A1:' . $sheet->getHighestDataColumn() . $sheet->getHighestDataRow());

        $headers = array_map(fn ($header) => trim(strtolower(str_replace(' ', '_', (string) $header))), array_shift($rows));

        $rows = array_filter($rows, fn ($row) => !empty(array_filter($row, fn ($cell) => !is_null($cell) && trim((string) $cell) !== '')));

        return [$headers, $rows];
    }

    // Locates the name, optional membership ID, shares and month columns.
    private function columns(array $headers): array
    {
        $name = null;

        foreach (['name', 'no._name', 'no.name'] as $candidate) {
            $found = array_search($candidate, $headers, true);

            if ($found !== false) {
                $name = $found;
                break;
            }
        }

        if ($name === null) {
            foreach ($headers as $index => $header) {
                if (str_contains($header, 'name')) {
                    $name = $index;
                    break;
                }
            }
        }

        if ($name === null) {
            throw new DomainException('Name column not found in spreadsheet');
        }

        $months = [];

        foreach ($headers as $index => $header) {
            if (isset(self::MONTHS[$header])) {
                $months[self::MONTHS[$header]] = $index;
            }
        }

        ksort($months);

        $shares = array_search('shares', $headers, true);
        $membershipId = array_search('membership_id', $headers, true);

        if (!$months && $shares === false) {
            throw new DomainException('No shares or month (JAN to DEC) columns found in spreadsheet');
        }

        return [
            'name' => $name,
            'membership_id' => $membershipId === false ? null : $membershipId,
            'shares' => $shares === false ? null : $shares,
            'months' => $months,
        ];
    }

    // Reads a cell as trimmed text, or null when the column or value is missing.
    private function text(array $row, ?int $index): ?string
    {
        $value = $index === null ? '' : trim((string) ($row[$index] ?? ''));

        return $value === '' ? null : $value;
    }

    // Reads a cell as a positive amount, or null when empty or not above zero.
    private function amount(array $row, ?int $index): ?float
    {
        if ($index === null) {
            return null;
        }

        $cleaned = preg_replace('/[^0-9.]/', '', (string) ($row[$index] ?? ''));
        $value = $cleaned === '' ? 0.0 : round((float) $cleaned, 2);

        return $value > 0 ? $value : null;
    }

    // Collects the positive deposit amounts of a row, keyed by month number in calendar order.
    private function monthlyAmounts(array $row, array $monthColumns): array
    {
        $amounts = [];

        foreach ($monthColumns as $month => $index) {
            $amount = $this->amount($row, $index);

            if ($amount) {
                $amounts[$month] = $amount;
            }
        }

        return $amounts;
    }

    // Finds the one member a row refers to and refuses to guess when several could match.
    private function findMember(string $name, ?string $membershipId): Member
    {
        if ($membershipId) {
            return Member::where('membership_id', $membershipId)->first()
                ?? throw new DomainException("No member has membership ID {$membershipId}");
        }

        $tokens = preg_split('/\s+/', strtoupper(trim($name)));
        $first = $tokens[0];
        $last = end($tokens);
        $middle = trim(str_replace('.', '', implode(' ', array_slice($tokens, 1, -1))));

        $candidates = Member::whereRaw('UPPER(first_name) = ?', [$first])
            ->whereRaw('UPPER(last_name) = ?', [$last])
            ->get();

        if ($candidates->count() > 1 && $middle !== '') {
            $candidates = $candidates
                ->filter(fn (Member $m) => $m->middle_name && str_starts_with(strtoupper($m->middle_name), $middle))
                ->values();
        }

        if ($candidates->isEmpty()) {
            throw new DomainException('Member not found in system');
        }

        if ($candidates->count() > 1) {
            throw new DomainException("Several members ({$candidates->count()}) match this name; add a membership_id column to identify the member");
        }

        return $candidates->first();
    }

    // Records one member's opening share capital and monthly deposits atomically.
    private function importRow(Member $member, ?float $shares, array $monthly, int $year, User $by): array
    {
        return DB::transaction(function () use ($member, $shares, $monthly, $year, $by) {
            $shareAccount = $this->account($member, 'share_capital', 'S');
            $depositAccount = $this->account($member, 'share_deposits', 'D');
            $recorded = ['shares' => 0, 'deposits' => 0];

            if ($shares && !$this->shareOpeningExists($shareAccount)) {
                $this->record($shareAccount, $shares, 'share_capital_contribution', "Initial share capital - Opening balance {$year}", Carbon::create($year, 1, 1), "import:{$year}:shares:{$shareAccount->id}", $by);
                $recorded['shares'] = 1;
            }

            foreach ($monthly as $month => $amount) {
                if ($this->depositExists($depositAccount, $year, $month)) {
                    continue;
                }

                $date = Carbon::create($year, $month, 1);

                $this->record($depositAccount, $amount, 'deposit', 'Monthly deposit - ' . strtoupper($date->format('M')) . " {$year}", $date, "import:{$year}:{$month}:deposit:{$depositAccount->id}", $by);
                $recorded['deposits']++;
            }

            return $recorded;
        });
    }

    // Returns the member's account of the type, creating it when missing.
    private function account(Member $member, string $type, string $suffix): Account
    {
        return Account::firstOrCreate(
            ['member_id' => $member->id, 'account_type' => $type],
            ['account_number' => $this->numbers->next('SEPU', $suffix), 'balance' => 0, 'available_balance' => 0, 'is_active' => true]
        );
    }

    // Tells whether an opening share balance was already imported for the account.
    private function shareOpeningExists(Account $account): bool
    {
        return Transaction::where('account_id', $account->id)
            ->whereIn('transaction_type', ['deposit', 'share_capital_contribution'])
            ->where('description', 'like', '%Opening balance%')
            ->exists();
    }

    // Tells whether the account already has a deposit in that month, from an earlier import or a live run.
    private function depositExists(Account $account, int $year, int $month): bool
    {
        return Transaction::where('account_id', $account->id)
            ->where('transaction_type', 'deposit')
            ->whereYear('processed_at', $year)
            ->whereMonth('processed_at', $month)
            ->exists();
    }

    // Credits the account on its historical date and books the matching opening-balance journal entry.
    private function record(Account $account, float $amount, string $type, string $description, Carbon $date, string $key, User $by): void
    {
        $latest = Transaction::where('account_id', $account->id)
            ->whereIn('status', ['completed', 'reversed'])
            ->max('processed_at');

        if ($latest && Carbon::parse($latest)->gt($date)) {
            throw new DomainException('This account already has transactions after ' . $date->toDateString() . '; import older years first.');
        }

        $transaction = $this->balances->credit($account->id, $amount, [
            'transaction_type' => $type,
            'description' => $description,
            'processed_by' => $by->id,
            'created_by' => $by->id,
            'posted_at' => $date,
            'idempotency_key' => $key,
            'metadata' => ['source' => 'legacy_import', 'year' => $date->year],
        ]);

        $creditRole = $account->account_type === 'share_capital' ? 'share_capital' : 'member_deposits';

        $entry = $this->ledger->post([
            ['account' => 'opening_balance', 'type' => 'debit', 'amount' => $amount, 'description' => $description],
            ['account' => $creditRole, 'type' => 'credit', 'amount' => $amount, 'description' => $description],
        ], $description, $transaction, "{$key}:journal", $by->id, $date->toDateString());

        $transaction->update(['journal_entry_id' => $entry->id]);
    }
}