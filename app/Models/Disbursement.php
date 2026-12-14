<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Disbursement extends Model
{
    use Auditable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'disbursement_date' => 'date'];
    }

    public function budget()
    {
        return $this->belongsTo(BudgetRequest::class, 'budget_request_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
