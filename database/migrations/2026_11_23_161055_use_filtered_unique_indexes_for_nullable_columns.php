<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Nullable columns that must be unique only when they have a value.
     * SQL Server treats NULLs as equal in a UNIQUE index, so a plain unique
     * index would allow just one company without an SSM number and one
     * placement without an application. A filtered index fixes that.
     *
     * @var array<string, array{0: string, 1: string}> index name => [table, column]
     */
    private const INDEXES = [
        'company_ssm_no_unique' => ['COMPANY', 'ssm_no'],
        'placement_application_id_unique' => ['PLACEMENT', 'application_id'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        foreach (self::INDEXES as $index => [$table, $column]) {
            DB::statement("DROP INDEX {$index} ON {$table}");
            DB::statement("CREATE UNIQUE INDEX {$index} ON {$table} ({$column}) WHERE {$column} IS NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        foreach (self::INDEXES as $index => [$table, $column]) {
            DB::statement("DROP INDEX {$index} ON {$table}");
            DB::statement("CREATE UNIQUE INDEX {$index} ON {$table} ({$column})");
        }
    }
};
