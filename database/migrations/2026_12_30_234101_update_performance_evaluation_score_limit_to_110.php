
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE "PERFORMANCE_EVALUATION"
                 DROP CONSTRAINT IF EXISTS "CK_PERFORMANCE_EVALUATION_score"'
            );

            DB::statement(
                'ALTER TABLE "PERFORMANCE_EVALUATION"
                 ADD CONSTRAINT "CK_PERFORMANCE_EVALUATION_score"
                 CHECK ("performance_score" >= 0 AND "performance_score" <= 110)'
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE "PERFORMANCE_EVALUATION"
                 DROP CONSTRAINT IF EXISTS "CK_PERFORMANCE_EVALUATION_score"'
            );

            DB::statement(
                'ALTER TABLE "PERFORMANCE_EVALUATION"
                 ADD CONSTRAINT "CK_PERFORMANCE_EVALUATION_score"
                 CHECK ("performance_score" >= 0 AND "performance_score" <= 100)'
            );
        }
    }
};
