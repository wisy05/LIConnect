<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideClaimRequest;
use App\Models\ClaimItem;
use App\Models\ExpenseClaim;
use App\Models\UserNotification;
use App\Support\ClaimPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimController extends Controller
{
    /**
     * List tabs => claim status ("awaiting" links to the payments page).
     *
     * @var array<string, ClaimStatus>
     */
    private const TABS = [
        'pending' => ClaimStatus::Pending,
        'awaiting' => ClaimStatus::Approved,
        'paid' => ClaimStatus::Paid,
        'rejected' => ClaimStatus::Rejected,
    ];

    /**
     * ADM-08 · Expense Claims review.
     */
    public function index(Request $request): View
    {
        $claims = self::claims($request->user()->managedFaculty());
        $tab = array_key_exists((string) $request->query('status'), self::TABS) ? $request->query('status') : 'pending';
        $rows = $claims->where('claim_status', self::TABS[$tab])->values();
        $selected = $claims->firstWhere('claim_id', (int) $request->query('claim')) ?? $rows->first();

        $pending = $claims->where('claim_status', ClaimStatus::Pending);
        $unpaid = $claims->where('claim_status', ClaimStatus::Approved);
        $paidThisMonth = $claims->where('claim_status', ClaimStatus::Paid)->filter(fn (ExpenseClaim $claim): bool => (bool) $claim->payment_date?->isSameMonth(today()));
        $rejected = $claims->where('claim_status', ClaimStatus::Rejected);

        return view('admin.claims.index', [
            'stats' => [
                ['icon' => 'clock', 'label' => 'Pending review', 'value' => (string) $pending->count(), 'hint' => ClaimPolicy::format((float) $pending->sum('claim_amount'))],
                ['icon' => 'wallet', 'label' => 'Approved – unpaid', 'value' => (string) $unpaid->count(), 'hint' => ClaimPolicy::format((float) $unpaid->sum('claim_amount'))],
                ['icon' => 'check-circle', 'label' => 'Paid this month', 'value' => (string) $paidThisMonth->count(), 'hint' => ClaimPolicy::format((float) $paidThisMonth->sum('claim_amount'))],
                ['icon' => 'x', 'label' => 'Rejected', 'value' => (string) $rejected->count(), 'hint' => 'This session'],
            ],
            'tabs' => collect(self::TABS)->mapWithKeys(fn (ClaimStatus $status, string $key): array => [
                $key => ($key === 'awaiting' ? 'Awaiting payment' : $status->label()).' ('.$claims->where('claim_status', $status)->count().')',
            ])->all(),
            'claims' => $rows->map(fn (ExpenseClaim $claim): array => self::row($claim))->all(),
            'claim' => $selected ? $this->detail($selected) : null,
            'withinLimit' => $selected ? ! ClaimPolicy::exceedsLimit((float) $selected->claim_amount, ClaimPolicy::capForBranch($selected->visit->placement->branch)) : true,
        ]);
    }

    public function decide(DecideClaimRequest $request, ExpenseClaim $claim): RedirectResponse
    {
        abort_unless($claim->claim_status === ClaimStatus::Pending && $request->user()->managesFaculty($claim->visit->lecturer->faculty), 404);

        $approved = $request->validated('decision') === 'approve';
        $branch = $claim->visit->placement->branch;
        $cap = ClaimPolicy::capForBranch($branch);

        if ($approved && ClaimPolicy::exceedsLimit((float) $claim->claim_amount, $cap)) {
            return back()->withInput()->withErrors(['decision' => $cap === null
                ? 'This claim cannot be approved: the visit’s company branch has no state, so its claim capping is unknown.'
                : sprintf('This claim (%s) exceeds the %d claim capping for %s (%s). Reject it with remarks so the lecturer can resubmit.', ClaimPolicy::format((float) $claim->claim_amount), ClaimPolicy::CAPPING_YEAR, ClaimPolicy::capZoneOf($branch), ClaimPolicy::format($cap))]);
        }

        DB::transaction(function () use ($request, $claim, $approved): void {
            $claim->update([
                'claim_status' => $approved ? ClaimStatus::Approved : ClaimStatus::Rejected,
                'expected_payment_date' => $approved ? $request->validated('expected_payment_date') : null,
                'admin_remarks' => $request->validated('remarks'),
                'decided_at' => now(),
            ]);

            $visit = $claim->visit;

            UserNotification::send(
                $visit->lecturer->user_id,
                'Expense claim '.$claim->reference().($approved ? ' approved' : ' rejected'),
                $approved
                    ? 'Your claim was approved. The bursary is expected to pay it on '.$claim->expected_payment_date->format('d M Y').'.'
                    : 'Your claim was rejected by the LI administrator.',
                'claim',
                $claim->claim_id,
                [
                    'Claim' => $claim->reference(),
                    'Amount' => ClaimPolicy::format((float) $claim->claim_amount),
                    'Visit' => $visit->placement->student->full_name.' · '.$visit->placement->company->shortName().' · '.$visit->visit_date->format('d M Y'),
                    'Decision' => $approved ? 'Approved – awaiting payment' : 'Rejected',
                    'Expected payment' => $approved ? $claim->expected_payment_date->format('l, d F Y') : null,
                    'Remarks from admin' => $request->validated('remarks'),
                ],
                route('lecturer.claims.index', ['claim' => $claim->claim_id]),
            );
        });

        return redirect()->route('admin.claims.index', ['claim' => $claim->claim_id])
            ->with('status', $approved
                ? 'Claim approved. Expected payment date recorded.'
                : 'Claim rejected.');
    }

    /**
     * Open one receipt of a claim in the browser.
     */
    public function receipt(Request $request, ExpenseClaim $claim, int $item): StreamedResponse|RedirectResponse
    {
        abort_unless($request->user()->managesFaculty($claim->visit->lecturer->faculty), 404);

        $claimItem = $claim->items()->findOrFail($item);

        if (! $claimItem->receipt_path || ! Storage::exists($claimItem->receipt_path)) {
            return redirect()->route('admin.claims.index', ['claim' => $claim->claim_id])
                ->with('error', 'The receipt file for this item is no longer available.');
        }

        $label = str(ClaimPolicy::ITEM_TYPES[$claimItem->item_type] ?? $claimItem->item_type)->slug()
            .'-receipt-'.$claim->reference().'.'.pathinfo($claimItem->receipt_path, PATHINFO_EXTENSION);

        return Storage::response($claimItem->receipt_path, $label, [], 'inline');
    }

    /**
     * Every submitted (non-draft) claim of one faculty (all when null) with what the console shows.
     *
     * @return Collection<int, ExpenseClaim>
     */
    public static function claims(?string $faculty): Collection
    {
        return ExpenseClaim::query()
            ->inFaculty($faculty)
            ->where('claim_status', '!=', ClaimStatus::Draft)
            ->with(['visit.lecturer.user', 'visit.placement.student', 'visit.placement.company', 'visit.placement.branch', 'items'])
            ->orderByDesc('claim_id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(ExpenseClaim $claim): array
    {
        $visit = $claim->visit;
        $placement = $visit->placement;

        return [
            'id' => $claim->claim_id,
            'code' => '#'.$claim->reference(),
            'initials' => $visit->lecturer->user->initials(),
            'lecturer' => $visit->lecturer->full_name,
            'faculty' => $visit->lecturer->faculty ?? 'FTMK',
            'visit' => $placement->student->full_name.' · '.($placement->branch?->state ?? $placement->branch?->branch_name ?? '—'),
            'amount' => (float) $claim->claim_amount,
            'status' => $claim->claim_status->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(ExpenseClaim $claim): array
    {
        $visit = $claim->visit;
        $placement = $visit->placement;

        return self::row($claim) + [
            'subtitle' => $visit->lecturer->full_name.' · submitted '.$claim->submitted_date->format('d M Y'),
            'visit_full' => $placement->student->full_name.' – '.$placement->company->shortName().', '.($placement->branch?->branch_name ?? '—'),
            'visit_date' => $visit->visit_date->format('d M Y').' ('.mb_strtolower($visit->visit_mode->label()).')',
            'receipts' => $claim->items->whereNotNull('receipt_path')->map(fn (ClaimItem $item): array => [
                'name' => (ClaimPolicy::ITEM_TYPES[$item->item_type] ?? ucfirst((string) $item->item_type)).($item->description ? ' · '.$item->description : ''),
                'meta' => ClaimPolicy::format((float) $item->amount).' · '.mb_strtoupper(pathinfo((string) $item->receipt_path, PATHINFO_EXTENSION) ?: 'file'),
                'url' => route('admin.claims.receipt', [$claim->claim_id, $item->item_id]),
            ])->values()->all(),
            'can_decide' => $claim->claim_status === ClaimStatus::Pending,
            'cap' => ClaimPolicy::capForBranch($placement->branch),
            'cap_zone' => ClaimPolicy::capZoneOf($placement->branch),
            'remarks' => $claim->admin_remarks,
            'lecturer_remarks' => $claim->lecturer_remarks,
        ];
    }
}
