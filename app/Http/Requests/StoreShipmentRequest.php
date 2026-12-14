<?php

namespace App\Http\Requests;

use App\Services\OperationalOptionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canPermission('shipments.*') ?? false;
    }

    public function rules(): array
    {
        $options = app(OperationalOptionService::class);

        return [
            'bl_no' => ['nullable', 'string', 'max:120'],
            'consignee_id' => ['nullable', 'exists:consignees,id'],
            'consignor_id' => ['nullable', 'exists:consignors,id'],
            'shipping_line_id' => ['nullable', 'exists:shipping_lines,id'],
            'vessel' => ['nullable', 'string', 'max:150'],
            'voyage_no' => ['nullable', 'string', 'max:80'],
            'eta' => ['nullable', 'date'],
            'arrival_date' => ['nullable', 'date', 'after_or_equal:eta'],
            'commodity' => ['nullable', 'string'],
            'origin_port' => ['nullable', 'string', 'max:120'],
            'destination_port_id' => ['nullable', 'exists:ports,id'],
            'delivery_location' => ['nullable', 'string', 'max:150'],
            'shipment_status' => ['required', Rule::in($options->statusCodes('SHIPMENT'))],
            'notes' => ['nullable', 'string'],
            'entry_selectivity' => ['sometimes', 'array'],
            'entry_selectivity.*' => ['nullable', Rule::in($options->selectivityCodes())],
        ];
    }
}
