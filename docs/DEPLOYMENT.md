# SEPU SACCO: deployment guide

## Requirements
PHP 8.2+ (mbstring, pdo_mysql, gd, zip, bcmath, intl, xml), MariaDB 10.4+/MySQL 8, Node 20+, Composer 2, a web server pointing at `public/`, HTTPS.

## First install
1. `git clone <repo> /var/www/sepu && cd /var/www/sepu`
2. `composer install --no-dev --optimize-autoloader`
3. `cp .env.example .env`, then fill it in. Set `SEPU_ADMIN_EMAIL` and `SEPU_ADMIN_PASSWORD` before seeding.
4. `php artisan key:generate`
5. `php artisan migrate --force`
6. `php artisan db:seed --force` (admin, settings, chart of accounts, loan products)
7. `php artisan storage:link`
8. `npm ci && npm run build`
9. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
10. `chown -R www-data:www-data storage bootstrap/cache`

## Background work (required)
- Queue worker: run under Supervisor (see `deploy/supervisor-sepu-worker.conf`).
- Scheduler: one cron line (see `deploy/crontab`). It runs the overdue-loan check daily at 01:00 and the monthly reports on the 1st at 02:00.
- Monthly deposits, loan repayments, loan disbursements and dividend payments are run by staff from the Schedule screens.

## Before go-live
1. Create at least two admin users. Maker-checker is on, so nobody can approve or reverse their own entries.
2. Set the Admin Settings pages (financial, loan, notification, security).
3. Import legacy deposits and share capital, oldest year first (Members > Import deposits).
4. Create the loan migration batch: validate, submit, accounts verification, approval, process.
5. Run the checks below and fix anything they report.
6. M-Pesa stays off (`SEPU_MPESA_ENABLED=false`); payments are recorded manually.

## Checks to run after imports and after every deploy
- `php artisan sepu:ledger-check` (ledger agrees with account balances)
- `php artisan sepu:balance-history-check` (each account balance agrees with its transaction history; dividends depend on this)
- `php artisan test` on a staging copy.

One-off commands for a database that already holds data from before those features existed (skip on a fresh install):
`php artisan sepu:backfill-guarantee-locks` and `php artisan sepu:secure-loan-documents`.

## Updating
1. `php artisan down`
2. `git pull`, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`
3. `php artisan migrate --force`
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. `php artisan queue:restart`
6. `php artisan up`

## Backups
Run `deploy/backup.sh` nightly from cron. It dumps the database and archives `storage/app`. Copy the output off the server. Test a restore on a spare machine before go-live.

## Security checklist
`APP_DEBUG=false`, HTTPS only, `SESSION_SECURE_COOKIE=true`, strong admin password changed on first login, database user limited to this schema, `.env` not readable by the web server user's group, server timezone and `APP_TIMEZONE` set to Africa/Nairobi.