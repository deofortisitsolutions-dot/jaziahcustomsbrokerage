<?php

namespace App\Http\Controllers;

use App\Models\CustomsEntry;
use App\Models\ReleasingBatch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReleasingBatchController extends Controller
{
    public function index()
    {
        return view('batches.index', [
            'batches' => ReleasingBatch::withCount('entries')->latest('date_from')->paginate(25),
        ]);
    }

    public function create()
    {
        return view('batches.form', ['batch' => new ReleasingBatch(['status' => 'OPEN'])]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $data['created_by'] = auth()->id();
        $batch = ReleasingBatch::create($data);

        return redirect()->route('releasing-batches.show', $batch)->with('success', 'Batch created.');
    }

    public function show(ReleasingBatch $batch)
    {
        $batch->load(['entries.shipment.consignee', 'budgets', 'creator', 'approver']);
        $selectedEntryIds = $batch->entries->pluck('id')->all();
        $unassigned = CustomsEntry::with('shipment.consignee')
            ->whereNotIn('id', $selectedEntryIds)
            ->whereNotIn('status', ['CLOSED'])
            ->latest()
            ->limit(500)
            ->get();
        $available = $batch->entries->concat($unassigned);

        return view('batches.show', compact('batch', 'available', 'selectedEntryIds'));
    }

    public function edit(ReleasingBatch $batch)
    {
        return view('batches.form', compact('batch'));
    }

    public function update(Request $request, ReleasingBatch $batch)
    {
        $batch->update($this->data($request, $batch));

        return redirect()->route('releasing-batches.show', $batch)->with('success', 'Batch updated.');
    }

    public function destroy(ReleasingBatch $batch)
    {
        abort_if($batch->budgets()->exists(), 422, 'Batch has budgets and cannot be deleted.');
        $batch->delete();

        return redirect()->route('releasing-batches.index')->with('success', 'Batch deleted.');
    }

    public function syncEntries(Request $request, ReleasingBatch $batch)
    {
        $data = $request->validate([
            'entry_ids' => 'nullable|array',
            'entry_ids.*' => 'exists:customs_entries,id',
        ]);
        $batch->entries()->sync($data['entry_ids'] ?? []);

        return back()->with('success', 'Batch entries updated.');
    }

    private function data(Request $request, ?ReleasingBatch $batch = null)
    {
        return $request->validate([
            'batch_code' => ['required', 'string', 'max:50', Rule::unique('releasing_batches')->ignore($batch?->id)],
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'status' => ['required', Rule::in(ReleasingBatch::STATUSES)],
            'notes' => 'nullable|string',
        ]);
    }
}
