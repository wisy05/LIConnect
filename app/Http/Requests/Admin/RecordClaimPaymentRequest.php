<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecordClaimPaymentRequest extends FormRequest
{
    /**
     * Re-open this claim's "Mark as paid" modal when validation fails.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.claims.payments.index').'#pay-'.$this->route('claim')?->getKey();
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reference' => 'bursary reference no.',
        ];
    }
}
