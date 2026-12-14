<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ReleasingBatch extends Model
{
    use Auditable;

    public const STATUSES = ['OPEN', 'FOR APPROVAL', 'APPROVED', 'FOR LIQUIDATION', 'CLOSED'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date', 'approved_at' => 'datetime'];
    }

    public function entries()
    {
        return $this->belongsToMany(CustomsEntry::class, 'releasing_batch_entries');
    }

    public function budgets()
    {
        return $this->hasMany(BudgetRequest::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
