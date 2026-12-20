<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SystemSettingSeeder::class,
            ChartOfAccountSeeder::class,
            LoanProductSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(MemberSeeder::class);
        }
    }
}
