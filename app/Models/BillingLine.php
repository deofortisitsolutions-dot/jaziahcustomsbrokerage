<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class BillingLine extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function billing()
    {
        return $this->belongsTo(Billing::class);
    }

    public function chargeType()
    {
        return $this->belongsTo(ChargeType::class);
    }
}
