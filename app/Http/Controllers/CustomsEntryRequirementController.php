<?php

namespace App\Http\Controllers;

use App\Models\CustomsEntry;
use App\Models\CustomsEntryRequirement;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomsEntryRequirementController extends Controller
{
    public function store(Request $request, CustomsEntry $customs_entry)
    {
        app(ClosedJobGuard::class)->assertEntryOpen($customs_entry);

        $data = $request->validate([
            'requirement_type' => ['required', Rule::in(CustomsEntryRequirement::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'shipment_document_id' => ['nullable', 'exists:shipment_documents,id'],
        ]);

        $this->ensureDocumentBelongsToEntry($customs_entry, $data['shipment_document_id'] ?? null);
        $customs_entry->requirementsChecklist()->create($data + ['status' => 'PENDING']);

        return back()->with('success', 'Customs requirement added.');
    }

    public function update(Request $request, CustomsEntry $customs_entry, CustomsEntryRequirement $requirement)
    {
        abort_unless($requirement->customs_entry_id === $customs_entry->id, 404);
        app(ClosedJobGuard::class)->assertEntryOpen($customs_entry);

        $data = $request->validate([
            'status' => ['required', Rule::in(CustomsEntryRequirement::STATUSES)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'shipment_document_id' => ['nullable', 'exists:shipment_documents,id'],
            'notes' => ['nullable', 'string', 'required_if:status,WAIVED'],
        ]);

        $this->ensureDocumentBelongsToEntry($customs_entry, $data['shipment_document_id'] ?? null);
        if (in_array($data['status'], ['COMPLETED', 'WAIVED'], true)) {
            $data['completed_by'] = auth()->id();
            $data['completed_at'] = now();
        } else {
            $data['completed_by'] = null;
            $data['completed_at'] = null;
        }
        $requirement->update($data);

        return back()->with('success', 'Customs requirement updated.');
    }

    private function ensureDocumentBelongsToEntry(CustomsEntry $entry, mixed $documentId): void
    {
        if ($documentId && ! $entry->documents()->whereKey($documentId)->exists()) {
            throw ValidationException::withMessages([
                'shipment_document_id' => 'The linked document must belong to this customs entry.',
            ]);
        }
    }
}
