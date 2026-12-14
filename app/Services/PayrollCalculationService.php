<?php

namespace App\Services;

use App\Models\Employee;
use Carbon\CarbonImmutable;

class PayrollCalculationService
{
    public function calculate(Employee $employee, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $attendance = $employee->attendanceRecords()
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();
        $periodDays = $start->diffInDays($end) + 1;
        $monthlySalary = (float) $employee->basic_monthly_salary;
        $basicPay = $this->periodBasePay($monthlySalary, $periodDays);
        $dailyRate = $monthlySalary / 22;
        $hourlyRate = $dailyRate / 8;
        $overtimeHours = (float) $attendance->sum('overtime_hours');
        $overtimePay = $overtimeHours * $hourlyRate * 1.25;
        $absenceDeduction = $attendance->where('status', 'ABSENT')->count() * $dailyRate;
        $minutesDeduction = ($attendance->sum('late_minutes') + $attendance->sum('undertime_minutes')) / 60 * $hourlyRate;

        $breakdown = [];
        if ($absenceDeduction + $minutesDeduction > 0) {
            $breakdown[] = [
                'employee_deduction_id' => null,
                'deduction_type' => 'ATTENDANCE',
                'description' => 'Absence, late, and undertime adjustments',
                'amount' => round($absenceDeduction + $minutesDeduction, 2),
            ];
        }

        $deductions = $employee->deductions()
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $end)
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $start))
            ->get();
        foreach ($deductions as $deduction) {
            if ($deduction->frequency === 'ONE-TIME' && $deduction->payrollSnapshots()->exists()) {
                continue;
            }
            $amount = (float) $deduction->amount;
            if ($deduction->frequency === 'MONTHLY' && $periodDays <= 16) {
                $amount /= 2;
            }
            $breakdown[] = [
                'employee_deduction_id' => $deduction->id,
                'deduction_type' => $deduction->deduction_type,
                'description' => $deduction->description,
                'amount' => round($amount, 2),
            ];
        }

        $statutoryTypes = ['SSS', 'PHILHEALTH', 'PAGIBIG', 'WITHHOLDING TAX'];
        $statutory = collect($breakdown)->whereIn('deduction_type', $statutoryTypes)->sum('amount');
        $other = collect($breakdown)->whereNotIn('deduction_type', $statutoryTypes)->sum('amount');
        $gross = $basicPay + $overtimePay;

        return [
            'item' => [
                'basic_pay' => round($basicPay, 2),
                'overtime_pay' => round($overtimePay, 2),
                'allowances' => 0,
                'gross_pay' => round($gross, 2),
                'statutory_deductions' => round($statutory, 2),
                'other_deductions' => round($other, 2),
                'net_pay' => round(max(0, $gross - $statutory - $other), 2),
                'days_present' => $attendance->where('status', 'PRESENT')->count(),
                'days_absent' => $attendance->where('status', 'ABSENT')->count(),
                'overtime_hours' => round($overtimeHours, 2),
                'late_minutes' => (int) $attendance->sum('late_minutes'),
                'undertime_minutes' => (int) $attendance->sum('undertime_minutes'),
            ],
            'deductions' => $breakdown,
        ];
    }

    private function periodBasePay(float $monthlySalary, int $periodDays): float
    {
        if ($periodDays >= 13 && $periodDays <= 16) {
            return $monthlySalary / 2;
        }
        if ($periodDays >= 27 && $periodDays <= 31) {
            return $monthlySalary;
        }

        return $monthlySalary / 30 * $periodDays;
    }
}
