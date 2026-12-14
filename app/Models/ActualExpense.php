<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ActualExpense extends Model
{
    use Auditable;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(fn (self $expense) => $expense->ensureEditable());
        static::deleting(fn (self $expense) => $expense->ensureEditable());
    }

    private function ensureEditable(): void
    {
        // Check both sides of a reassignment so a finalized expense cannot be
        // detached from its budget or moved into another finalized ledger.
        $ids = array_filter([$this->getRawOriginal('budget_request_id'), $this->budget_request_id]);
        $budgets = BudgetRequest::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        foreach ($budgets as $budget) {
            if (in_array($budget->status, ['LIQUIDATED', 'CLOSED'], true)
                || $budget->liquidation()->whereIn('status', ['LIQUIDATED', 'CLOSED'])->exists()) {
                throw ValidationException::withMessages([
                    'budget_request_id' => 'Expenses are locked after liquidation approval. Approved liquidations must return to review before corrections; closed liquidations cannot be changed.',
                ]);
            }
        }
    }

    public function isFinalized(): bool
    {
        return $this->budget && (in_array($this->budget->status, ['LIQUIDATED', 'CLOSED'], true)
            || in_array($this->budget->liquidation?->status, ['LIQUIDATED', 'CLOSED'], true));
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'expense_date' => 'date'];
    }

    public function entry()
    {
        return $this->belongsTo(CustomsEntry::class, 'customs_entry_id');
    }

    public function budget()
    {
        return $this->belongsTo(BudgetRequest::class, 'budget_request_id');
    }

    public function chargeType()
    {
        return $this->belongsTo(ChargeType::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
}
