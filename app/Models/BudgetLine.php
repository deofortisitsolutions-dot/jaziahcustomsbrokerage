<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class BudgetLine extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_rate' => 'decimal:4', 'vat_rate' => 'decimal:4', 'amount' => 'decimal:2'];
    }

    public function budget()
    {
        return $this->belongsTo(BudgetRequest::class, 'budget_request_id');
    }

    public function chargeType()
    {
        return $this->belongsTo(ChargeType::class);
    }

    public function rate()
    {
        return $this->belongsTo(Rate::class);
    }
}
