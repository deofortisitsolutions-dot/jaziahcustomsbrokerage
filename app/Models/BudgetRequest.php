<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class BudgetRequest extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['cash_on_hand' => 'decimal:2', 'already_paid' => 'decimal:2', 'total_budget' => 'decimal:2', 'lacking_amount' => 'decimal:2', 'requested_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function entry()
    {
        return $this->belongsTo(CustomsEntry::class, 'customs_entry_id');
    }

    public function batch()
    {
        return $this->belongsTo(ReleasingBatch::class, 'releasing_batch_id');
    }

    public function lines()
    {
        return $this->hasMany(BudgetLine::class);
    }

    public function disbursements()
    {
        return $this->hasMany(Disbursement::class);
    }

    public function expenses()
    {
        return $this->hasMany(ActualExpense::class);
    }

    public function liquidation()
    {
        return $this->hasOne(Liquidation::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
