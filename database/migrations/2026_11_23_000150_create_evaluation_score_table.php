<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * EVALUATION_SCORE: Score for one criterion of a performance evaluation.
     */
    public function up(): void
    {
        Schema::create('EVALUATION_SCORE', function (Blueprint $table) {
            $table->increments('score_id');
            $table->unsignedInteger('evaluation_id');
            $table->string('criteria_name', 100);
            $table->decimal('score', 5, 2);

            $table->foreign('evaluation_id')->references('evaluation_id')->on('PERFORMANCE_EVALUATION');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE EVALUATION_SCORE ADD CONSTRAINT CK_EVALUATION_SCORE_score CHECK (score >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('EVALUATION_SCORE');
    }
};
