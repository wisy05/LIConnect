<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * EXPENSE_CLAIM: Lecturer travel claim for one physical supervision visit.
     */
    public function up(): void
    {
        Schema::create('EXPENSE_CLAIM', function (Blueprint $table) {
            $table->increments('claim_id');
            $table->unsignedInteger('visit_id')->unique();
            $table->decimal('claim_amount', 10, 2)->default(0);
            $table->dateTime('submitted_date', 7)->useCurrent();
            $table->string('claim_status', 20)->default('pending');
            $table->date('expected_payment_date')->nullable();
            $table->date('payment_date')->nullable();
            $table->text('admin_remarks')->nullable();
            $table->string('payment_reference', 100)->nullable();

            $table->foreign('visit_id')->references('visit_id')->on('SUPERVISOR_VISIT');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE EXPENSE_CLAIM ADD CONSTRAINT CK_EXPENSE_CLAIM_amount CHECK (claim_amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('EXPENSE_CLAIM');
    }
};
