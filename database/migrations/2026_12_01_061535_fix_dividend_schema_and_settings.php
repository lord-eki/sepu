<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds the columns the dividend code already writes to, fixes the misspelt excise setting and adds the reserve setting.
    public function up(): void
    {
        Schema::table('dividends', function (Blueprint $table) {
            $table->text('approval_notes')->nullable();
            $table->decimal('distributable_surplus', 15, 2)->nullable();
            $table->decimal('statutory_reserve', 15, 2)->default(0);
            $table->string('reversal_reason', 500)->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->timestamp('reversed_at')->nullable();
        });

        DB::table('dividend_settings')->where('key', 'exercise_duty')->update(['key' => 'excise_duty', 'updated_at' => now()]);

        DB::table('dividend_settings')->updateOrInsert(['key' => 'statutory_reserve_percent'], [
            'value' => 0,
            'label' => 'Statutory reserve (%)',
            'description' => 'Share of the distributable surplus moved to statutory reserves before dividends are declared.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // Removes the added columns and restores the original setting key.
    public function down(): void
    {
        Schema::table('dividends', function (Blueprint $table) {
            $table->dropColumn(['approval_notes', 'distributable_surplus', 'statutory_reserve', 'reversal_reason', 'reversed_by', 'reversed_at']);
        });

        DB::table('dividend_settings')->where('key', 'excise_duty')->update(['key' => 'exercise_duty']);
        DB::table('dividend_settings')->where('key', 'statutory_reserve_percent')->delete();
    }
};
