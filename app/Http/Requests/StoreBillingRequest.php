<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canPermission('billings.*') ?? false;
    }

    public function rules(): array
    {
        $shipmentId = $this->input('shipment_id');
        $billing = $this->route('billing');

        return [
            'shipment_id' => ['required', 'exists:shipments,id'],
            'customs_entry_id' => [
                'nullable',
                Rule::exists('customs_entries', 'id')->where(fn ($query) => $query->where('shipment_id', $shipmentId)),
            ],
            'invoice_no' => ['nullable', 'string', 'max:100', Rule::unique('billings', 'invoice_no')->ignore($billing?->id)],
            'billing_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:billing_date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['PENDING', 'PARTIAL', 'PAID', 'CANCELLED'])],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'customs_entry_id.exists' => 'The selected customs entry does not belong to this shipment.',
        ];
    }
}
