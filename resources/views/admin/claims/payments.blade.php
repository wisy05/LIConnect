@php
    use App\Support\ClaimPolicy;
    use App\Support\Status;
@endphp

<x-layouts.portal portal="admin" title="Record Claim Payment">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Expense Claims', 'Awaiting payment']"
        title="Record Claim Payment"
        description="Update claims once the university bursary has made payment."
    />

    <x-ui.alert tone="info" icon="alert">
        LIConnect does not transfer money. It records the approval decision, expected payment date and actual payment date for tracking.
    </x-ui.alert>

    <x-ui.table :headers="['Claim' => 'w-27.5', 'Lecturer' => '', 'Amount' => 'w-30', 'Approved on' => 'w-32.5', 'Expected payment' => 'w-40', 'Payment date' => 'w-42.5', '' => 'w-42.5']">
        @foreach ($payments as $payment)
            <tr>
                <td class="font-semibold whitespace-nowrap">{{ $payment['code'] }}</td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$payment['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $payment['lecturer'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $payment['visit'] }}</span>
                        </div>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ ClaimPolicy::format($payment['amount']) }}</td>
                <td class="whitespace-nowrap">{{ $payment['approved_on'] }}</td>
                <td class="whitespace-nowrap">{{ $payment['expected'] }}</td>
                <td>
                    <x-ui.badge :status="Status::tone($payment['payment'])">
                        {{ $payment['payment'] }}{{ isset($payment['paid_on']) ? ' '.$payment['paid_on'] : '' }}
                    </x-ui.badge>
                </td>
                <td>
                    @if ($payment['payment'] === 'Paid')
                        <x-ui.button variant="secondary" :href="route('admin.claims.index', ['claim' => $payment['id']])">View</x-ui.button>
                    @else
                        <x-ui.button class="whitespace-nowrap" :data-modal-open="'pay-'.$payment['id']">Mark as Paid</x-ui.button>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    @foreach ($payments as $payment)
        @continue($payment['payment'] === 'Paid')

        <x-ui.modal
            :id="'pay-'.$payment['id']"
            :title="'Mark claim '.$payment['code'].' as paid'"
            :subtitle="$payment['lecturer'].' · '.ClaimPolicy::format($payment['amount'])"
            width="max-w-130"
        >
            <form method="POST" action="{{ route('admin.claims.payments.store', $payment['id']) }}" class="flex flex-col gap-4">
                @csrf

                <x-form.input name="payment_date" type="date" label="Payment date" icon="calendar" :id="'payment_date-'.$payment['id']" :value="now()->toDateString()" />
                <x-form.input name="reference" label="Bursary reference no." placeholder="PV-2026-11-0457" :id="'reference-'.$payment['id']" />
                <x-form.textarea name="remarks" label="Remarks" placeholder="Optional" :id="'remarks-'.$payment['id']" />

                <div class="flex justify-end gap-3">
                    <x-ui.button variant="secondary" data-modal-close>Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="success">Confirm Payment</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-layouts.portal>
