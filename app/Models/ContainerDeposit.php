<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ContainerDeposit extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'refund_amount' => 'decimal:2', 'paid_at' => 'date', 'for_refund_at' => 'date', 'refunded_at' => 'date'];
    }

    public function entry()
    {
        return $this->belongsTo(CustomsEntry::class, 'customs_entry_id');
    }

    public function container()
    {
        return $this->belongsTo(Container::class);
    }

    public function shippingLine()
    {
        return $this->belongsTo(ShippingLine::class);
    }
}
