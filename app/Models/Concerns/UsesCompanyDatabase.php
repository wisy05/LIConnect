<?php

namespace App\Models\Concerns;

use App\Support\CompanyDatabase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tables of the Company module (COMPANY, COMPANY_BRANCH, INTERNSHIP_POSITION) can
 * live in another database, such as a teammate's MariaDB. Set COMPANY_MODULE_CONNECTION
 * to that connection name; leave it empty to use the main database.
 */
trait UsesCompanyDatabase
{
    public function getConnectionName(): ?string
    {
        return CompanyDatabase::connection() ?: parent::getConnectionName();
    }

    /**
     * The teammate's database stores statuses as "Open" / "Approved"; the
     * application uses lower case.
     *
     * @param  array<string, mixed>|object  $attributes
     * @param  string|null  $connection
     * @return static
     */
    public function newFromBuilder($attributes = [], $connection = null)
    {
        $attributes = (array) $attributes;

        foreach (['approval_status', 'branch_status', 'position_status'] as $column) {
            if (isset($attributes[$column])) {
                $attributes[$column] = mb_strtolower($attributes[$column]);
            }
        }

        return parent::newFromBuilder($attributes, $connection);
    }

    /**
     * Keep related models of other modules on the main database instead of
     * inheriting this module's connection.
     *
     * @template TRelatedModel of Model
     *
     * @param  class-string<TRelatedModel>  $class
     * @return TRelatedModel
     */
    protected function newRelatedInstance($class)
    {
        return tap(new $class, function (Model $instance): void {
            if (! $instance->getConnectionName()) {
                $instance->setConnection(DB::getDefaultConnection());
            }
        });
    }
}
