<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * References from other modules to the Company module's tables.
     *
     * @var array<string, array<string, array{string, string}>>
     */
    private const FOREIGN_KEYS = [
        'COMPANY_SUPERVISOR' => ['company_id' => ['COMPANY', 'company_id']],
        'COMPANY_REQUEST' => ['company_id' => ['COMPANY', 'company_id']],
        'APPLICATION' => ['position_id' => ['INTERNSHIP_POSITION', 'position_id']],
        'PLACEMENT' => ['company_id' => ['COMPANY', 'company_id'], 'branch_id' => ['COMPANY_BRANCH', 'branch_id']],
        'PLACEMENT_CHANGE_REQUEST' => ['new_company_id' => ['COMPANY', 'company_id'], 'new_branch_id' => ['COMPANY_BRANCH', 'branch_id']],
    ];

    /**
     * The Company module can live in a teammate's database (COMPANY_MODULE_CONNECTION),
     * where a foreign key cannot reach. No data is changed.
     */
    public function up(): void
    {
        foreach (self::FOREIGN_KEYS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                foreach (array_keys($columns) as $column) {
                    $blueprint->dropForeign([$column]);
                }
            });
        }
    }

    /**
     * Fails if a record references a company that only exists in the teammate's database.
     */
    public function down(): void
    {
        foreach (self::FOREIGN_KEYS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                foreach ($columns as $column => [$parent, $key]) {
                    $blueprint->foreign($column)->references($key)->on($parent);
                }
            });
        }
    }
};
