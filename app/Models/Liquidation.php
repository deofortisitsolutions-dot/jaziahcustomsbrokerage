<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Liquidation extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'total_budget' => 'decimal:2',
            'total_disbursed' => 'decimal:2',
            'total_actual' => 'decimal:2',
            'additional_releasing' => 'decimal:2',
            'reimbursement' => 'decimal:2',
            'cash_return' => 'decimal:2',
            'variance' => 'decimal:2',
            'liquidated_at' => 'datetime',
            'reimbursement_settled_at' => 'datetime',
            'cash_return_settled_at' => 'datetime',
        ];
    }

    public function budget()
    {
        return $this->belongsTo(BudgetRequest::class, 'budget_request_id');
    }

    public function liquidator()
    {
        return $this->belongsTo(User::class, 'liquidated_by');
    }

    public function reimbursementSettler()
    {
        return $this->belongsTo(User::class, 'reimbursement_settled_by');
    }

    public function cashReturnSettler()
    {
        return $this->belongsTo(User::class, 'cash_return_settled_by');
    }
}
