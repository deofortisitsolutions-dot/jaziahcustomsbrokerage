<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\PayrollCalculationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PayrollController extends Controller
{
    public function __construct(private PayrollCalculationService $calculator) {}

    public function index(Request $request)
    {
        $query = PayrollRun::withCount('items')->withSum('items', 'gross_pay')->withSum('items', 'net_pay');
        if ($request->status) {
            $query->where('status', $request->status);
        }

        return view('hr.payroll.index', ['runs' => $query->latest('period_end')->paginate(30)->withQueryString()]);
    }

    public function create()
    {
        return view('hr.payroll.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start', Rule::unique('payroll_runs')->where(fn ($query) => $query->where('period_start', $request->period_start))],
            'pay_date' => ['required', 'date', 'after_or_equal:period_end'],
            'notes' => ['nullable', 'string'],
        ]);
        $employees = Employee::where('employment_status', 'ACTIVE')->orderBy('last_name')->get();
        if ($employees->isEmpty()) {
            throw ValidationException::withMessages(['period_start' => 'At least one active employee is required to generate payroll.']);
        }

        $run = DB::transaction(function () use ($data, $employees) {
            $run = PayrollRun::create($data + [
                'payroll_no' => 'PAY-'.str_replace('-', '', $data['pay_date']).'-'.Str::upper(Str::random(5)),
                'status' => 'DRAFT',
                'created_by' => auth()->id(),
            ]);
            $start = CarbonImmutable::parse($data['period_start']);
            $end = CarbonImmutable::parse($data['period_end']);
            foreach ($employees as $employee) {
                $calculation = $this->calculator->calculate($employee, $start, $end);
                $item = $run->items()->create($calculation['item'] + ['employee_id' => $employee->id]);
                $item->deductions()->createMany($calculation['deductions']);
            }

            return $run;
        });

        return redirect()->route('hr.payroll.show', $run)->with('success', 'Draft payroll generated.');
    }

    public function show(PayrollRun $payroll)
    {
        $payroll->load(['items.employee', 'items.deductions', 'creator', 'approver']);

        return view('hr.payroll.show', compact('payroll'));
    }

    public function updateItem(Request $request, PayrollRun $payroll, PayrollItem $item)
    {
        abort_unless($item->payroll_run_id === $payroll->id, 404);
        abort_if($payroll->status !== 'DRAFT', 422, 'Only draft payroll items can be changed.');
        $data = $request->validate([
            'basic_pay' => ['required', 'numeric', 'min:0'],
            'overtime_pay' => ['required', 'numeric', 'min:0'],
            'allowances' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
        ]);
        $gross = (float) $data['basic_pay'] + (float) $data['overtime_pay'] + (float) $data['allowances'];
        $deductions = (float) $item->statutory_deductions + (float) $item->other_deductions;
        $item->update($data + ['gross_pay' => round($gross, 2), 'net_pay' => round(max(0, $gross - $deductions), 2)]);

        return back()->with('success', 'Payroll item updated.');
    }

    public function advance(Request $request, PayrollRun $payroll)
    {
        $request->validate(['status' => ['required', Rule::in(PayrollRun::STATUSES)]]);
        DB::transaction(function () use ($request, $payroll) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($payroll->id);
            $allowed = ['DRAFT' => 'APPROVED', 'APPROVED' => 'PAID'];
            if (($allowed[$run->status] ?? null) !== $request->status) {
                throw ValidationException::withMessages(['status' => "Cannot move payroll from {$run->status} to {$request->status}."]);
            }
            if (! $run->items()->exists()) {
                throw ValidationException::withMessages(['status' => 'Payroll has no employee items.']);
            }
            $changes = ['status' => $request->status];
            if ($request->status === 'APPROVED') {
                $changes += ['approved_by' => auth()->id(), 'approved_at' => now()];
            } else {
                $changes += ['paid_by' => auth()->id(), 'paid_at' => now()];
            }
            $run->update($changes);
        });

        return back()->with('success', 'Payroll status updated.');
    }

    public function payslip(PayrollRun $payroll, PayrollItem $item)
    {
        abort_unless($item->payroll_run_id === $payroll->id, 404);
        $item->load(['employee', 'deductions', 'payrollRun']);

        return view('hr.payroll.payslip', compact('item'));
    }
}
