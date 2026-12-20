<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Keeps a record of every generated report file so it can be listed and downloaded.
    public function up(): void
    {
        Schema::create('generated_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_type', 50);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('status', 20)->default('completed');
            $table->text('error')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['report_type', 'period_start']);
        });
    }

    // Drops the table.
    public function down(): void
    {
        Schema::dropIfExists('generated_reports');
    }
};
