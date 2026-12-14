<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBillingRequest;
use App\Models\Bank;
use App\Models\Billing;
use App\Models\CustomsEntry;
use App\Models\PaymentMethod;
use App\Models\Shipment;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $query = Billing::with(['shipment.consignee', 'entry', 'payments']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $billings = $query->latest('billing_date')->paginate(25)->withQueryString();

        return view('billings.index', compact('billings'));
    }

    public function create()
    {
        return view('billings.form', ['billing' => new Billing(['status' => 'PENDING'])] + $this->lookups());
    }

    public function store(StoreBillingRequest $request)
    {
        $data = $request->validated();
        $this->ensureOpenTargets($data);
        $data['status'] = 'PENDING';
        $billing = Billing::create($data);

        return redirect()->route('billings.show', $billing)->with('success', 'Billing created.');
    }

    public function edit(Billing $billing)
    {
        return view('billings.form', compact('billing') + $this->lookups());
    }

    public function update(StoreBillingRequest $request, Billing $billing)
    {
        $data = $request->validated();
        DB::transaction(function () use ($billing, $data) {
            $lockedBilling = Billing::query()->lockForUpdate()->findOrFail($billing->id);
            $this->ensureBillingOpen($lockedBilling);
            $this->ensureOpenTargets($data);
            $paid = (float) $lockedBilling->payments()->sum('amount');
            if ($paid > (float) $data['amount'] + 0.005) {
                throw ValidationException::withMessages(['amount' => 'Billing amount cannot be reduced below payments already received.']);
            }
            $data['status'] = $paid > 0
                ? ($paid + 0.005 >= (float) $data['amount'] ? 'PAID' : 'PARTIAL')
                : (($data['status'] ?? null) === 'CANCELLED' ? 'CANCELLED' : 'PENDING');
            $lockedBilling->update($data);
        });
        $billing->refresh();

        return redirect()->route('billings.show', $billing)->with('success', 'Billing updated.');
    }

    public function show(Billing $billing)
    {
        $billing->load(['shipment.consignee', 'entry', 'lines.chargeType', 'payments.paymentMethod', 'payments.bank']);

        return view('billings.show', compact('billing') + [
            'methods' => PaymentMethod::orderBy('name')->get(),
            'banks' => Bank::orderBy('name')->get(),
        ]);
    }

    public function destroy(Billing $billing)
    {
        $this->ensureBillingOpen($billing);
        abort_if($billing->payments()->exists(), 422, 'Paid billings cannot be deleted.');
        abort_if($billing->lines()->exists(), 422, 'Billings with line items cannot be deleted. Cancel the billing instead.');
        $billing->delete();

        return back()->with('success', 'Billing deleted.');
    }

    public function payment(Request $request, Billing $billing)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($billing, $data) {
            $lockedBilling = Billing::query()->lockForUpdate()->findOrFail($billing->id);
            $this->ensureBillingOpen($lockedBilling);
            abort_if($lockedBilling->status === 'CANCELLED', 422, 'Cancelled billings cannot receive payments.');

            $paid = (float) $lockedBilling->payments()->sum('amount');
            $balance = max(0, (float) $lockedBilling->amount - $paid);

            if ($balance <= 0) {
                throw ValidationException::withMessages(['amount' => 'This billing is already fully paid.']);
            }

            if ((float) $data['amount'] > $balance + 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot exceed the remaining billing balance of PHP '.number_format($balance, 2).'.',
                ]);
            }

            $lockedBilling->payments()->create($data);
            $newPaid = $paid + (float) $data['amount'];
            $lockedBilling->update([
                'status' => $newPaid + 0.005 >= (float) $lockedBilling->amount ? 'PAID' : 'PARTIAL',
            ]);
        });

        return back()->with('success', 'Payment recorded.');
    }

    private function lookups(): array
    {
        return [
            'shipments' => Shipment::with('consignee')->latest()->limit(500)->get(),
            'entries' => CustomsEntry::orderByDesc('date_filed')->limit(500)->get(),
        ];
    }

    private function ensureBillingOpen(Billing $billing): void
    {
        $guard = app(ClosedJobGuard::class);
        if ($billing->entry) {
            $guard->assertEntryOpen($billing->entry);
        }
        if ($billing->shipment) {
            $guard->assertShipmentOpen($billing->shipment);
        }
    }

    private function ensureOpenTargets(array $data): void
    {
        $guard = app(ClosedJobGuard::class);
        if (! empty($data['customs_entry_id'])) {
            $guard->assertEntryOpen(CustomsEntry::findOrFail($data['customs_entry_id']));
        }
        if (! empty($data['shipment_id'])) {
            $guard->assertShipmentOpen(Shipment::findOrFail($data['shipment_id']));
        }
    }
}
