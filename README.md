# SEPU SACCO Management System

A web application for running a savings and credit cooperative (SACCO): members, savings and share accounts, loans, dividends, budgets, payment vouchers, an accounting chart, reporting, and M-Pesa payments.

## Features

- **Members**: registration and approval workflow, next of kin, documents, bulk import/export, member self-service portal
- **Accounts**: share deposits and share capital accounts, deposits and withdrawals, share transfers, account statements (PDF)
- **Loans**: loan products, public loan calculator, applications with guarantors, review, approval, disbursement, repayment schedules, repayment recording, arrears tracking
- **Loan migration**: batch import of legacy loans with validation, review and approval before posting
- **Dividends**: calculation, preview, approval, distribution to member accounts
- **Finance**: chart of accounts, budgets with variance reports, payment vouchers (submit, approve, pay, PDF)
- **Schedules**: monthly deposits, loan repayments, loan disbursements and dividend payments run in batches
- **M-Pesa**: STK push deposits, B2C payouts for approved withdrawals, secured callbacks
- **Reports**: financial statements, member, loan, transaction and regulatory reports, custom builder, exports
- **Notifications**: in-app, email and SMS, with bulk messaging

## Roles

| Role | Typical responsibilities |
|---|---|
| `admin` | Everything, including system users, settings and backups |
| `management` | Approvals (loans, budgets, vouchers), member status, reports |
| `accountant` | Transactions, schedules, repayments, vouchers, accounts |
| `loan_officer` | Loan applications and member records |
| `member` | Own profile, accounts, loans, dividends, statements, deposits and withdrawal requests |

Access is enforced by `role:` middleware on routes, Gates in `AppServiceProvider` (for example `approve-loans`, `process-transactions`), and object-level checks in controllers.

## Tech stack

- PHP 8.2+, Laravel 12
- Inertia.js 2 with Vue 3, Tailwind CSS, Ziggy for named routes in JavaScript
- MySQL or MariaDB (any database Laravel supports)
- Laravel Sanctum, DomPDF (PDF statements and vouchers), PhpSpreadsheet (Excel import/export)
- Pest for tests, Pint for code style, Laravel Nightwatch for monitoring

## Requirements

- PHP 8.2+ with the `bcmath`, `ctype`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `xml` and `zip` extensions
- Composer 2
- Node.js 20+ and npm
- MySQL 8 / MariaDB 10.6+
- A public HTTPS domain for M-Pesa callbacks (use a tunnel such as ngrok in development)



## Scheduler and queues

Add the scheduler to cron:

```cron
* * * * * cd /path/to/sepu && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled work (see `routes/console.php`):

- `CheckOverdueLoansJob`: daily, marks overdue installments and applies penalties
- `GenerateReportsJob`: monthly financial summary

Run a queue worker for notifications and jobs (use Supervisor or systemd in production):

```bash
php artisan queue:work --tries=3 --timeout=90
```

Typical flows:

1. **Member deposit**: via M-Pesa STK push (credited automatically when the callback is verified), or submitted with a payment reference and approved by staff after verifying the payment.
2. **Member withdrawal**: member submits a request, staff approve it (the balance is rechecked at approval), and mobile-money withdrawals can then be paid out via M-Pesa B2C. A definite B2C failure reverses the debit automatically; an ambiguous result is flagged for staff.
3. **Loan repayment, payroll members**: the employer's deduction summary is the source. The accountant records repayments for members who have been deducted, using **Record repayment** on the loan's repayments page.
4. **Loan repayment, non-payroll members**: the member's monthly cash deposit first lands in their deposits account once the accountant confirms it. The accountant then runs the loan-repayment schedule, which moves the amount from the deposits account to the loan.
5. **Dividends**: calculated per member from share capital and deposits, approved, then distributed to member accounts.


## Testing

```bash
php artisan test
```

Recommended checks before every release:

```bash
./vendor/bin/pint --test        # code style
php artisan test                # includes a guard that every route has a controller method
php artisan route:list          # sanity check
```


## Security notes

- Every route is behind `auth` unless it is intentionally public (home, about, terms, contact, loan calculator, and the secret-token M-Pesa callbacks).
- Sensitive actions (approving loans, disbursing, posting transactions, resetting passwords, running schedules) require specific roles or Gates.
- M-Pesa callbacks are matched to a pending transaction by Safaricom's checkout/conversation id, verified for amount and receipt uniqueness, and are idempotent.
- Report vulnerabilities privately to the maintainers rather than opening a public issue.

## License

Proprietary. All rights reserved. MIT Licensing
