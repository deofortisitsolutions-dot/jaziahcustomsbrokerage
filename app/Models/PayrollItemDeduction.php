<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollItemDeduction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function payrollItem()
    {
        return $this->belongsTo(PayrollItem::class);
    }

    public function sourceDeduction()
    {
        return $this->belongsTo(EmployeeDeduction::class, 'employee_deduction_id');
    }
}
