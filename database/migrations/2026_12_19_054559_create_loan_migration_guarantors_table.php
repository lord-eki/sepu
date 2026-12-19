<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates the table that holds the guarantors listed for each legacy loan record.
    public function up(): void
    {
        Schema::create('loan_migration_guarantors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('record_id')->constrained('loan_migration_records')->cascadeOnDelete();
            $table->string('guarantor_member_number', 50);
            $table->foreignId('guarantor_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->index('guarantor_member_id');
        });
    }

  
};