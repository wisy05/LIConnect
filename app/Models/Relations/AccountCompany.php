<?php

namespace App\Models\Relations;

use App\Models\Company;
use App\Models\User;
use App\Support\CompanyDatabase;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The company of an HR account. Queries COMPANY.user_id by its stored value, which
 * differs from USER_ACCOUNT.user_id in a teammate's database (see CompanyDatabase).
 *
 * @extends HasOne<Company, User>
 */
class AccountCompany extends HasOne
{
    public function getParentKey(): ?int
    {
        $userId = parent::getParentKey();

        return $userId === null ? null : CompanyDatabase::toStoredAccountId((int) $userId);
    }

    /**
     * @param  array<int, User>  $models
     * @param  string|null  $key
     * @return array<int, int|null>
     */
    protected function getKeys(array $models, $key = null): array
    {
        return array_map(
            fn (int|string|null $userId): ?int => $userId === null ? null : CompanyDatabase::toStoredAccountId((int) $userId),
            parent::getKeys($models, $key),
        );
    }
}
