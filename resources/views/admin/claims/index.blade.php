@php
    use App\Support\ClaimPolicy;
@endphp

<x-layouts.portal portal="admin" title="Expense Claims">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Expense Claims']"
        title="Expense Claims"
        description="Review lecturer claims and record payment information."
    />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_440px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-ui.tabs
                :tabs="$tabs"
                param="status"
                :links="['awaiting' => route('admin.claims.payments.index')]"
            />

            <x-ui.table :headers="['Claim' => 'w-24', 'Lecturer' => '', 'Visit' => 'w-42.5', 'Amount' => 'w-28', 'Status' => 'w-28']">
                @foreach ($claims as $row)
                    <tr @class(['[&>td]:bg-primary-soft/50' => $row['id'] === ($claim['id'] ?? null)])>
                        <td class="font-semibold whitespace-nowrap">
                            <a href="{{ route('admin.claims.index', ['status' => request('status'), 'claim' => $row['id']]) }}" class="hover:text-primary">{{ $row['code'] }}</a>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.avatar :initials="$row['initials']" />
                                <div class="flex min-w-0 flex-col">
                                    <span class="font-semibold">{{ $row['lecturer'] }}</span>
                                    <span class="text-small font-medium text-fg-secondary">{{ $row['faculty'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $row['visit'] }}</td>
                        <td class="whitespace-nowrap">{{ ClaimPolicy::format($row['amount']) }}</td>
                        <td><x-ui.status-badge :status="$row['status']" /></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>

        @if ($claim)
        <form method="POST" action="{{ route('admin.claims.decide', $claim['id']) }}">
            @csrf

            <x-ui.card :title="$claim['code'].' · '.ClaimPolicy::format($claim['amount'])" :subtitle="$claim['subtitle']">
                <x-slot:actions>
                    <x-ui.status-badge :status="$claim['status']" />
                </x-slot:actions>

                <dl class="grid grid-cols-2 gap-4">
                    <x-ui.detail label="Visit">{{ $claim['visit_full'] }}</x-ui.detail>
                    <x-ui.detail label="Visit date">{{ $claim['visit_date'] }}</x-ui.detail>
                    <x-ui.detail label="Capping check ({{ $claim['cap_zone'] }})">
                        <x-ui.badge :status="$withinLimit ? 'success' : 'danger'">
                            @if ($claim['cap'] === null)
                                No capping (state unknown) ✗
                            @else
                                {{ $withinLimit ? '≤' : '>' }} RM {{ number_format($claim['cap']) }} {{ $withinLimit ? '✓' : '✗' }}
                            @endif
                        </x-ui.badge>
                    </x-ui.detail>
                    <x-ui.detail label="Receipts">{{ trans_choice(':count file|:count files', count($claim['receipts'])) }}</x-ui.detail>
                </dl>

                <ul class="flex flex-col">
                    @foreach ($claim['receipts'] as $receipt)
                        <x-ui.list-item icon="receipt" :title="$receipt['name']" :text="$receipt['meta']">
                            <a
                                href="{{ $receipt['url'] }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-line-strong bg-surface px-3 py-1 text-small font-semibold text-fg-secondary transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            >
                                <x-icon name="eye" class="size-3.5" />
                                View
                            </a>
                        </x-ui.list-item>
                    @endforeach
                </ul>

                @if ($claim['lecturer_remarks'])
                    <x-ui.detail label="Lecturer remarks">{{ $claim['lecturer_remarks'] }}</x-ui.detail>
                @endif

                @if ($claim['can_decide'])
                @error('decision')
                    <x-ui.alert tone="danger" icon="alert">{{ $message }}</x-ui.alert>
                @enderror
                <x-form.input name="expected_payment_date" type="date" label="Expected payment date" icon="calendar" hint="Required when approving." />
                <x-form.textarea name="remarks" label="Remarks" placeholder="Optional" hint="Required when rejecting." />

                <div class="flex flex-wrap justify-end gap-3">
                    <x-ui.button type="submit" name="decision" value="reject" variant="danger">Reject</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="approve" variant="success">Approve Claim</x-ui.button>
                </div>
                @else
                    <x-ui.detail label="Admin remarks">{{ $claim['remarks'] ?? '—' }}</x-ui.detail>
                @endif
            </x-ui.card>
        </form>
        @else
            <x-ui.alert tone="info" icon="alert">No claims in this list.</x-ui.alert>
        @endif
    </div>
</x-layouts.portal>
