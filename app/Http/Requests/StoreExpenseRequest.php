<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canPermission('expenses.*') ?? false;
    }

    public function rules(): array
    {
        $entryId = $this->input('customs_entry_id');

        return [
            'customs_entry_id' => ['required', 'exists:customs_entries,id'],
            'budget_request_id' => [
                'nullable',
                Rule::exists('budget_requests', 'id')->where(fn ($query) => $query->where('customs_entry_id', $entryId)),
            ],
            'charge_type_id' => ['required', 'exists:charge_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'expense_date' => ['required', 'date'],
            'payee' => ['nullable', 'string', 'max:160'],
            'receipt_no' => ['nullable', 'string', 'max:100'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'budget_request_id.exists' => 'The selected budget does not belong to this customs entry.',
        ];
    }
}
