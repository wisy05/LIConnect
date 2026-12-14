{{--
    One editable expense row on the claim form.
    $index is a number, or "__INDEX__" inside the <template> used by "Add item".
--}}
@php
    $control = 'block w-full rounded-md border border-line bg-surface px-2.5 py-1.5 text-body text-fg focus:border-primary focus:ring-3 focus:ring-primary/15 focus:outline-none';
@endphp

<tr data-claim-item>
    <td>
        <select name="items[{{ $index }}][type]" aria-label="Item" class="{{ $control }}">
            @foreach ($itemTypes as $value => $label)
                <option value="{{ $value }}" @selected(($item['type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="text" name="items[{{ $index }}][details]" value="{{ $item['details'] ?? '' }}" aria-label="Details" placeholder="Details" class="{{ $control }}">
    </td>
    <td class="text-fg-secondary">{{ $item['receipt'] ?? 'Upload below' }}</td>
    <td>
        <input
            type="number"
            name="items[{{ $index }}][amount]"
            value="{{ $item['amount'] ?? '' }}"
            min="0"
            step="0.01"
            aria-label="Amount (RM)"
            placeholder="0.00"
            data-claim-amount
            @class([$control, 'border-danger' => $errors->has("items.{$index}.amount")])
        >
    </td>
    <td>
        <button type="button" data-claim-remove class="rounded-md p-1 text-fg-secondary hover:bg-subtle hover:text-danger" aria-label="Remove item">
            <x-icon name="x" class="size-4" />
        </button>
    </td>
</tr>
