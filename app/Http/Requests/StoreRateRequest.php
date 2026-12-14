<?php

namespace App\Http\Requests;

use App\Services\OperationalOptionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canPermission('rates.*') ?? false;
    }

    public function rules(): array
    {
        return [
            'charge_type_id' => ['required', 'exists:charge_types,id'],
            'port_id' => ['nullable', 'exists:ports,id'],
            'container_size' => ['nullable', 'string', 'max:20'],
            'cargo_type' => ['nullable', 'string', 'max:100'],
            'selectivity' => ['nullable', Rule::in(app(OperationalOptionService::class)->selectivityCodes())],
            'unit' => ['required', Rule::in(['FIXED', 'PER ENTRY', 'PER CONTAINER', 'PER DAY', 'PER CBM', 'PER RT', 'PER PACKAGE'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'vat_inclusive' => ['nullable', 'boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
