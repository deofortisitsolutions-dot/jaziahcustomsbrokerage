<?php

namespace App\Http\Controllers;

use App\Models\CustomsEntry;
use App\Models\Shipment;
use App\Models\ShipmentDocument;
use App\Models\CustomsEntryRequirement;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentController extends Controller
{
    public function index()
    {
        return view('documents.index', [
            'documents' => ShipmentDocument::with(['shipment', 'customsEntry', 'uploader'])->latest()->paginate(30),
            'shipments' => Shipment::latest()->limit(300)->get(),
            'entries' => CustomsEntry::latest()->limit(300)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $shipmentId = $request->input('shipment_id');

        $data = $request->validate([
            'shipment_id' => ['nullable', 'exists:shipments,id'],
            'customs_entry_id' => [
                'nullable',
                $shipmentId
                    ? Rule::exists('customs_entries', 'id')->where(fn ($query) => $query->where('shipment_id', $shipmentId))
                    : 'exists:customs_entries,id',
            ],
            'document_type' => ['required', 'string', 'max:50'],
            'file' => ['required', 'file', 'max:15360', 'mimes:pdf,xlsx,xls,csv,doc,docx,jpg,jpeg,png'],
            'expires_at' => ['nullable', 'date'],
        ]);

        if (empty($data['shipment_id']) && empty($data['customs_entry_id'])) {
            throw ValidationException::withMessages([
                'shipment_id' => 'Choose a shipment or customs entry.',
            ]);
        }

        // If the user selected only an entry, retain its shipment as the parent record
        // so document retrieval remains consistent at both shipment and entry levels.
        if (empty($data['shipment_id']) && ! empty($data['customs_entry_id'])) {
            $data['shipment_id'] = CustomsEntry::findOrFail($data['customs_entry_id'])->shipment_id;
        }

        $guard = app(ClosedJobGuard::class);
        if (! empty($data['customs_entry_id'])) {
            $guard->assertEntryOpen(CustomsEntry::findOrFail($data['customs_entry_id']));
        }
        if (! empty($data['shipment_id'])) {
            $guard->assertShipmentOpen(Shipment::findOrFail($data['shipment_id']));
        }

        $path = $request->file('file')->store('documents', 'local');

        ShipmentDocument::create([
            'shipment_id' => $data['shipment_id'] ?? null,
            'customs_entry_id' => $data['customs_entry_id'] ?? null,
            'document_type' => $data['document_type'],
            'original_name' => $request->file('file')->getClientOriginalName(),
            'file_path' => $path,
            'expires_at' => $data['expires_at'] ?? null,
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('success', 'Document uploaded.');
    }

    public function download(ShipmentDocument $document)
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404, 'Stored document file not found.');

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(ShipmentDocument $document)
    {
        $referencedByCompletedRequirement = CustomsEntryRequirement::where('shipment_document_id', $document->id)
            ->whereIn('status', ['COMPLETED', 'WAIVED'])
            ->exists();
        if ($referencedByCompletedRequirement) {
            throw ValidationException::withMessages([
                'document' => 'Documents supporting completed or waived requirements cannot be deleted.',
            ]);
        }

        $guard = app(ClosedJobGuard::class);
        if ($document->customsEntry) {
            $guard->assertEntryOpen($document->customsEntry, 'document');
        }
        if ($document->shipment) {
            $guard->assertShipmentOpen($document->shipment, 'document');
        }

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document deleted.');
    }
}
