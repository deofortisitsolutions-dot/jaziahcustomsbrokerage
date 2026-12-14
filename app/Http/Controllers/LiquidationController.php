<?php

namespace App\Http\Controllers;

use App\Models\BudgetRequest;
use App\Models\ActualExpense;
use App\Services\LiquidationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LiquidationController extends Controller
{
    public function index()
    {
        return view('liquidations.index', [
            'budgets' => BudgetRequest::with(['entry.shipment.consignee', 'liquidation'])
                ->where(fn ($query) => $query->whereHas('disbursements')
                    ->orWhere(fn ($query) => $query->whereNotNull('approved_at')->where('lacking_amount', '<=', 0)))
                ->latest()
                ->paginate(25),
        ]);
    }

    public function show(BudgetRequest $budget, LiquidationService $service)
    {
        $budget->load([
            'entry.shipment.consignee',
            'entry.deposits',
            'lines.chargeType',
            'disbursements',
            'expenses.chargeType',
            'liquidation',
        ]);
        $liquidation = $service->preview($budget);

        return view('liquidations.show', [
            'budget' => $budget,
            'liquidation' => $liquidation,
            'allowedStatuses' => $service->allowedStatuses($liquidation),
            'unallocatedExpenseCount' => ActualExpense::where('customs_entry_id', $budget->customs_entry_id)->whereNull('budget_request_id')->count(),
        ]);
    }

    public function update(Request $request, BudgetRequest $budget, LiquidationService $service)
    {
        $data = $request->validate([
            'additional_releasing' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['DRAFT', 'FOR REVIEW', 'LIQUIDATED', 'CLOSED'])],
            'notes' => ['nullable', 'string'],
        ]);

        if ((float) ($data['additional_releasing'] ?? 0) > 0 && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages([
                'notes' => 'Notes are required when additional releasing is recorded.',
            ]);
        }

        $service->recalculate($budget, $data);

        return back()->with('success', 'Liquidation reconciliation updated.');
    }

    public function settle(BudgetRequest $budget, string $type, LiquidationService $service)
    {
        $service->settle($budget, $type);

        return back()->with('success', 'Liquidation settlement recorded.');
    }
}
