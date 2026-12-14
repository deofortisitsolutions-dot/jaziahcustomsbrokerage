<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomsEntryRequest;
use App\Models\ActivityLog;
use App\Models\Billing;
use App\Models\Container;
use App\Models\CustomsEntry;
use App\Models\CustomsPersonnel;
use App\Models\Port;
use App\Models\Shipment;
use App\Models\TruckingProvider;
use App\Models\User;
use App\Services\CustomsWorkflowService;
use App\Services\OperationalOptionService;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomsEntryController extends Controller
{
    public function __construct(private OperationalOptionService $options) {}

    public function index(Request $request)
    {
        $query = CustomsEntry::with(['shipment.consignee', 'shipment.shippingLine', 'port', 'containers', 'examiner', 'appraiser']);
        if ($search = $request->q) {
            $query->where(fn ($q) => $q->where('entry_no', 'like', "%$search%")
                ->orWhereHas('shipment', fn ($shipment) => $shipment->where('bl_no', 'like', "%$search%")));
        }
        foreach (['status', 'selectivity', 'current_stage'] as $field) {
            if ($request->$field) {
                $query->where($field, $request->$field);
            }
        }
        if ($request->port_id === 'unassigned') {
            $query->whereNull('port_id');
        } elseif ($request->port_id) {
            $query->where('port_id', $request->port_id);
        }

        return view('customs_entries.index', [
            'entries' => $query->latest('date_filed')->paginate(30)->withQueryString(),
            'ports' => Port::orderBy('code')->get(),
            'entryStatuses' => $this->options->statuses('CUSTOMS ENTRY'),
            'selectivities' => $this->options->selectivities(),
        ]);
    }

    public function create(Request $request)
    {
        $entry = new CustomsEntry([
            'shipment_id' => $request->shipment_id,
            'status' => 'ON PROCESS',
            'current_stage' => 'FILED',
        ]);

        return view('customs_entries.form', $this->lookups() + compact('entry'));
    }

    public function store(StoreCustomsEntryRequest $request)
    {
        $entry = DB::transaction(function () use ($request) {
            $data = $request->validated();
            app(ClosedJobGuard::class)->assertShipmentOpen(Shipment::findOrFail($data['shipment_id']));
            $containerIds = array_values(array_unique($data['container_ids'] ?? []));
            unset($data['container_ids']);
            $data['status'] = 'ON PROCESS';
            $data['current_stage'] = 'FILED';
            $entry = CustomsEntry::create($data);
            $entry->containers()->sync($containerIds);
            ActivityLog::record($entry, 'containers_synced', [], $containerIds);

            return $entry;
        });

        return redirect()->route('customs-entries.show', $entry)->with('success', 'Customs entry created.');
    }

    public function show(CustomsEntry $customs_entry, CustomsWorkflowService $workflow)
    {
        $relations = [
            'shipment.consignee', 'shipment.consignor', 'shipment.shippingLine', 'port', 'containers.entries',
            'examiner', 'appraiser',
            'alerts', 'documents', 'requirementsChecklist.assignee', 'requirementsChecklist.completedBy',
            'requirementsChecklist.document',
        ];
        if (auth()->user()->canPermission('budgets.view')) {
            $relations[] = 'budgets.lines.chargeType';
        }
        if (auth()->user()->canPermission('expenses.view')) {
            $relations[] = 'expenses.chargeType';
        }
        $customs_entry->load($relations);

        return view('customs_entries.show', [
            'entry' => $customs_entry,
            'allowedNextStages' => $workflow->allowedNextStages($customs_entry),
            'requirementUsers' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function edit(CustomsEntry $customs_entry)
    {
        return view('customs_entries.form', $this->lookups() + ['entry' => $customs_entry]);
    }

    public function update(StoreCustomsEntryRequest $request, CustomsEntry $customs_entry)
    {
        DB::transaction(function () use ($request, $customs_entry) {
            $data = $request->validated();
            $guard = app(ClosedJobGuard::class);
            $guard->assertEntryOpen($customs_entry);
            $guard->assertShipmentOpen(Shipment::findOrFail($data['shipment_id']));
            $containerIds = array_values(array_unique($data['container_ids'] ?? []));
            unset($data['container_ids']);
            $oldIds = $customs_entry->containers()->pluck('containers.id')->sort()->values()->all();
            $newIds = collect($containerIds)->sort()->values()->all();
            $customs_entry->update($data);
            $customs_entry->containers()->sync($containerIds);
            if ($oldIds !== $newIds) {
                ActivityLog::record($customs_entry, 'containers_synced', $oldIds, $newIds);
            }
        });

        return redirect()->route('customs-entries.show', $customs_entry)->with('success', 'Entry updated.');
    }

    public function destroy(CustomsEntry $customs_entry)
    {
        $hasDependencies = $customs_entry->budgets()->exists()
            || $customs_entry->expenses()->exists()
            || $customs_entry->deposits()->exists()
            || $customs_entry->documents()->exists()
            || $customs_entry->alerts()->exists()
            || Billing::where('customs_entry_id', $customs_entry->id)->exists();
        abort_if($hasDependencies, 422, 'Entry has financial, document, or alert records and cannot be deleted.');
        $customs_entry->delete();

        return redirect()->route('customs-entries.index')->with('success', 'Entry deleted.');
    }

    public function advanceStage(Request $request, CustomsEntry $customs_entry, CustomsWorkflowService $workflow)
    {
        $request->validate(['stage' => ['required', 'string', 'max:50']]);
        $workflow->advance($customs_entry, $request->stage);

        return back()->with('success', 'Workflow advanced to '.$request->stage.'.');
    }

    private function lookups(): array
    {
        return [
            'shipments' => Shipment::with('consignee')->latest()->limit(500)->get(),
            'ports' => Port::orderBy('code')->get(),
            'containers' => Container::orderBy('container_no')->get(),
            'truckers' => TruckingProvider::orderBy('name')->get(),
            'examiners' => CustomsPersonnel::where('personnel_type', 'EXAMINER')->orderBy('name')->get(),
            'appraisers' => CustomsPersonnel::where('personnel_type', 'APPRAISER')->orderBy('name')->get(),
            'selectivities' => $this->options->selectivities(),
        ];
    }
}
