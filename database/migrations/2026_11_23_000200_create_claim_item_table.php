<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CLAIM_ITEM: Line item (mileage, toll, meals…) of an expense claim.
     */
    public function up(): void
    {
        Schema::create('CLAIM_ITEM', function (Blueprint $table) {
            $table->increments('item_id');
            $table->unsignedInteger('claim_id');
            $table->string('item_type', 50);
            $table->string('description', 255)->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('receipt_path', 500)->nullable();

            $table->foreign('claim_id')->references('claim_id')->on('EXPENSE_CLAIM');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE CLAIM_ITEM ADD CONSTRAINT CK_CLAIM_ITEM_amount CHECK (amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('CLAIM_ITEM');
    }
};
