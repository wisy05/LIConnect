<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PERFORMANCE_EVALUATION: Company supervisor evaluation of an intern.
     */
    public function up(): void
    {
        Schema::create('PERFORMANCE_EVALUATION', function (Blueprint $table) {
            $table->increments('evaluation_id');
            $table->unsignedInteger('placement_id');
            $table->unsignedInteger('company_sv_id');
            $table->decimal('performance_score', 5, 2)->nullable();
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->text('comments')->nullable();
            $table->dateTime('submitted_date', 7)->useCurrent();

            $table->foreign('placement_id')->references('placement_id')->on('PLACEMENT');
            $table->foreign('company_sv_id')->references('company_sv_id')->on('COMPANY_SUPERVISOR');
        });

        // CHECK constraints from the ERD (SQLite, used by the test suite, cannot add them after creation).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE PERFORMANCE_EVALUATION ADD CONSTRAINT CK_PERFORMANCE_EVALUATION_score CHECK (performance_score >= 0 AND performance_score <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('PERFORMANCE_EVALUATION');
    }
};
