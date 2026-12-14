<?php

namespace App\Http\Requests;

use App\Services\OperationalOptionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomsEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canPermission('customs.*') || $this->user()?->canPermission('shipments.*');
    }

    public function rules(): array
    {
        $options = app(OperationalOptionService::class);
        $entry = $this->route('customs_entry');
        $id = $entry?->id;

        return [
            'shipment_id' => ['required', 'exists:shipments,id'],
            'entry_no' => ['required', 'string', 'max:80', Rule::unique('customs_entries', 'entry_no')->ignore($id)],
            'split_label' => ['nullable', 'string', 'max:80'],
            'cargo_quantity' => ['nullable', 'numeric', 'min:0'],
            'cargo_quantity_unit' => ['nullable', Rule::in(['CONTAINER', 'PACKAGE', 'CBM', 'RT'])],
            'date_filed' => ['nullable', 'date'],
            'port_id' => ['nullable', 'exists:ports,id'],
            'selectivity' => ['nullable', Rule::in($options->selectivityCodes())],
            'status' => ['required', Rule::in([$entry?->status ?? 'ON PROCESS'])],
            'current_stage' => ['required', Rule::in([$entry?->current_stage ?? 'FILED'])],
            'storage_last_date' => ['nullable', 'date'],
            'extended_storage_date' => ['nullable', 'date', 'after_or_equal:storage_last_date'],
            'do_last_date' => ['nullable', 'date'],
            'detention_start_date' => ['nullable', 'date'],
            'detention_terms' => ['nullable', 'string', 'max:255'],
            'trucking_provider_id' => ['nullable', 'exists:trucking_providers,id'],
            'released_date' => ['nullable', 'date', 'after_or_equal:date_filed'],
            'pull_out_date' => ['nullable', 'date', 'after_or_equal:released_date'],
            'delivery_date' => ['nullable', 'date', 'after_or_equal:pull_out_date'],
            'portal_status' => ['nullable', 'string', 'max:150'],
            'folder_location' => ['nullable', 'string', 'max:255'],
            'examiner_id' => [
                'nullable',
                Rule::exists('customs_personnel', 'id')->where(fn ($query) => $query->where('personnel_type', 'EXAMINER')),
            ],
            'appraiser_id' => [
                'nullable',
                Rule::exists('customs_personnel', 'id')->where(fn ($query) => $query->where('personnel_type', 'APPRAISER')),
            ],
            'annotation' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'container_ids' => ['nullable', 'array'],
            'container_ids.*' => ['integer', 'distinct', 'exists:containers,id'],
        ];
    }
}
