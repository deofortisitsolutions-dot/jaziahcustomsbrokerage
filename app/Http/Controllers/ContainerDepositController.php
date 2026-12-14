<?php

namespace App\Http\Controllers;

use App\Models\Container;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\ShippingLine;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContainerDepositController extends Controller
{
    private const STATUSES = ['NOT REQUIRED', 'REQUIRED', 'PAID', 'FOR REFUND', 'FOLLOW-UP', 'REFUNDED'];

    public function index(Request $request)
    {
        $query = ContainerDeposit::with(['entry.shipment.consignee', 'container', 'shippingLine']);
        if ($entryNo = trim((string) $request->entry_no)) {
            $query->whereHas('entry', fn ($entry) => $entry->where('entry_no', 'like', "%{$entryNo}%"));
        }
        if ($containerNo = trim((string) $request->container_no)) {
            $query->whereHas('container', fn ($container) => $container->where('container_no', 'like', "%{$containerNo}%"));
        }
        if ($request->shipping_line_id) {
            $query->where('shipping_line_id', $request->shipping_line_id);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        return view('deposits.index', [
            'deposits' => $query->latest()->paginate(30)->withQueryString(),
            'lines' => ShippingLine::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('deposits.form', ['deposit' => new ContainerDeposit(['status' => 'REQUIRED'])] + $this->lookups());
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $this->ensureDepositJobOpen($data);
        $data['status'] = in_array($data['status'], ['NOT REQUIRED', 'REQUIRED'], true) ? $data['status'] : 'REQUIRED';
        ContainerDeposit::create($data);

        return redirect()->route('container-deposits.index')->with('success', 'Container deposit created.');
    }

    public function edit(ContainerDeposit $deposit)
    {
        $this->ensureExistingDepositJobOpen($deposit);
        return view('deposits.form', compact('deposit') + $this->lookups($deposit));
    }

    public function update(Request $request, ContainerDeposit $deposit)
    {
        $this->ensureExistingDepositJobOpen($deposit);
        $data = $this->data($request);
        $this->ensureDepositJobOpen($data);
        $data['status'] = $deposit->status;
        $deposit->update($data);

        return redirect()->route('container-deposits.index')->with('success', 'Deposit updated.');
    }

    public function destroy(ContainerDeposit $deposit)
    {
        $this->ensureExistingDepositJobOpen($deposit);
        abort_unless(
            in_array($deposit->status, ['NOT REQUIRED', 'REQUIRED'], true)
                && ! $deposit->paid_at && ! $deposit->refunded_at,
            422,
            'Paid or refund-tracked deposits cannot be deleted.'
        );
        $deposit->delete();

        return back()->with('success', 'Deposit deleted.');
    }

    public function status(Request $request, ContainerDeposit $deposit)
    {
        $this->ensureExistingDepositJobOpen($deposit);
        $data = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);
        $allowed = [
            'NOT REQUIRED' => ['REQUIRED'],
            'REQUIRED' => ['PAID'],
            'PAID' => ['FOR REFUND'],
            'FOR REFUND' => ['FOLLOW-UP', 'REFUNDED'],
            'FOLLOW-UP' => ['REFUNDED'],
            'REFUNDED' => [],
        ];

        if (! in_array($data['status'], $allowed[$deposit->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid container-deposit status transition.']);
        }

        if ($data['status'] === 'PAID') {
            $data['paid_at'] = $deposit->paid_at ?? today();
        }
        if ($data['status'] === 'FOR REFUND') {
            $data['for_refund_at'] = $deposit->for_refund_at ?? today();
        }
        if ($data['status'] === 'REFUNDED') {
            $data['refunded_at'] = today();
            $data['refund_amount'] = $deposit->refund_amount ?? $deposit->amount;
        }

        $deposit->update($data);

        return back()->with('success', 'Deposit status updated.');
    }

    private function data(Request $request): array
    {
        $entryId = $request->input('customs_entry_id');

        return $request->validate([
            'customs_entry_id' => ['nullable', 'required_without:container_id', 'exists:customs_entries,id'],
            'container_id' => [
                'nullable',
                'required_without:customs_entry_id',
                $entryId
                    ? Rule::exists('customs_entry_container', 'container_id')->where(fn ($query) => $query->where('customs_entry_id', $entryId))
                    : 'exists:containers,id',
            ],
            'shipping_line_id' => ['nullable', 'exists:shipping_lines,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'paid_at' => ['nullable', 'date'],
            'for_refund_at' => ['nullable', 'date', 'after_or_equal:paid_at'],
            'refunded_at' => ['nullable', 'date', 'after_or_equal:for_refund_at'],
            'refund_amount' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function lookups(?ContainerDeposit $deposit = null): array
    {
        $entries = CustomsEntry::with('shipment.consignee')->latest()->limit(500)->get();
        if ($deposit?->customs_entry_id && ! $entries->contains('id', $deposit->customs_entry_id)) {
            $currentEntry = CustomsEntry::with('shipment.consignee')->find($deposit->customs_entry_id);
            if ($currentEntry) {
                $entries->prepend($currentEntry);
            }
        }

        return [
            'entries' => $entries,
            'containers' => Container::orderBy('container_no')->get(),
            'lines' => ShippingLine::orderBy('name')->get(),
        ];
    }

    private function ensureExistingDepositJobOpen(ContainerDeposit $deposit): void
    {
        $data = array_filter([
            'customs_entry_id' => $deposit->customs_entry_id,
            'container_id' => $deposit->container_id,
        ]);
        $this->ensureDepositJobOpen($data);
    }

    private function ensureDepositJobOpen(array $data): void
    {
        $guard = app(ClosedJobGuard::class);
        if (! empty($data['customs_entry_id'])) {
            $guard->assertEntryOpen(CustomsEntry::findOrFail($data['customs_entry_id']));
        } elseif (! empty($data['container_id'])) {
            $guard->assertContainerOpen((int) $data['container_id']);
        }
    }
}
