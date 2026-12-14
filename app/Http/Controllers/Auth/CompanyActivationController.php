<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateCompanyRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;

class CompanyActivationController extends Controller
{
    /**
     * How long an invitation link stays valid.
     */
    public const LINK_LIFETIME_DAYS = 7;

    /**
     * Signed link emailed to the company HR when the LI admin registers the
     * company (used by the Admin module).
     */
    public static function invitationUrl(User $user): string
    {
        return URL::temporarySignedRoute('company.activation', now()->addDays(self::LINK_LIFETIME_DAYS), ['user' => $user->user_id]);
    }

    /**
     * AUTH-03 · Company Account Activation (opened from the invitation link).
     */
    public function create(User $user): View
    {
        $this->ensureInvited($user);

        return view('auth.activate-company', [
            'invitation' => [
                'company' => $user->company->company_name,
                'email' => $user->email,
                'sent_on' => $user->created_at->format('d M Y'),
            ],
            'action' => URL::temporarySignedRoute('company.activation.store', now()->addHour(), ['user' => $user->user_id]),
        ]);
    }

    public function store(ActivateCompanyRequest $request, User $user): RedirectResponse
    {
        $this->ensureInvited($user);

        $user->update([
            'password_hash' => $request->validated('password'),
            'account_status' => AccountStatus::Active,
        ]);

        return redirect()->route('login')->with('status', 'Company account activated. You can now log in.');
    }

    private function ensureInvited(User $user): void
    {
        abort_unless($user->role === UserRole::Company && $user->account_status === AccountStatus::Invited && $user->company, 404);
    }
}
