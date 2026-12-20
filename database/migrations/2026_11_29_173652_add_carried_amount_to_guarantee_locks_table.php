<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tracks the part of a top-up guarantee that is still covered by the guarantor's lock on the parent loan.
    public function up(): void
    {
        Schema::table('guarantee_locks', function (Blueprint $table) {
            $table->decimal('carried_amount', 15, 2)->default(0)->after('amount');
        });
    }

    // Removes the carried amount column.
    public function down(): void
    {
        Schema::table('guarantee_locks', function (Blueprint $table) {
            $table->dropColumn('carried_amount');
        });
    }
};
