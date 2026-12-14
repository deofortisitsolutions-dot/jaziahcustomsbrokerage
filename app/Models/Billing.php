<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Billing extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['billing_date' => 'date', 'due_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function entry()
    {
        return $this->belongsTo(CustomsEntry::class, 'customs_entry_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function lines()
    {
        return $this->hasMany(BillingLine::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, (float) $this->amount - $this->paid_amount);
    }
}
