<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Where the Company module (COMPANY, COMPANY_BRANCH, INTERNSHIP_POSITION) lives:
 * the main database, or a teammate's MariaDB when COMPANY_MODULE_CONNECTION is set.
 *
 * In the teammate's database COMPANY.user_id must reference their own user_account
 * table. A LIConnect HR account is represented there by an inactive placeholder whose
 * id is the negative of USER_ACCOUNT.user_id, so it never clashes with their accounts.
 */
class CompanyDatabase
{
    /**
     * Placeholder owner of companies without an HR account.
     */
    public const UNASSIGNED_ACCOUNT = -2000000000;

    public static function connection(): ?string
    {
        return config('database.modules.company') ?: null;
    }

    public static function isExternal(): bool
    {
        return self::connection() !== null;
    }

    /**
     * The value stored in COMPANY.user_id for a LIConnect account.
     */
    public static function toStoredAccountId(?int $userId): ?int
    {
        if (! self::isExternal()) {
            return $userId;
        }

        return $userId === null ? self::UNASSIGNED_ACCOUNT : -$userId;
    }

    /**
     * The LIConnect account behind a stored COMPANY.user_id (null for companies
     * that belong to an account in the teammate's own system).
     */
    public static function toUserId(?int $storedId): ?int
    {
        if (! self::isExternal()) {
            return $storedId;
        }

        return $storedId === null || $storedId >= 0 || $storedId === self::UNASSIGNED_ACCOUNT ? null : -$storedId;
    }

    /**
     * Add the placeholder account a stored COMPANY.user_id needs. It holds no real
     * email or password and cannot be used to sign in.
     */
    public static function ensurePlaceholderAccount(int $storedId): void
    {
        $accounts = DB::connection(self::connection())->table('user_account');

        if ($storedId >= 0 || (clone $accounts)->where('user_id', $storedId)->exists()) {
            return;
        }

        $accounts->insert([
            'user_id' => $storedId,
            'email' => 'liconnect-hr'.$storedId.'@placeholder.invalid',
            'password_hash' => '!',
            'role' => 'Company',
            'account_status' => 'Inactive',
        ]);
    }

    /**
     * Run a transaction on the main database and, when it is separate, on the
     * Company database too: an exception rolls back both.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public static function transaction(Closure $callback): mixed
    {
        return DB::transaction(fn (): mixed => self::isExternal()
            ? DB::connection(self::connection())->transaction($callback)
            : $callback());
    }
}
