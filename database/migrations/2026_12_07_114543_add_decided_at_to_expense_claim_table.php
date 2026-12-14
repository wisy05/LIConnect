<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the LI administrator approved or rejected the claim (shown as
 * "Approved on" in ADM-09 · Record Claim Payment).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('EXPENSE_CLAIM', function (Blueprint $table): void {
            $table->dateTime('decided_at', 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('EXPENSE_CLAIM', function (Blueprint $table): void {
            $table->dropColumn('decided_at');
        });
    }
};
