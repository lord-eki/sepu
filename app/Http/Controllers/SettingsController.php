<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSettingsRequest;
use App\Http\Requests\UpdateFinancialSettingsRequest;
use App\Http\Requests\UpdateLoanSettingsRequest;
use App\Http\Requests\UpdateNotificationSettingRequest;
use App\Http\Requests\UpdateSaccoRulesRequest;
use App\Http\Requests\UpdateSecuritySettingRequest;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Services\Settings\SaccoRules;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SettingsController extends Controller
{
    /**
     * Display the settings overview page
     */
    public function index()
    {
        $settings = $this->getSettingsGrouped();

        return Inertia::render('Admin/Settings/Index', [
            'settings' => $settings,
            'lastBackup' => $this->getLastBackupInfo(),
            'systemInfo' => $this->getSystemInfo(),
            'recentActivity' => $this->getRecentActivity(),
        ]);
    }

    /**
     * Display general settings
     */
    public function general()
    {
        $settings = SystemSetting::where('group', 'general')
            ->where('is_public', true)
            ->get()
            ->keyBy('key');

        return Inertia::render('Admin/Settings/General', [
            'settings' => $settings,
            'currencies' => $this->getCurrencies(),
            'timezones' => $this->getTimezones(),
            'languages' => $this->getLanguages(),
        ]);
    }

    // Saves the general settings and replaces the logo or favicon when a new file is uploaded.
    public function updateGeneral(StoreSettingsRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request) {
            $booleanFields = [
                'maintenance_mode',
                'member_registration_open',
                'auto_generate_member_id',
                'require_email_verification',
                'require_phone_verification',
            ];

            foreach ($booleanFields as $field) {
                $validated[$field] = $request->boolean($field);
            }

            foreach ($validated as $key => $value) {
                if (is_null($value)) {
                    continue;
                }

                if (in_array($key, ['logo', 'favicon'], true)) {
                    $this->replaceUploadedSetting($request, $key);

                    continue;
                }

                $existing = SystemSetting::where('key', $key)->first();

                if (! $existing || $existing->value != $value) {
                    $this->updateSetting($key, $value, 'general');
                }
            }

            $this->logActivity('general_settings_updated', 'General settings updated');
        });

        return redirect()->back()->with('success', 'General settings updated successfully.');
    }

    // Stores a newly uploaded settings image and deletes the one it replaces.
    private function replaceUploadedSetting(StoreSettingsRequest $request, string $key): void
    {
        if (! $request->hasFile($key)) {
            return;
        }

        $old = SystemSetting::where('key', $key)->first();

        if ($old && $old->value) {
            Storage::disk('public')->delete($old->value);
        }

        $this->updateSetting($key, $request->file($key)->store('settings', 'public'), 'general');
    }

    /**
     * Display financial settings
     */
    public function financial()
    {
        $settings = SystemSetting::where('group', 'financial')
            ->get()
            ->keyBy('key');

        return Inertia::render('Admin/Settings/Financial', [
            'settings' => $settings,
            'accountTypes' => $this->getAccountTypes(),
            'interestCalculationMethods' => $this->getInterestCalculationMethods(),
        ]);
    }

    /**
     * Update financial settings
     */
    public function updateFinancial(UpdateFinancialSettingsRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                $this->updateSetting($key, $value, 'financial');
            }

            $this->logActivity('financial_settings_updated', 'Financial settings updated');
        });

        return redirect()->back()->with('success', 'Financial settings updated successfully.');
    }

    /**
     * Display loan settings
     */
    public function loan()
    {
        $settings = SystemSetting::where('group', 'loan')
            ->get()
            ->keyBy('key');

        return Inertia::render('Admin/Settings/Loan', [
            'settings' => $settings,
            'loanStatuses' => $this->getLoanStatuses(),
            'repaymentFrequencies' => $this->getRepaymentFrequencies(),
        ]);
    }

    // Shows the membership and loan rules that decide who can be activated and who can borrow.
    public function membershipRules(SaccoRules $rules)
    {
        return Inertia::render('Admin/Settings/Rules', ['rules' => $rules->all()]);
    }

    // Saves the membership and loan rules.
    public function updateMembershipRules(UpdateSaccoRulesRequest $request)
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated() as $key => $value) {
                $this->updateSetting($key, $value, 'rules');
            }

            $this->logActivity('sacco_rules_updated', 'Membership and loan rules updated');
        });

        return redirect()->back()->with('success', 'Rules updated successfully.');
    }

    /**
     * Update loan settings
     */
    public function updateLoan(UpdateLoanSettingsRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                $this->updateSetting($key, $value, 'loan');
            }

            $this->logActivity('loan_settings_updated', 'Loan settings updated');
        });

        return redirect()->back()->with('success', 'Loan settings updated successfully.');
    }

    /**
     * Display notification settings
     */
    public function notification()
    {
        $settings = SystemSetting::where('group', 'notification')
            ->get()
            ->keyBy('key');

        return Inertia::render('Admin/Settings/Notification', [
            'settings' => $settings,
            'notificationChannels' => $this->getNotificationChannels(),
            'notificationTypes' => $this->getNotificationTypes(),
        ]);
    }

    /**
     * Update notification settings
     */
    public function updateNotification(UpdateNotificationSettingRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                $this->updateSetting($key, $value, 'notification');
            }

            $this->logActivity('notification_settings_updated', 'Notification settings updated');
        });

        return redirect()->back()->with('success', 'Notification settings updated successfully.');
    }

    /**
     * Display security settings
     */
    public function security()
    {
        $settings = SystemSetting::where('group', 'security')
            ->get()
            ->keyBy('key');

        return Inertia::render('Admin/Settings/Security', [
            'settings' => $settings,
            'sessionLifetime' => config('session.lifetime'),
            'recentSessions' => $this->getRecentSessions(),
            'loginAttempts' => $this->getRecentLoginAttempts(),
        ]);
    }

    /**
     * Update security settings
     */
    public function updateSecurity(UpdateSecuritySettingRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                $this->updateSetting($key, $value, 'security');
            }

            $this->logActivity('security_settings_updated', 'Security settings updated');
        });

        return redirect()->back()->with('success', 'Security settings updated successfully.');
    }

    /**
     * Display backup settings
     */
    public function backup()
    {
        $backups = $this->getBackupHistory();
        $settings = SystemSetting::where('group', 'backup')
            ->get()
            ->keyBy('key');

        return Inertia::render('Admin/Settings/Backup', [
            'settings' => $settings,
            'backups' => $backups,
            'diskSpace' => $this->getDiskSpace(),
            'backupSize' => $this->getBackupSize(),
        ]);
    }

    /**
     * Helper method to update system settings
     */
    private function updateSetting($key, $value, $group = 'general')
    {
        $type = $this->getSettingType($value);

        SystemSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $type === 'json' ? json_encode($value) : $value,
                'type' => $type,
                'group' => $group,
                'is_public' => $this->isPublicSetting($key),
            ]
        );
    }

    /**
     * Determine the type of a setting value
     */
    private function getSettingType($value)
    {
        if (is_bool($value)) {
            return 'boolean';
        } elseif (is_numeric($value)) {
            return 'number';
        } elseif (is_array($value) || is_object($value)) {
            return 'json';
        } else {
            return 'string';
        }
    }

    /**
     * Determine if a setting should be public
     */
    private function isPublicSetting($key)
    {
        $privateSetting = [
            'password',
            'secret',
            'key',
            'token',
            'api_key',
            'api_secret',
            'email_password',
            'sms_api_secret',
            'push_vapid_private_key',
        ];

        foreach ($privateSetting as $private) {
            if (stripos($key, $private) !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get settings grouped by category
     */
    private function getSettingsGrouped()
    {
        return SystemSetting::where('is_public', true)
            ->get()
            ->groupBy('group')
            ->map(function ($settings) {
                return $settings->keyBy('key');
            });
    }

    /**
     * Log system activity
     */
    private function logActivity($action, $description, $metadata = [])
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model_type' => SystemSetting::class,
            'model_id' => null,
            'old_values' => null,
            'new_values' => json_encode($metadata),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Get system information
     */
    private function getSystemInfo()
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_version' => DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown',
            'disk_space' => $this->getDiskSpace(),
            'memory_usage' => memory_get_usage(true),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
        ];
    }

    /**
     * Get recent system activity
     */
    private function getRecentActivity()
    {
        return AuditLog::with('user')
            ->where('action', 'like', '%settings%')
            ->latest()
            ->take(10)
            ->get();
    }

    /**
     * Get last backup information
     */
    private function getLastBackupInfo()
    {
        $backups = $this->getBackupHistory();

        return $backups->first();
    }

    /**
     * Get backup history
     */
    private function getBackupHistory()
    {
        $backupPath = storage_path('app/backups');

        if (! is_dir($backupPath)) {
            return collect([]);
        }

        return collect(scandir($backupPath))
            ->filter(function ($file) {
                return ! in_array($file, ['.', '..']) && pathinfo($file, PATHINFO_EXTENSION) === 'zip';
            })
            ->map(function ($file) use ($backupPath) {
                $fullPath = $backupPath . '/' . $file;

                return [
                    'name' => $file,
                    'size' => filesize($fullPath),
                    'created_at' => Carbon::createFromTimestamp(filemtime($fullPath)),
                    'path' => $fullPath,
                ];
            })
            ->sortByDesc('created_at');
    }

    /**
     * Get disk space information
     */
    private function getDiskSpace()
    {
        $free = disk_free_space(storage_path());
        $total = disk_total_space(storage_path());
        $used = $total - $free;

        return [
            'free' => $free,
            'total' => $total,
            'used' => $used,
            'percentage' => round(($used / $total) * 100, 2),
        ];
    }

    /**
     * Get backup size
     */
    private function getBackupSize()
    {
        $backupPath = storage_path('app/backups');
        $size = 0;

        if (is_dir($backupPath)) {
            foreach (scandir($backupPath) as $file) {
                if ($file !== '.' && $file !== '..') {
                    $size += filesize($backupPath . '/' . $file);
                }
            }
        }

        return $size;
    }

    /**
     * Get available currencies
     */
    private function getCurrencies()
    {
        return [
            'USD' => 'US Dollar',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'KES' => 'Kenyan Shilling',
            'UGX' => 'Ugandan Shilling',
            'TZS' => 'Tanzanian Shilling',
            'NGN' => 'Nigerian Naira',
            'GHS' => 'Ghanaian Cedi',
            'ZAR' => 'South African Rand',
        ];
    }

    /**
     * Get available timezones
     */
    private function getTimezones()
    {
        return [
            'Africa/Nairobi' => 'East Africa Time (EAT)',
            'Africa/Lagos' => 'West Africa Time (WAT)',
            'Africa/Cairo' => 'Eastern European Time (EET)',
            'Africa/Johannesburg' => 'South Africa Standard Time (SAST)',
            'UTC' => 'Coordinated Universal Time (UTC)',
            'America/New_York' => 'Eastern Standard Time (EST)',
            'Europe/London' => 'Greenwich Mean Time (GMT)',
            'Asia/Dubai' => 'Gulf Standard Time (GST)',
        ];
    }

    /**
     * Get available languages
     */
    private function getLanguages()
    {
        return [
            'en' => 'English',
            'sw' => 'Swahili',
            'fr' => 'French',
            'ar' => 'Arabic',
            'es' => 'Spanish',
            'pt' => 'Portuguese',
        ];
    }

    /**
     * Get account types
     */
    private function getAccountTypes()
    {
        return [
            'savings' => 'Savings Account',
            'shares' => 'Shares Account',
            'deposits' => 'Fixed Deposits',
        ];
    }

    /**
     * Get interest calculation methods
     */
    private function getInterestCalculationMethods()
    {
        return [
            'daily' => 'Daily Compounding',
            'monthly' => 'Monthly Compounding',
            'quarterly' => 'Quarterly Compounding',
            'annually' => 'Annual Compounding',
        ];
    }

    /**
     * Get loan statuses
     */
    private function getLoanStatuses()
    {
        return [
            'pending' => 'Pending',
            'under_review' => 'Under Review',
            'approved' => 'Approved',
            'disbursed' => 'Disbursed',
            'active' => 'Active',
            'completed' => 'Completed',
            'defaulted' => 'Defaulted',
            'written_off' => 'Written Off',
            'rejected' => 'Rejected',
        ];
    }

    /**
     * Get repayment frequencies
     */
    private function getRepaymentFrequencies()
    {
        return [
            'weekly' => 'Weekly',
            'bi_weekly' => 'Bi-Weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
        ];
    }

    /**
     * Get notification channels
     */
    private function getNotificationChannels()
    {
        return [
            'sms' => 'SMS',
            'email' => 'Email',
            'push' => 'Push Notifications',
            'system' => 'System Notifications',
        ];
    }

    /**
     * Get notification types
     */
    private function getNotificationTypes()
    {
        return [
            'transaction' => 'Transaction Notifications',
            'loan' => 'Loan Notifications',
            'dividend' => 'Dividend Notifications',
            'general' => 'General Notifications',
            'system' => 'System Notifications',
        ];
    }

    /**
     * Get recent login sessions
     */
    private function getRecentSessions()
    {
        return collect([]);
    }

    /**
     * Get recent login attempts
     */
    private function getRecentLoginAttempts()
    {
        return AuditLog::where('action', 'login_attempt')
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->latest()
            ->take(50)
            ->get();
    }
}
