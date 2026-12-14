<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\ClaimStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Http\Requests\Lecturer\StoreClaimRequest;
use App\Models\ClaimItem;
use App\Models\ExpenseClaim;
use App\Models\SupervisorVisit;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\ClaimPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimController extends Controller
{
    use ResolvesLecturer;

    /**
     * LEC-08 · Expense Claims & Payment Status.
     */
    public function index(Request $request): View
    {
        $claims = ExpenseClaim::query()
            ->whereHas('visit', fn (Builder $visits) => $visits->where('lecturer_id', $this->lecturer($request)->lecturer_id))
            ->with(['visit.placement.student', 'visit.placement.company', 'visit.placement.branch', 'items'])
            ->orderByDesc('claim_id')
            ->get();

        $claimed = $claims->whereIn('claim_status', [ClaimStatus::Pending, ClaimStatus::Approved, ClaimStatus::Paid]);
        $awaiting = $claims->where('claim_status', ClaimStatus::Approved);
        $paid = $claims->where('claim_status', ClaimStatus::Paid);
        $pending = $claims->where('claim_status', ClaimStatus::Pending);
        $selected = $claims->firstWhere('claim_id', (int) $request->query('claim')) ?? $claims->first();

        return view('lecturer.claims.index', [
            'stats' => [
                ['icon' => 'receipt', 'label' => 'Total claimed', 'value' => $this->money($claimed->sum('claim_amount')), 'hint' => trans_choice(':count claim this session|:count claims this session', $claimed->count())],
                ['icon' => 'clock', 'label' => 'Approved – awaiting payment', 'value' => $this->money($awaiting->sum('claim_amount')), 'hint' => $awaiting->min('expected_payment_date') ? 'Expected '.$awaiting->min('expected_payment_date')->format('d M Y') : 'Nothing awaiting payment'],
                ['icon' => 'wallet', 'label' => 'Paid', 'value' => $this->money($paid->sum('claim_amount')), 'hint' => trans_choice(':count claim|:count claims', $paid->count())],
                ['icon' => 'alert', 'label' => 'Pending review', 'value' => $this->money($pending->sum('claim_amount')), 'hint' => $pending->isNotEmpty() ? 'Submitted '.$pending->min('submitted_date')->format('d M') : 'Nothing pending'],
            ],
            'claims' => $claims->map(fn (ExpenseClaim $claim): array => $this->row($claim))->all(),
            'claim' => $selected ? $this->detail($selected) : null,
        ]);
    }

    /**
     * LEC-07 · New Expense Claim.
     */
    public function create(Request $request): View
    {
        $visits = SupervisorVisit::query()
            ->claimable()
            ->where('lecturer_id', $this->lecturer($request)->lecturer_id)
            ->with(['placement.student', 'placement.company', 'placement.branch', 'claim.items'])
            ->orderByDesc('visit_date')
            ->get();

        $selected = $visits->firstWhere('visit_id', (int) $request->query('visit')) ?? $visits->first();

        return view('lecturer.claims.create', [
            'visits' => $visits->map(fn (SupervisorVisit $visit): array => [
                'id' => $visit->visit_id,
                'label' => $visit->placement->student->full_name.' – '.$visit->placement->company->shortName().', '.($visit->placement->branch?->branch_name ?? '—').' · '.$visit->visit_date->format('d M Y'),
                'mode' => $visit->visit_mode->label(),
                'distance' => (int) $visit->distance_km,
                'status' => $visit->visit_status->label(),
                'cap' => ClaimPolicy::capForBranch($visit->placement->branch),
                'zone' => ClaimPolicy::capZoneOf($visit->placement->branch),
            ])->all(),
            'capping' => ClaimPolicy::CAP_BY_STATE,
            'cappingYear' => ClaimPolicy::CAPPING_YEAR,
            'items' => $this->draftItems($selected),
            'itemTypes' => ClaimPolicy::ITEM_TYPES,
        ]);
    }

    public function store(StoreClaimRequest $request): RedirectResponse
    {
        $visit = $request->visit() ?? abort(404);
        $isDraft = $request->isDraft();

        $claim = DB::transaction(function () use ($request, $visit, $isDraft): ExpenseClaim {
            $claim = $visit->claim ?? new ExpenseClaim(['visit_id' => $visit->visit_id]);
            $claim->fill([
                'claim_amount' => $request->total(),
                'claim_status' => $isDraft ? ClaimStatus::Draft : ClaimStatus::Pending,
                'lecturer_remarks' => $request->validated('remarks'),
            ]);
            $claim->submitted_date = now();
            $claim->save();

            $this->replaceItems($claim, $visit, $request);

            if (! $isDraft) {
                $lecturer = $visit->lecturer->full_name ?? 'Lecturer';
                $cap = ClaimPolicy::capForBranch($visit->placement->branch);

                User::query()->where('role', UserRole::Admin)->pluck('user_id')->each(
                    fn (int $adminId) => UserNotification::send($adminId, 'Expense claim '.$claim->reference().' submitted', $lecturer.' submitted a travel claim for review.', 'claim', $claim->claim_id, [
                        'Claim' => $claim->reference(),
                        'Lecturer' => $lecturer,
                        'Visit' => $visit->placement->student->full_name.' · '.$visit->placement->company->shortName().' · '.$visit->visit_date->format('d M Y'),
                        'Amount' => ClaimPolicy::format((float) $claim->claim_amount),
                        'Within capping' => (ClaimPolicy::exceedsLimit((float) $claim->claim_amount, $cap) ? 'No' : 'Yes')
                            .' ('.ClaimPolicy::capZoneOf($visit->placement->branch).' capping '.($cap === null ? 'unknown' : ClaimPolicy::format($cap)).')',
                        'Remarks from lecturer' => $request->validated('remarks'),
                    ], route('admin.claims.index', ['claim' => $claim->claim_id])),
                );
            }

            return $claim;
        });

        if ($isDraft) {
            return redirect()->route('lecturer.claims.create', ['visit' => $visit->visit_id])->with('status', 'Claim saved as draft.');
        }

        return redirect()->route('lecturer.claims.index', ['claim' => $claim->claim_id])->with('status', 'Claim submitted for admin review.');
    }

    /**
     * Rebuild the claim items: auto-calculated mileage plus the submitted rows.
     * Receipts are attached to the rows in upload order; any extra receipt
     * is kept on the mileage line.
     */
    private function replaceItems(ExpenseClaim $claim, SupervisorVisit $visit, StoreClaimRequest $request): void
    {
        $previousReceipts = $claim->items()->pluck('receipt_path', 'item_type');
        $claim->items()->delete();

        $receipts = collect($request->file('receipts', []))
            ->map(fn ($file): string => $file->store("claims/{$claim->claim_id}"))
            ->values();

        $rows = collect($request->validated('items', []))->values();

        $rows->each(fn (array $row, int $index) => $claim->items()->create([
            'item_type' => $row['type'],
            'description' => $row['details'] ?? null,
            'amount' => $row['amount'],
            'receipt_path' => $receipts->get($index) ?? $previousReceipts->get($row['type']),
        ]));

        if ($visit->distance_km) {
            $claim->items()->create([
                'item_type' => 'mileage',
                'description' => (int) $visit->distance_km.' km × RM '.number_format(ClaimPolicy::MILEAGE_RATE, 2),
                'amount' => ClaimPolicy::mileage((float) $visit->distance_km),
                'receipt_path' => $receipts->get($rows->count()),
            ]);
        }
    }

    /**
     * Rows of a saved draft for the selected visit (mileage is recalculated).
     *
     * @return list<array{type: string, details: string, receipt: string, amount: string}>
     */
    private function draftItems(?SupervisorVisit $visit): array
    {
        /** @var Collection<int, ClaimItem> $items */
        $items = $visit?->claim?->items ?? new Collection;

        return $items->where('item_type', '!=', 'mileage')->map(fn (ClaimItem $item): array => [
            'type' => $item->item_type,
            'details' => (string) $item->description,
            'receipt' => $item->receipt_path ? basename($item->receipt_path) : 'Upload below',
            'amount' => number_format((float) $item->amount, 2, '.', ''),
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ExpenseClaim $claim): array
    {
        $placement = $claim->visit->placement;

        return [
            'id' => $claim->claim_id,
            'code' => '#'.$claim->reference(),
            'student' => $placement->student->full_name,
            'visit' => $placement->company->shortName().', '.($placement->branch?->branch_name ?? '—').' · '.$claim->visit->visit_date->format('d M'),
            'amount' => (float) $claim->claim_amount,
            'status' => $claim->claim_status->label(),
            'expected' => $claim->expected_payment_date?->format('d M Y'),
            'paid_on' => $claim->payment_date?->format('d M Y'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(ExpenseClaim $claim): array
    {
        $placement = $claim->visit->placement;
        $status = $claim->claim_status;
        $receipts = $claim->items->whereNotNull('receipt_path')->count();
        $decided = in_array($status, [ClaimStatus::Approved, ClaimStatus::Paid, ClaimStatus::Rejected], true);

        return $this->row($claim) + [
            'subtitle' => $placement->student->full_name.' · '.$placement->company->shortName().', '.($placement->branch?->branch_name ?? '—'),
            'submitted' => $status === ClaimStatus::Draft ? 'Draft' : $claim->submitted_date->format('d M Y'),
            'approved_by' => in_array($status, [ClaimStatus::Approved, ClaimStatus::Paid], true) ? 'LI Administrator' : '—',
            'timeline' => [
                ['title' => $status === ClaimStatus::Draft ? 'Draft' : 'Submitted', 'text' => trans_choice('With :count receipt|With :count receipts', $receipts), 'meta' => $claim->submitted_date->format('d M'), 'state' => $status === ClaimStatus::Draft ? 'current' : 'done'],
                ['title' => $status === ClaimStatus::Rejected ? 'Rejected' : 'Admin review', 'text' => $claim->admin_remarks ? '“'.$claim->admin_remarks.'”' : ($decided ? 'Reviewed' : 'Waiting for the LI administrator'), 'state' => $decided ? 'done' : ($status === ClaimStatus::Pending ? 'current' : 'upcoming')],
                ['title' => 'Awaiting payment', 'text' => $claim->expected_payment_date ? 'Expected '.$claim->expected_payment_date->format('d M Y') : 'Bursary processing', 'state' => match ($status) {
                    ClaimStatus::Approved => 'current',
                    ClaimStatus::Paid => 'done',
                    default => 'upcoming',
                }],
                ['title' => 'Paid', 'text' => $claim->payment_date ? $claim->payment_date->format('d M Y').($claim->payment_reference ? ' · '.$claim->payment_reference : '') : '—', 'state' => $status === ClaimStatus::Paid ? 'done' : 'upcoming'],
            ],
        ];
    }

    private function money(float|int|string|null $amount): string
    {
        return 'RM '.number_format((float) $amount);
    }
}
