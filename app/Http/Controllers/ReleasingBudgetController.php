<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BudgetLine;
use App\Models\BudgetRequest;
use App\Models\ChargeType;
use App\Models\CustomsEntry;
use App\Models\PaymentMethod;
use App\Models\ReleasingBatch;
use App\Services\RateCalculatorService;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReleasingBudgetController extends Controller
{
    public function index(Request $request)
    {
        $query = BudgetRequest::with(['entry.shipment.consignee', 'batch']);

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->q) {
            $query->where(fn ($q) => $q->where('budget_no', 'like', '%'.$request->q.'%')
                ->orWhereHas('entry', fn ($entry) => $entry->where('entry_no', 'like', '%'.$request->q.'%')));
        }

        $budgets = $query->latest()->paginate(25)->withQueryString();

        return view('budgets.index', compact('budgets'));
    }

    public function create(Request $request)
    {
        return view('budgets.create', [
            'entries' => CustomsEntry::with('shipment.consignee')
                ->whereNotIn('status', ['CLOSED'])
                ->where('current_stage', '!=', 'CLOSED')
                ->whereHas('shipment', fn ($query) => $query->where('shipment_status', '!=', 'CLOSED'))
                ->latest()->limit(500)->get(),
            'charges' => ChargeType::where('is_active', true)->whereIn('category', ['RELEASING', 'OPERATIONS'])->orderBy('name')->get(),
            'batches' => ReleasingBatch::where('status', 'OPEN')->latest()->get(),
        ]);
    }

    public function store(Request $request, RateCalculatorService $calculator)
    {
        $data = $request->validate([
            'customs_entry_id' => ['required', 'exists:customs_entries,id'],
            'charge_type_ids' => ['required', 'array', 'min:1'],
            'charge_type_ids.*' => ['exists:charge_types,id'],
            'releasing_batch_id' => ['nullable', 'exists:releasing_batches,id'],
            'cash_on_hand' => ['nullable', 'numeric', 'min:0'],
            'already_paid' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $entry = CustomsEntry::findOrFail($data['customs_entry_id']);
        $budget = $calculator->generate($entry, $data['charge_type_ids']);
        $budget->update([
            'releasing_batch_id' => $data['releasing_batch_id'] ?? null,
            'cash_on_hand' => $data['cash_on_hand'] ?? 0,
            'already_paid' => $data['already_paid'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);
        $calculator->recalculate($budget);

        return redirect()->route('budgets.show', $budget)->with('success', 'Releasing budget generated from effective rates.');
    }

    public function show(BudgetRequest $budget)
    {
        $budget->load([
            'entry.shipment.consignee', 'entry.containers', 'batch', 'lines.chargeType', 'lines.rate',
            'disbursements.paymentMethod', 'expenses.chargeType', 'liquidation',
        ]);

        return view('budgets.show', compact('budget') + [
            'methods' => PaymentMethod::orderBy('name')->get(),
            'banks' => Bank::orderBy('name')->get(),
            'charges' => ChargeType::where('is_active', true)->whereIn('category', ['RELEASING', 'OPERATIONS'])->orderBy('name')->get(),
        ]);
    }

    public function addLine(Request $request, BudgetRequest $budget, RateCalculatorService $calculator)
    {
        $this->ensureDraft($budget);

        $data = $request->validate([
            'charge_type_id' => ['required', 'exists:charge_types,id'],
            'description' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'unit_rate' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $charge = ChargeType::findOrFail($data['charge_type_id']);
        $amount = round((float) $data['quantity'] * (float) $data['unit_rate'], 2);

        $budget->lines()->create([
            'charge_type_id' => $charge->id,
            'rate_id' => null,
            'description' => ($data['description'] ?? '') ?: $charge->name,
            'unit' => strtoupper($data['unit']),
            'quantity' => $data['quantity'],
            'unit_rate' => $data['unit_rate'],
            'vat_rate' => 0,
            'amount' => $amount,
            'notes' => trim('Manual budget line. '.($data['notes'] ?? '')),
        ]);

        $calculator->recalculate($budget);

        return back()->with('success', 'Manual budget line added.');
    }

    public function deleteLine(BudgetRequest $budget, BudgetLine $line, RateCalculatorService $calculator)
    {
        $this->ensureDraft($budget);
        abort_unless($line->budget_request_id === $budget->id, 404);
        $line->delete();
        $calculator->recalculate($budget);

        return back()->with('success', 'Budget line removed.');
    }

    public function approve(BudgetRequest $budget)
    {
        $this->ensureJobOpen($budget);
        abort_unless($budget->status === 'FOR APPROVAL', 422, 'Submit the budget for approval first.');
        abort_if($budget->lines()->count() === 0, 422, 'Budget must contain at least one line.');
        abort_if(
            $budget->requested_by === auth()->id() && auth()->user()->role !== 'admin',
            422,
            'The budget requester cannot approve the same budget.'
        );

        $budget->update([
            'status' => 'APPROVED',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Budget approved.');
    }

    public function submit(BudgetRequest $budget)
    {
        $this->ensureJobOpen($budget);
        abort_unless(in_array($budget->status, ['DRAFT', 'RETURNED'], true), 422, 'Only draft or returned budgets can be submitted.');
        abort_if($budget->lines()->count() === 0, 422, 'Budget must contain at least one line.');

        $budget->update(['status' => 'FOR APPROVAL']);

        return back()->with('success', 'Budget submitted for approval.');
    }

    public function returnForCorrection(Request $request, BudgetRequest $budget)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        return $this->reviewDecision($budget, 'RETURNED', 'Returned for correction', $data['reason']);
    }

    public function reject(Request $request, BudgetRequest $budget)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        return $this->reviewDecision($budget, 'REJECTED', 'Rejected', $data['reason']);
    }

    public function disburse(Request $request, BudgetRequest $budget)
    {
        $this->ensureJobOpen($budget);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'disbursement_date' => ['required', 'date'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($budget, $data) {
            $lockedBudget = BudgetRequest::query()->lockForUpdate()->findOrFail($budget->id);

            if (! in_array($lockedBudget->status, ['APPROVED', 'FUNDS RELEASED'], true)) {
                throw ValidationException::withMessages(['amount' => 'Approve the budget before releasing funds.']);
            }

            $released = (float) $lockedBudget->disbursements()->where('status', 'RELEASED')->sum('amount');
            $remaining = max(0, (float) $lockedBudget->lacking_amount - $released);

            if ((float) $data['amount'] > $remaining + 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'Disbursement cannot exceed the remaining approved amount of PHP '.number_format($remaining, 2).'.',
                ]);
            }

            $lockedBudget->disbursements()->create($data + [
                'released_by' => auth()->id(),
                'status' => 'RELEASED',
            ]);
            $lockedBudget->update(['status' => 'FUNDS RELEASED']);
        });

        return back()->with('success', 'Fund disbursement recorded.');
    }

    private function ensureDraft(BudgetRequest $budget): void
    {
        $this->ensureJobOpen($budget);
        abort_unless(in_array($budget->status, ['DRAFT', 'RETURNED'], true), 422, 'Budget lines are locked after submission.');
    }

    private function ensureJobOpen(BudgetRequest $budget): void
    {
        if ($entry = $budget->entry) {
            app(ClosedJobGuard::class)->assertEntryOpen($entry);
        }
    }

    private function reviewDecision(BudgetRequest $budget, string $status, string $action, string $reason)
    {
        DB::transaction(function () use ($budget, $status, $action, $reason) {
            $lockedBudget = BudgetRequest::query()->lockForUpdate()->findOrFail($budget->id);
            $this->ensureJobOpen($lockedBudget);
            if ($lockedBudget->status !== 'FOR APPROVAL') {
                throw ValidationException::withMessages(['reason' => 'Only submitted budgets can be returned or rejected.']);
            }

            $timestamp = now()->format('Y-m-d H:i:s');
            $actor = auth()->user()->name;
            $note = "{$action} by {$actor} on {$timestamp}: {$reason}";
            $lockedBudget->update([
                'status' => $status,
                'notes' => trim(($lockedBudget->notes ? $lockedBudget->notes."\n" : '').$note),
            ]);
        });

        return back()->with('success', 'Budget '.strtolower($action).'.');
    }
}
