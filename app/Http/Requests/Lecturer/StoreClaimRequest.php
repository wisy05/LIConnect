<?php

namespace App\Http\Requests\Lecturer;

use App\Models\SupervisorVisit;
use App\Support\ClaimPolicy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreClaimRequest extends FormRequest
{
    /**
     * @var Collection<int, SupervisorVisit>|null
     */
    private ?Collection $claimable = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drafts may be incomplete; a submitted claim needs receipts and must stay
     * within the per-visit limit.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isDraft() ? 'nullable' : 'required';

        return [
            'action' => ['required', 'in:draft,submit'],
            'visit' => ['required', 'integer', Rule::in($this->claimableVisits()->pluck('visit_id')->all())],
            'items' => ['nullable', 'array'],
            'items.*.type' => ['required', Rule::in(array_keys(ClaimPolicy::ITEM_TYPES))],
            'items.*.details' => ['nullable', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
            'receipts' => [$required, 'array'],
            'receipts.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->isDraft()) {
                    return;
                }

                $branch = $this->visit()?->placement?->branch;
                $cap = ClaimPolicy::capForBranch($branch);
                $zone = ClaimPolicy::capZoneOf($branch);

                match (true) {
                    $cap === null => $validator->errors()->add('items', 'The company branch of this visit has no state, so its claim capping is unknown. Ask the LI admin to set the branch state first.'),
                    $cap === 0 => $validator->errors()->add('items', "Visits in {$zone} cannot be claimed (claim capping ".ClaimPolicy::CAPPING_YEAR.': RM 0).'),
                    ClaimPolicy::exceedsLimit($this->total(), $cap) => $validator->errors()->add('items', sprintf(
                        'The claim total (%s) exceeds the %d claim capping for %s (%s).',
                        ClaimPolicy::format($this->total()),
                        ClaimPolicy::CAPPING_YEAR,
                        $zone,
                        ClaimPolicy::format($cap),
                    )),
                    default => null,
                };
            },
        ];
    }

    /**
     * Mileage for the selected visit plus every expense item.
     */
    public function total(): float
    {
        $distance = (float) ($this->visit()?->distance_km ?? 0);

        return round(ClaimPolicy::mileage($distance) + collect($this->input('items', []))->sum(fn (array $item): float => (float) ($item['amount'] ?? 0)), 2);
    }

    /**
     * The signed-in lecturer's visits that can still be claimed.
     *
     * @return Collection<int, SupervisorVisit>
     */
    public function claimableVisits(): Collection
    {
        return $this->claimable ??= SupervisorVisit::query()
            ->claimable()
            ->where('lecturer_id', $this->user()?->lecturer?->lecturer_id)
            ->get();
    }

    /**
     * The selected visit (only when it is claimable).
     */
    public function visit(): ?SupervisorVisit
    {
        return $this->claimableVisits()->firstWhere('visit_id', (int) $this->input('visit'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.type' => 'item',
            'items.*.amount' => 'amount',
        ];
    }

    public function isDraft(): bool
    {
        return $this->input('action') === 'draft';
    }
}
