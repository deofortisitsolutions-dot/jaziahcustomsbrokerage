<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_role_can_manage_employee_profiles_and_other_roles_are_forbidden(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($viewer)->get(route('hr.employees.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('hr.employees.index'))->assertOk();
        $this->get(route('hr.employees.create'))->assertOk()->assertSee('New Employee');

        $this->post(route('hr.employees.store'), [
            'employee_no' => 'EMP-0001',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria.santos@example.test',
            'hire_date' => '2026-01-05',
            'department' => 'Operations',
            'job_title' => 'Documentation Specialist',
            'employment_status' => 'ACTIVE',
            'basic_monthly_salary' => 22000,
        ])->assertRedirect();

        $employee = Employee::firstOrFail();
        $this->get(route('hr.employees.show', $employee))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertSee('Payroll Identifiers');
    }

    public function test_attendance_deduction_payroll_and_payslip_workflow_is_reconciled(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);
        $employee = Employee::factory()->create(['basic_monthly_salary' => 22000]);
        $this->actingAs($hr)->post(route('hr.attendance.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2026-08-03',
            'status' => 'PRESENT',
            'time_in' => '08:00',
            'time_out' => '18:00',
            'break_minutes' => 60,
            'late_minutes' => 60,
            'undertime_minutes' => 0,
        ])->assertSessionHasNoErrors();

        $attendance = AttendanceRecord::firstOrFail();
        $this->assertSame(8.0, (float) $attendance->regular_hours);
        $this->assertSame(1.0, (float) $attendance->overtime_hours);

        $this->post(route('hr.deductions.store'), [
            'employee_id' => $employee->id,
            'deduction_type' => 'SSS',
            'description' => 'SSS employee contribution',
            'amount' => 1000,
            'frequency' => 'PER PAYROLL',
            'effective_from' => '2026-08-01',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('employee_deductions', 1);

        $this->post(route('hr.payroll.store'), [
            'period_start' => '2026-08-01',
            'period_end' => '2026-08-15',
            'pay_date' => '2026-08-15',
        ])->assertSessionHasNoErrors();

        $run = PayrollRun::firstOrFail();
        $item = PayrollItem::with('deductions')->firstOrFail();
        $this->assertSame(11000.0, (float) $item->basic_pay);
        $this->assertSame(156.25, (float) $item->overtime_pay);
        $this->assertSame(1000.0, (float) $item->statutory_deductions);
        $this->assertSame(125.0, (float) $item->other_deductions);
        $this->assertSame(10031.25, (float) $item->net_pay);
        $this->assertCount(2, $item->deductions);

        $this->patch(route('hr.payroll.items.update', [$run, $item]), [
            'basic_pay' => $item->basic_pay,
            'overtime_pay' => $item->overtime_pay,
            'allowances' => 500,
            'remarks' => 'Transportation allowance',
        ])->assertSessionHasNoErrors();
        $this->assertSame(10531.25, (float) $item->fresh()->net_pay);

        $this->get(route('hr.payroll.payslip', [$run, $item]))
            ->assertOk()
            ->assertSee($employee->full_name)
            ->assertSee('10,531.25');

        $this->post(route('hr.payroll.status', $run), ['status' => 'PAID'])
            ->assertSessionHasErrors('status');
        $this->post(route('hr.payroll.status', $run), ['status' => 'APPROVED'])
            ->assertSessionHasNoErrors();
        $this->patch(route('hr.payroll.items.update', [$run, $item]), [
            'basic_pay' => 1,
            'overtime_pay' => 0,
            'allowances' => 0,
        ])->assertStatus(422);
        $this->post(route('hr.payroll.status', $run), ['status' => 'PAID'])
            ->assertSessionHasNoErrors();

        $run->refresh();
        $this->assertSame('PAID', $run->status);
        $this->assertSame($hr->id, $run->approved_by);
        $this->assertSame($hr->id, $run->paid_by);
    }

    public function test_one_time_deduction_is_not_reused_in_a_later_payroll(): void
    {
        $employee = Employee::factory()->create();
        $deduction = EmployeeDeduction::create([
            'employee_id' => $employee->id,
            'deduction_type' => 'CASH ADVANCE',
            'description' => 'Cash advance recovery',
            'amount' => 500,
            'frequency' => 'ONE-TIME',
            'effective_from' => '2026-08-01',
            'is_active' => true,
        ]);
        $hr = User::factory()->create(['role' => 'hr']);
        $this->actingAs($hr)->post(route('hr.payroll.store'), [
            'period_start' => '2026-08-01', 'period_end' => '2026-08-15', 'pay_date' => '2026-08-15',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_item_deductions', ['employee_deduction_id' => $deduction->id, 'amount' => 500]);

        $this->post(route('hr.payroll.store'), [
            'period_start' => '2026-08-16', 'period_end' => '2026-08-31', 'pay_date' => '2026-08-31',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $deduction->payrollSnapshots()->count());
    }
}
