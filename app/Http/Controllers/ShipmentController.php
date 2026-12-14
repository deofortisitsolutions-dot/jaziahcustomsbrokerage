<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Models\Consignee;
use App\Models\Consignor;
use App\Models\Port;
use App\Models\Shipment;
use App\Models\ShippingLine;
use App\Services\OperationalOptionService;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    public function __construct(private OperationalOptionService $options) {}

    public function index(Request $request)
    {
        $query = Shipment::with(['consignee', 'consignor', 'shippingLine', 'entries.containers']);
        if ($search = $request->q) {
            $query->where(fn ($q) => $q->where('bl_no', 'like', "%$search%")
                ->orWhere('commodity', 'like', "%$search%")
                ->orWhereHas('entries', fn ($entry) => $entry->where('entry_no', 'like', "%$search%"))
                ->orWhereHas('consignee', fn ($consignee) => $consignee->where('name', 'like', "%$search%")));
        }
        if ($request->status) {
            $query->where('shipment_status', $request->status);
        }

        return view('shipments.index', [
            'shipments' => $query->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('shipments.form', $this->lookups() + ['shipment' => new Shipment]);
    }

    public function store(StoreShipmentRequest $request)
    {
        $data = $request->validated();
        $data['shipment_ref'] = (string) Str::uuid();
        $data['created_by'] = $request->user()->id;
        $shipment = Shipment::create($data);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment created.');
    }

    public function show(Shipment $shipment)
    {
        $relations = [
            'consignee', 'consignor', 'shippingLine', 'destinationPort', 'entries.containers',
            'entries.port', 'documents',
        ];
        if (auth()->user()->canPermission('billings.view')) {
            $relations[] = 'billings';
        }
        $shipment->load($relations);

        return view('shipments.show', compact('shipment'));
    }

    public function edit(Shipment $shipment)
    {
        $shipment->load('entries');

        return view('shipments.form', $this->lookups() + compact('shipment'));
    }

    public function update(StoreShipmentRequest $request, Shipment $shipment)
    {
        DB::transaction(function () use ($request, $shipment) {
            app(ClosedJobGuard::class)->assertShipmentOpen($shipment);
            $data = $request->validated();
            $entrySelectivities = $data['entry_selectivity'] ?? [];
            unset($data['entry_selectivity']);
            $entries = $shipment->entries()->lockForUpdate()->get();
            $this->ensureStatusMatchesWorkflow($entries, $data['shipment_status']);
            if ($data['shipment_status'] === 'CLOSED' && $shipment->billings()->whereNotIn('status', ['PAID', 'CANCELLED'])->exists()) {
                throw ValidationException::withMessages(['shipment_status' => 'All shipment billings must be paid or cancelled before closing the shipment.']);
            }
            $shipment->update($data);

            $entries
                ->where('status', '!=', $data['shipment_status'])
                ->each(fn ($entry) => $entry->update(['status' => $data['shipment_status']]));

            $entries
                ->whereIn('id', array_map('intval', array_keys($entrySelectivities)))
                ->each(function ($entry) use ($entrySelectivities) {
                    $selectivity = $entrySelectivities[$entry->id] ?? null;
                    if ($entry->selectivity !== $selectivity) {
                        $entry->update(['selectivity' => $selectivity]);
                    }
                });
        });

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Shipment and linked customs entries updated.');
    }

    public function destroy(Shipment $shipment)
    {
        abort_if(
            $shipment->entries()->exists() || $shipment->billings()->exists() || $shipment->documents()->exists(),
            422,
            'Shipment has customs, billing, or document records and cannot be deleted.'
        );
        $shipment->delete();

        return redirect()->route('shipments.index')->with('success', 'Shipment deleted.');
    }

    private function lookups(): array
    {
        return [
            'consignees' => Consignee::where('is_active', true)->orderBy('name')->get(),
            'consignors' => Consignor::where('is_active', true)->orderBy('name')->get(),
            'lines' => ShippingLine::where('is_active', true)->orderBy('name')->get(),
            'ports' => Port::where('is_active', true)->orderBy('code')->get(),
            'selectivities' => $this->options->selectivities(),
            'shipmentStatuses' => $this->options->statuses('SHIPMENT'),
        ];
    }

    private function ensureStatusMatchesWorkflow($entries, string $shipmentStatus): void
    {
        $releasedStages = ['RELEASED', 'PULLED OUT', 'DELIVERED'];

        foreach ($entries as $entry) {
            $valid = match ($shipmentStatus) {
                'CLOSED' => $entry->current_stage === 'CLOSED',
                'RELEASED' => in_array($entry->current_stage, $releasedStages, true),
                'ON PROCESS', 'PENDING' => ! in_array($entry->current_stage, [...$releasedStages, 'CLOSED'], true),
                default => ! in_array($entry->current_stage, [...$releasedStages, 'CLOSED'], true),
            };

            if (! $valid) {
                throw ValidationException::withMessages([
                    'shipment_status' => "Shipment status {$shipmentStatus} conflicts with entry {$entry->display_entry} at stage {$entry->current_stage}.",
                ]);
            }
        }
    }
}
