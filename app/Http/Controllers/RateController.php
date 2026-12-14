<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRateRequest;
use App\Models\ChargeType;
use App\Models\Port;
use App\Models\Rate;
use App\Services\OperationalOptionService;
use Illuminate\Http\Request;

class RateController extends Controller
{
    public function index(Request $r)
    {
        $q = Rate::with(['port', 'chargeType']);
        if ($r->charge_type_id) {
            $q->where('charge_type_id', $r->charge_type_id);
        }if ($r->port_id) {
            $q->where('port_id', $r->port_id);
        }$rates = $q->orderByDesc('effective_from')->paginate(30)->withQueryString();

        return view('rates.index', compact('rates') + ['charges' => ChargeType::orderBy('name')->get(), 'ports' => Port::orderBy('code')->get()]);
    }

    public function create()
    {
        return view('rates.form', $this->lookups() + ['rate' => new Rate(['unit' => 'FIXED', 'vat_inclusive' => true, 'is_active' => true])]);
    }

    public function store(StoreRateRequest $r)
    {
        Rate::create($this->clean($r));

        return redirect()->route('rates.index')->with('success', 'Rate created.');
    }

    public function edit(Rate $rate)
    {
        return view('rates.form', $this->lookups() + compact('rate'));
    }

    public function update(StoreRateRequest $r, Rate $rate)
    {
        $rate->update($this->clean($r));

        return redirect()->route('rates.index')->with('success', 'Rate updated.');
    }

    public function destroy(Rate $rate)
    {
        $rate->update(['is_active' => false]);

        return back()->with('success', 'Rate deactivated to preserve history.');
    }

    private function clean(StoreRateRequest $r)
    {
        $d = $r->validated();
        $d['vat_inclusive'] = $r->boolean('vat_inclusive');
        $d['is_active'] = $r->boolean('is_active');

        return $d;
    }

    private function lookups()
    {
        return ['charges' => ChargeType::where('is_active', true)->orderBy('name')->get(), 'ports' => Port::orderBy('code')->get(), 'selectivities' => app(OperationalOptionService::class)->selectivities()];
    }
}
