<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordClaimPaymentRequest;
use App\Models\ExpenseClaim;
use App\Models\UserNotification;
use App\Support\ClaimPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimPaymentController extends Controller
{
    /**
     * How many paid claims are listed below the unpaid ones.
     */
    private const RECENT_PAID = 10;

    /**
     * ADM-09 · Record Claim Payment (approved claims awaiting the bursary).
     */
    public function index(Request $request): View
    {
        $claims = ClaimController::claims($request->user()->managedFaculty());
        $unpaid = $claims->where('claim_status', ClaimStatus::Approved)->sortBy('expected_payment_date');
        $paid = $claims->where('claim_status', ClaimStatus::Paid)->sortByDesc('payment_date')->take(self::RECENT_PAID);

        return view('admin.claims.payments', [
            'payments' => $unpaid->concat($paid)->map(fn (ExpenseClaim $claim): array => [
                'id' => $claim->claim_id,
                'code' => '#'.$claim->reference(),
                'initials' => $claim->visit->lecturer->user->initials(),
                'lecturer' => $claim->visit->lecturer->full_name,
                'visit' => ClaimController::row($claim)['visit'],
                'amount' => (float) $claim->claim_amount,
                'approved_on' => $claim->decided_at?->format('d M Y') ?? '—',
                'expected' => $claim->expected_payment_date?->format('d M Y') ?? '—',
                'payment' => match (true) {
                    $claim->claim_status === ClaimStatus::Paid => 'Paid',
                    (bool) $claim->expected_payment_date?->isBefore(today()) => 'Overdue',
                    default => 'Not paid',
                },
                'paid_on' => $claim->payment_date?->format('d M'),
            ])->values()->all(),
        ]);
    }

    public function store(RecordClaimPaymentRequest $request, ExpenseClaim $claim): RedirectResponse
    {
        abort_unless($claim->claim_status === ClaimStatus::Approved && $request->user()->managesFaculty($claim->visit->lecturer->faculty), 404);

        DB::transaction(function () use ($request, $claim): void {
            $claim->update([
                'claim_status' => ClaimStatus::Paid,
                'payment_date' => $request->validated('payment_date'),
                'payment_reference' => $request->validated('reference'),
                'admin_remarks' => $request->validated('remarks') ?? $claim->admin_remarks,
            ]);

            UserNotification::send(
                $claim->visit->lecturer->user_id,
                'Expense claim '.$claim->reference().' paid',
                'The bursary has paid your claim of '.ClaimPolicy::format((float) $claim->claim_amount).'.',
                'claim',
                $claim->claim_id,
                [
                    'Claim' => $claim->reference(),
                    'Amount paid' => ClaimPolicy::format((float) $claim->claim_amount),
                    'Payment date' => $claim->payment_date->format('l, d F Y'),
                    'Bursary reference' => $request->validated('reference'),
                    'Remarks' => $request->validated('remarks'),
                ],
                route('lecturer.claims.index', ['claim' => $claim->claim_id]),
            );
        });

        return redirect()->route('admin.claims.payments.index')->with('status', 'Payment recorded for claim '.$claim->reference().'.');
    }
}
