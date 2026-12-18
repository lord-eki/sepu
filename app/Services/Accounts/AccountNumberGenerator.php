<?php

namespace App\Services\Accounts;

use Illuminate\Support\Facades\DB;

class AccountNumberGenerator
{
    // Returns the next unused account number such as SEPU0042D.
    public function next(string $prefix = 'SEPU', string $suffix = 'S'): string
    {
        $last = DB::table('accounts')
            ->where('account_number', 'like', $prefix . '%' . $suffix)
            ->orderByDesc('id')
            ->value('account_number');

        $number = 1;

        if ($last && preg_match('/' . $prefix . '(\d+)' . $suffix . '/', $last, $matches)) {
            $number = (int) $matches[1] + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT) . $suffix;
            $number++;
        } while (DB::table('accounts')->where('account_number', $candidate)->exists());

        return $candidate;
    }
}