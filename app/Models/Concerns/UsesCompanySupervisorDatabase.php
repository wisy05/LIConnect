<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tables of the Company Supervisor module (COMPANY_SUPERVISOR, PERFORMANCE_EVALUATION,
 * EVALUATION_SCORE) can live in another database, such as a teammate's PostgreSQL.
 * Set COMPANY_SUPERVISOR_CONNECTION to that connection name; leave it empty to use
 * the main database.
 */
trait UsesCompanySupervisorDatabase
{
    public function getConnectionName(): ?string
    {
        return config('database.modules.company_supervisor') ?: parent::getConnectionName();
    }

    /**
     * Eloquent gives a related model without its own connection the parent's
     * connection. Keep those models (PLACEMENT, COMPANY, USER_ACCOUNT...) on the
     * main database instead of looking for them in this module's database.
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
