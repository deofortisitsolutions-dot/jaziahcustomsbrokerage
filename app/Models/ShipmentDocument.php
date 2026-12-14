<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ShipmentDocument extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function customsEntry()
    {
        return $this->belongsTo(CustomsEntry::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
