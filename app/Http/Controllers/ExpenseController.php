<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\ActualExpense;
use App\Models\Bank;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\CustomsEntry;
use App\Models\PaymentMethod;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = ActualExpense::with(['entry.shipment.consignee', 'chargeType', 'budget.liquidation']);
        if ($request->entry) {
            $query->where('customs_entry_id', $request->entry);
        }
        $unallocatedCount = (clone $query)->whereNull('budget_request_id')->count();
        if ($request->allocation === 'unallocated') {
            $query->whereNull('budget_request_id');
        }
        $expenses = $query->latest('expense_date')->paginate(30)->withQueryString();

        return view('expenses.index', compact('expenses', 'unallocatedCount'));
    }

    public function create(Request $request)
    {
        return view('expenses.form', $this->formData(new ActualExpense([
            'customs_entry_id' => $request->entry,
            'budget_request_id' => $request->budget,
        ])));
    }

    public function store(StoreExpenseRequest $request)
    {
        $data = $request->validated();
        app(ClosedJobGuard::class)->assertEntryOpen(CustomsEntry::findOrFail($data['customs_entry_id']));
        DB::transaction(fn () => ActualExpense::create($data + ['created_by' => auth()->id()]));

        return redirect()->route('expenses.index')->with('success', 'Actual expense recorded.');
    }

    public function edit(ActualExpense $expense)
    {
        $this->ensureExpenseJobOpen($expense);
        abort_if($expense->isFinalized(), 422, 'Finalized liquidation expenses are locked.');
        return view('expenses.form', $this->formData($expense));
    }

    public function update(StoreExpenseRequest $request, ActualExpense $expense)
    {
        $data = $request->validated();
        $this->ensureExpenseJobOpen($expense);
        app(ClosedJobGuard::class)->assertEntryOpen(CustomsEntry::findOrFail($data['customs_entry_id']));
        DB::transaction(fn () => ActualExpense::lockForUpdate()->findOrFail($expense->id)->update($data));

        return redirect()->route('expenses.index')->with('success', 'Actual expense updated.');
    }

    public function destroy(ActualExpense $expense)
    {
        $this->ensureExpenseJobOpen($expense);
        DB::transaction(fn () => ActualExpense::lockForUpdate()->findOrFail($expense->id)->delete());

        return back()->with('success', 'Expense deleted.');
    }

    private function formData(ActualExpense $expense): array
    {
        return [
            'expense' => $expense,
            'entries' => CustomsEntry::with('shipment.consignee')->latest()->limit(500)->get(),
            'budgets' => BudgetRequest::whereNotIn('status', ['LIQUIDATED', 'CLOSED'])
                ->whereDoesntHave('liquidation', fn ($query) => $query->whereIn('status', ['LIQUIDATED', 'CLOSED']))
                ->latest()->limit(500)->get(),
            'charges' => ChargeType::where('is_active', true)->orderBy('name')->get(),
            'methods' => PaymentMethod::orderBy('name')->get(),
            'banks' => Bank::orderBy('name')->get(),
        ];
    }

    private function ensureExpenseJobOpen(ActualExpense $expense): void
    {
        if ($expense->entry) {
            app(ClosedJobGuard::class)->assertEntryOpen($expense->entry);
        }
    }
}
