<?php

namespace App\Support;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Auth\CompanyActivationController;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Registers a company in the directory (ADM-03/04): COMPANY + branches +
 * an invited HR account, then emails the activation link (AUTH-03).
 */
class CompanyOnboarding
{
    /**
     * @param  array{name: string, ssm_no: ?string, industry: ?string, address: ?string, email: ?string, phone: ?string, website?: ?string, approval_status?: string, hr_name: ?string, hr_email: string, certificate_path?: ?string}  $details
     * @param  list<array{name: string, address?: ?string}>  $branches  extra branches besides the headquarters
     */
    public static function register(array $details, array $branches = [], ?CompanyRequest $source = null, ?User $admin = null): Company
    {
        $company = DB::transaction(function () use ($details, $branches, $source, $admin): Company {
            $hr = User::create([
                'email' => mb_strtolower($details['hr_email']),
                'password_hash' => Str::password(32),
                'role' => UserRole::Company,
                'account_status' => AccountStatus::Invited,
            ]);

            $company = Company::create([
                'user_id' => $hr->user_id,
                'company_name' => $details['name'],
                'ssm_no' => $details['ssm_no'],
                'industry' => $details['industry'],
                'address' => $details['address'],
                'contact_email' => $details['email'],
                'contact_no' => $details['phone'],
                'website' => $details['website'] ?? null,
                'approval_status' => $details['approval_status'] ?? 'approved',
                'hr_contact_name' => $details['hr_name'],
                'certificate_path' => $details['certificate_path'] ?? null,
            ]);

            $hqState = self::stateFrom($details['address']);
            $company->branches()->create([
                'branch_name' => ($hqState ?? 'Headquarters').' (HQ)',
                'address' => $details['address'],
                'state' => $hqState,
                'is_hq' => true,
                'branch_status' => 'active',
            ]);

            foreach ($branches as $branch) {
                $company->branches()->create([
                    'branch_name' => $branch['name'],
                    'address' => $branch['address'] ?? null,
                    'state' => self::stateFrom($branch['name'].' '.($branch['address'] ?? '')),
                    'is_hq' => false,
                    'branch_status' => 'active',
                ]);
            }

            if ($source) {
                self::approveRequest($source, $company, $admin);
            }

            return $company;
        });

        self::sendInvitation($company->user);

        return $company;
    }

    /**
     * Mark a student's request approved and link it to the company.
     */
    public static function approveRequest(CompanyRequest $companyRequest, Company $company, ?User $admin, ?string $remarks = null): void
    {
        $companyRequest->update([
            'company_id' => $company->company_id,
            'user_id' => $admin?->user_id,
            'request_status' => RequestStatus::Approved,
            'admin_remarks' => $remarks,
            'decided_at' => now(),
        ]);

        UserNotification::send(
            $companyRequest->student->user_id,
            $company->company_name.' added to LIConnect',
            'Your company request was approved. You can now apply to this company once it posts internship positions.',
            'company_request',
            $companyRequest->company_request_id,
            [
                'Company' => $company->company_name,
                'Industry' => $company->industry,
                'Address' => $company->address,
                'Decision' => 'Approved',
                'Remarks from admin' => $remarks,
            ],
            route('student.companies.show', $company),
        );
    }

    /**
     * Email the HR contact the signed activation link (logged when MAIL_MAILER=log).
     */
    public static function sendInvitation(User $hr): void
    {
        $url = CompanyActivationController::invitationUrl($hr);

        Mail::raw(
            "Your company has been registered on LIConnect.\n\nActivate the HR account and set a password within "
                .CompanyActivationController::LINK_LIFETIME_DAYS." days:\n{$url}",
            fn ($message) => $message->to($hr->email)->subject('Activate your LIConnect company account'),
        );
    }

    /**
     * The Malaysian state mentioned in an address, if any.
     */
    public static function stateFrom(?string $text): ?string
    {
        $text = mb_strtolower((string) $text);

        foreach (Lookups::STATES as $state) {
            if (str_contains($text, mb_strtolower($state))) {
                return $state;
            }
        }

        return match (true) {
            str_contains($text, 'shah alam') || str_contains($text, 'cyberjaya') || str_contains($text, 'petaling') => 'Selangor',
            str_contains($text, 'bayan lepas') || str_contains($text, 'george town') => 'Penang',
            str_contains($text, 'kota bharu') => 'Kelantan',
            str_contains($text, 'kota kinabalu') => 'Sabah',
            str_contains($text, 'johor bahru') || str_contains($text, 'iskandar') => 'Johor',
            default => null,
        };
    }

    /**
     * An existing company with the same SSM number or name.
     */
    public static function duplicateOf(?string $name, ?string $ssmNo): ?Company
    {
        return Company::query()
            ->where(fn ($query) => $query
                ->when($ssmNo, fn ($query) => $query->where('ssm_no', $ssmNo))
                ->orWhere('company_name', (string) $name))
            ->first();
    }
}
