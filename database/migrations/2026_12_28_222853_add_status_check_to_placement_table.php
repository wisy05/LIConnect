<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Only allow PLACEMENT.placement_status values that App\Enums\PlacementStatus can read.
     *
     * The binary collation makes the check case-sensitive: the default SQL Server
     * collation would accept 'Pending', which the enum cast then rejects.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement("ALTER TABLE PLACEMENT ADD CONSTRAINT CK_PLACEMENT_status CHECK (placement_status COLLATE Latin1_General_BIN2 IN ('pending', 'active', 'completed', 'rejected'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement('ALTER TABLE PLACEMENT DROP CONSTRAINT CK_PLACEMENT_status');
        }
    }
};
