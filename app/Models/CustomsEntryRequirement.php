<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class CustomsEntryRequirement extends Model
{
    use Auditable;

    public const TYPES = ['IAS', 'PDEA', 'OTHER'];

    public const STATUSES = ['PENDING', 'SUBMITTED', 'COMPLETED', 'WAIVED'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function customsEntry()
    {
        return $this->belongsTo(CustomsEntry::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function document()
    {
        return $this->belongsTo(ShipmentDocument::class, 'shipment_document_id');
    }
}
