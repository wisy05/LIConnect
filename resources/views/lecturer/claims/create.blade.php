@php
    use App\Support\ClaimPolicy;

    $selectedVisit = collect($visits)->firstWhere('id', (int) old('visit', request('visit'))) ?? $visits[0] ?? ['id' => null, 'mode' => '—', 'distance' => 0, 'status' => '—', 'cap' => null, 'zone' => '—'];
    $rows = old('items', $items);
    $mileage = ClaimPolicy::mileage($selectedVisit['distance']);
    $total = round($mileage + collect($rows)->sum(fn (array $row): float => (float) ($row['amount'] ?? 0)), 2);
    $cap = $selectedVisit['cap'];
    $usedPercent = $cap ? (int) round($total / $cap * 100) : 100;
    $isOverLimit = ClaimPolicy::exceedsLimit($total, $cap);
@endphp

<x-layouts.portal portal="lecturer" title="New Expense Claim">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Expense Claims', 'New Claim']"
        title="New Expense Claim"
        description="Claim travel expenses for a completed physical supervision visit."
    />

    <div
        class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]"
        data-claim-form
        data-rate="{{ ClaimPolicy::MILEAGE_RATE }}"
    >
        <form method="POST" action="{{ route('lecturer.claims.store') }}" enctype="multipart/form-data" class="flex min-w-0 flex-col gap-6">
            @csrf

            <x-ui.card title="Visit">
                @if (empty($visits))
                    <x-ui.alert tone="info" icon="alert">You have no completed physical visits left to claim. Record a visit first.</x-ui.alert>
                @endif

                <x-form.select name="visit" label="Supervision visit" data-claim-visit>
                    @foreach ($visits as $visit)
                        <option
                            value="{{ $visit['id'] }}"
                            data-mode="{{ $visit['mode'] }}"
                            data-distance="{{ $visit['distance'] }}"
                            data-status="{{ $visit['status'] }}"
                            data-cap="{{ $visit['cap'] ?? '' }}"
                            data-zone="{{ $visit['zone'] }}"
                            @selected($visit['id'] === $selectedVisit['id'])
                        >{{ $visit['label'] }}</option>
                    @endforeach
                </x-form.select>

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-ui.detail label="Mode"><span data-claim-mode>{{ $selectedVisit['mode'] }}</span></x-ui.detail>
                    <x-ui.detail label="Distance (return)">≈ <span data-claim-distance>{{ $selectedVisit['distance'] }}</span> km</x-ui.detail>
                    <x-ui.detail label="Visit status"><span data-claim-status>{{ $selectedVisit['status'] }}</span></x-ui.detail>
                </dl>
            </x-ui.card>

            <x-ui.card title="Expense items">
                <x-slot:actions>
                    <x-ui.button variant="secondary" icon="plus" data-claim-add>Add item</x-ui.button>
                </x-slot:actions>

                @error('items')
                    <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
                @enderror

                <x-ui.table :headers="['Item' => 'w-40', 'Details' => '', 'Receipt' => 'w-40', 'Amount (RM)' => 'w-32', '' => 'w-12']">
                    <tr>
                        <td class="font-semibold">Mileage</td>
                        <td><span data-claim-distance>{{ $selectedVisit['distance'] }}</span> km × RM {{ number_format(ClaimPolicy::MILEAGE_RATE, 2) }}</td>
                        <td class="text-fg-secondary">Auto-calculated</td>
                        <td class="font-semibold" data-claim-mileage>{{ number_format($mileage, 2) }}</td>
                        <td></td>
                    </tr>
                    @foreach ($rows as $index => $item)
                        @include('lecturer.claims.partials.item-row', ['index' => $index, 'item' => $item])
                    @endforeach
                    <tr data-claim-total-row>
                        <td class="font-semibold">Total</td>
                        <td colspan="2"></td>
                        <td colspan="2" class="font-semibold text-primary">RM <span data-claim-total>{{ number_format($total, 2) }}</span></td>
                    </tr>
                </x-ui.table>

                <template data-claim-template>
                    @include('lecturer.claims.partials.item-row', ['index' => '__INDEX__', 'item' => []])
                </template>

                <x-form.file name="receipts[]" label="Receipts" placeholder="Upload all receipts (PDF/JPG, max 10MB)" accept=".pdf,.jpg,.jpeg,.png" multiple />
                <x-form.textarea name="remarks" label="Remarks (optional)" placeholder="Any notes for the administrator…" />

                <div class="flex flex-wrap justify-end gap-3">
                    <x-ui.button type="submit" name="action" value="draft" variant="secondary">Save Draft</x-ui.button>
                    <x-ui.button type="submit" name="action" value="submit">Submit Claim</x-ui.button>
                </div>
            </x-ui.card>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Claim capping">
                <div class="flex flex-col gap-1">
                    <p class="text-small font-medium text-fg-secondary">This claim</p>
                    <p class="text-display font-extrabold text-primary">RM <span data-claim-total>{{ number_format($total, 2) }}</span></p>
                    <p class="text-small font-medium text-fg-muted">
                        Capping for <span data-claim-zone>{{ $selectedVisit['zone'] }}</span>:
                        RM <span data-claim-cap>{{ $cap === null ? '—' : number_format($cap, 2) }}</span> per visit ({{ $cappingYear }})
                    </p>
                </div>

                <div data-claim-usage>
                    <x-ui.progress
                        label="Used of the capping"
                        :caption="$usedPercent.'%'"
                        :value="min($total, $cap ?? 0)"
                        :max="max(1, $cap ?? 0)"
                    />
                </div>

                <x-ui.alert tone="success" data-claim-within :hidden="$isOverLimit">
                    Within the capping. You can still add up to RM <span data-claim-remaining>{{ number_format(ClaimPolicy::remaining($total, $cap), 2) }}</span>.
                </x-ui.alert>
                <x-ui.alert tone="danger" data-claim-over :hidden="! $isOverLimit">
                    Over the capping (or the visit’s state has no capping). This claim cannot be submitted.
                </x-ui.alert>
            </x-ui.card>

            <x-ui.card title="Claim capping {{ $cappingYear }} by state">
                <ul class="flex flex-col gap-1.5 text-small">
                    @foreach (collect($capping)->sortDesc() as $state => $amount)
                        <li class="flex justify-between gap-3">
                            <span class="text-fg-secondary">{{ $state }}{{ $state === 'Kuala Lumpur' ? ' / Cyberjaya / Bangi' : '' }}</span>
                            <span class="font-semibold text-fg">{{ $amount > 0 ? ClaimPolicy::format($amount) : 'Not claimable' }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="text-small text-fg-muted">Source: JK LI FTMK briefing. Capping updates are announced by email.</p>
            </x-ui.card>

            <x-ui.card title="What happens next">
                <x-ui.timeline :items="[
                    ['title' => 'Submitted', 'text' => 'You submit the claim', 'state' => 'current'],
                    ['title' => 'Admin review', 'text' => 'Approved / rejected with remarks'],
                    ['title' => 'Expected payment date', 'text' => 'Set by admin'],
                    ['title' => 'Paid', 'text' => 'Payment date recorded'],
                ]" />
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
