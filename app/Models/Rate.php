<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Rate extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:4', 'vat_rate' => 'decimal:4', 'vat_inclusive' => 'boolean', 'effective_from' => 'date', 'effective_to' => 'date', 'is_active' => 'boolean'];
    }

    public function port()
    {
        return $this->belongsTo(Port::class);
    }

    public function chargeType()
    {
        return $this->belongsTo(ChargeType::class);
    }
}
