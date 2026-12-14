<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class EmployeeDeduction extends Model
{
    use Auditable;

    public const TYPES = ['SSS', 'PHILHEALTH', 'PAGIBIG', 'WITHHOLDING TAX', 'LOAN', 'CASH ADVANCE', 'OTHER'];

    public const FREQUENCIES = ['PER PAYROLL', 'MONTHLY', 'ONE-TIME'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function payrollSnapshots()
    {
        return $this->hasMany(PayrollItemDeduction::class);
    }
}
