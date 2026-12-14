<?php

namespace App\Http\Controllers;

use App\Models\ActualExpense;
use App\Models\Billing;
use App\Models\BudgetRequest;
use App\Models\Consignee;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\Port;
use App\Models\ReleasingBatch;
use App\Models\ShippingLine;
use App\Services\OperationalOptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    private const TYPES = ['shipments', 'budgets', 'expenses', 'deposits', 'billings'];

    private const LABELS = ['shipments' => 'Shipment / Customs', 'budgets' => 'Releasing Budgets', 'expenses' => 'Actual Expenses', 'deposits' => 'Container Deposits', 'billings' => 'Billing / Payments'];

    public function index(Request $request)
    {
        $type = $this->type($request);
        $records = $this->query($type, $request)->paginate(50)->withQueryString();

        $reportTypes = array_filter(self::LABELS, fn ($key) => $request->user()->canPermission($key.'.view'), ARRAY_FILTER_USE_KEY);

        return view('reports.index', compact('type', 'records', 'reportTypes') + $this->lookups());
    }

    public function export(Request $request, string $format)
    {
        $type = $this->type($request);
        $records = $this->query($type, $request)->get();
        $headers = $this->headers($type);
        $filename = $type.'-report-'.date('Ymd-His');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($records, $headers, $type) {
                $stream = fopen('php://output', 'w');
                fputcsv($stream, $headers);
                foreach ($records as $record) {
                    fputcsv($stream, $this->safeRow($this->row($type, $record)));
                }
                fclose($stream);
            }, $filename.'.csv', ['Content-Type' => 'text/csv']);
        }

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(ucfirst($type));
        $sheet->fromArray($headers, null, 'A1');
        $row = 2;
        foreach ($records as $record) {
            $sheet->fromArray($this->safeRow($this->row($type, $record)), null, 'A'.$row++);
        }
        foreach (range('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFont()->setBold(true);

        $placeholder = tempnam(sys_get_temp_dir(), 'shipment-report-');
        $tmp = $placeholder.'.xlsx';
        @unlink($placeholder);
        (new Xlsx($book))->save($tmp);

        return response()->download($tmp, $filename.'.xlsx')->deleteFileAfterSend(true);
    }

    private function query(string $type, Request $request): Builder
    {
        return match ($type) {
            'budgets' => $this->budgetQuery($request),
            'expenses' => $this->expenseQuery($request),
            'deposits' => $this->depositQuery($request),
            'billings' => $this->billingQuery($request),
            default => $this->shipmentQuery($request),
        };
    }

    private function shipmentQuery(Request $request): Builder
    {
        $query = CustomsEntry::with(['shipment.consignee', 'shipment.consignor', 'shipment.shippingLine', 'port', 'containers']);
        $this->dateRange($query, $request, 'date_filed');
        $this->entryFilters($query, $request);
        $this->shipmentFiltersThroughEntry($query, $request);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        return $query->orderByDesc('date_filed');
    }

    private function budgetQuery(Request $request): Builder
    {
        $query = BudgetRequest::with(['entry.shipment.consignee', 'entry.shipment.shippingLine', 'entry.port', 'batch', 'disbursements', 'expenses']);
        $this->dateRange($query, $request, 'requested_at');
        $this->nestedEntryFilters($query, $request, 'entry');
        $this->shipmentFilters($query, $request, 'entry.shipment');

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->batch_id) {
            $query->where('releasing_batch_id', $request->batch_id);
        }

        return $query->latest('requested_at');
    }

    private function expenseQuery(Request $request): Builder
    {
        $query = ActualExpense::with(['entry.shipment.consignee', 'entry.shipment.shippingLine', 'entry.port', 'chargeType', 'budget.batch']);
        $this->dateRange($query, $request, 'expense_date');
        $this->nestedEntryFilters($query, $request, 'entry');
        $this->shipmentFilters($query, $request, 'entry.shipment');

        if ($request->batch_id) {
            $query->whereHas('budget', fn ($budget) => $budget->where('releasing_batch_id', $request->batch_id));
        }

        return $query->orderByDesc('expense_date');
    }

    private function depositQuery(Request $request): Builder
    {
        $query = ContainerDeposit::with(['entry.shipment.consignee', 'entry.shipment.shippingLine', 'entry.port', 'container', 'shippingLine']);
        $this->dateRange($query, $request, 'created_at');
        $this->nestedEntryFilters($query, $request, 'entry');

        if ($request->consignee_id) {
            $query->whereHas('entry.shipment', fn ($shipment) => $shipment->where('consignee_id', $request->consignee_id));
        }
        if ($request->shipping_line_id) {
            $query->where(fn ($q) => $q->where('shipping_line_id', $request->shipping_line_id)
                ->orWhereHas('entry.shipment', fn ($shipment) => $shipment->where('shipping_line_id', $request->shipping_line_id)));
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        return $query->latest();
    }

    private function billingQuery(Request $request): Builder
    {
        $query = Billing::with(['shipment.consignee', 'shipment.shippingLine', 'entry.port', 'payments']);
        $this->dateRange($query, $request, 'billing_date');
        $this->shipmentFilters($query, $request, 'shipment');

        if ($request->port_id) {
            $query->where(fn ($q) => $q->whereHas('entry', fn ($entry) => $entry->where('port_id', $request->port_id))
                ->orWhereHas('shipment', fn ($shipment) => $shipment->where('destination_port_id', $request->port_id)));
        }
        if ($request->selectivity) {
            $query->whereHas('entry', fn ($entry) => $entry->where('selectivity', $request->selectivity));
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        return $query->orderByDesc('billing_date');
    }

    private function entryFilters(Builder $query, Request $request): void
    {
        foreach (['port_id', 'selectivity'] as $field) {
            if ($request->$field) {
                $query->where($field, $request->$field);
            }
        }
    }

    private function nestedEntryFilters(Builder $query, Request $request, string $relation): void
    {
        if ($request->port_id || $request->selectivity) {
            $query->whereHas($relation, function ($entry) use ($request) {
                if ($request->port_id) {
                    $entry->where('port_id', $request->port_id);
                }
                if ($request->selectivity) {
                    $entry->where('selectivity', $request->selectivity);
                }
            });
        }
    }

    private function shipmentFiltersThroughEntry(Builder $query, Request $request): void
    {
        $this->shipmentFilters($query, $request, 'shipment');
    }

    private function shipmentFilters(Builder $query, Request $request, string $relation): void
    {
        if ($request->consignee_id || $request->shipping_line_id) {
            $query->whereHas($relation, function ($shipment) use ($request) {
                if ($request->consignee_id) {
                    $shipment->where('consignee_id', $request->consignee_id);
                }
                if ($request->shipping_line_id) {
                    $shipment->where('shipping_line_id', $request->shipping_line_id);
                }
            });
        }
    }

    private function dateRange(Builder $query, Request $request, string $field): void
    {
        if ($request->from) {
            $query->whereDate($field, '>=', $request->from);
        }
        if ($request->to) {
            $query->whereDate($field, '<=', $request->to);
        }
    }

    private function headers(string $type): array
    {
        return match ($type) {
            'budgets' => ['Budget No', 'Entry', 'Date', 'Consignee', 'Shipping Line', 'Port', 'Batch', 'Budget', 'Disbursed', 'Actual', 'Variance', 'Status'],
            'expenses' => ['Date', 'Entry', 'Consignee', 'Charge', 'Budget No', 'Batch', 'Payee', 'Receipt', 'Amount'],
            'deposits' => ['Entry', 'Container', 'Consignee', 'Shipping Line', 'Amount', 'Status', 'Paid', 'For Refund', 'Refunded', 'Refund Amount'],
            'billings' => ['Invoice', 'Billing Date', 'Due Date', 'Entry', 'B/L', 'Consignee', 'Amount', 'Paid', 'Balance', 'Status'],
            default => ['Entry No', 'Split', 'Date Filed', 'Consignee', 'Shipper', 'Shipping Line', 'B/L', 'Port', 'Commodity', 'Selectivity', 'Status', 'Stage', 'Storage Last Date', 'DO Last Date', 'Released', 'Pull Out', 'Delivery', 'Containers'],
        };
    }

    private function row(string $type, $record): array
    {
        return match ($type) {
            'budgets' => [
                $record->budget_no, $record->entry?->display_entry, $record->requested_at?->format('Y-m-d'),
                $record->entry?->shipment?->consignee?->name, $record->entry?->shipment?->shippingLine?->name,
                $record->entry?->port?->code, $record->batch?->batch_code, (float) $record->total_budget,
                (float) $record->disbursements->sum('amount'), (float) $record->expenses->sum('amount'),
                (float) $record->total_budget - (float) $record->expenses->sum('amount'), $record->status,
            ],
            'expenses' => [
                $record->expense_date?->format('Y-m-d'), $record->entry?->display_entry,
                $record->entry?->shipment?->consignee?->name, $record->chargeType?->name,
                $record->budget?->budget_no, $record->budget?->batch?->batch_code, $record->payee,
                $record->receipt_no, (float) $record->amount,
            ],
            'deposits' => [
                $record->entry?->display_entry, $record->container?->container_no,
                $record->entry?->shipment?->consignee?->name, $record->shippingLine?->name ?? $record->entry?->shipment?->shippingLine?->name,
                (float) $record->amount, $record->status, $record->paid_at?->format('Y-m-d'),
                $record->for_refund_at?->format('Y-m-d'), $record->refunded_at?->format('Y-m-d'),
                (float) ($record->refund_amount ?? 0),
            ],
            'billings' => [
                $record->invoice_no, $record->billing_date?->format('Y-m-d'), $record->due_date?->format('Y-m-d'),
                $record->entry?->display_entry, $record->shipment?->bl_no, $record->shipment?->consignee?->name,
                (float) $record->amount, (float) $record->payments->sum('amount'),
                max(0, (float) $record->amount - (float) $record->payments->sum('amount')), $record->status,
            ],
            default => [
                $record->entry_no, $record->split_label, $record->date_filed?->format('Y-m-d'),
                $record->shipment?->consignee?->name, $record->shipment?->consignor?->name,
                $record->shipment?->shippingLine?->name, $record->shipment?->bl_no, $record->port?->code,
                $record->shipment?->commodity, $record->selectivity, $record->status, $record->current_stage,
                $record->storage_last_date?->format('Y-m-d'), $record->do_last_date?->format('Y-m-d'),
                $record->released_date?->format('Y-m-d'), $record->pull_out_date?->format('Y-m-d'),
                $record->delivery_date?->format('Y-m-d'), $record->containers->pluck('container_no')->join(', '),
            ],
        };
    }

    private function type(Request $request): string
    {
        $type = strtolower((string) $request->get('report', 'shipments'));

        $type = in_array($type, self::TYPES, true) ? $type : 'shipments';
        abort_unless($request->user()->canPermission($type.'.view'), 403, 'You do not have permission to view this report type.');

        return $type;
    }

    private function safeRow(array $row): array
    {
        return array_map(
            fn ($value) => is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value,
            $row
        );
    }

    private function lookups(): array
    {
        return [
            'consignees' => Consignee::orderBy('name')->get(),
            'lines' => ShippingLine::orderBy('name')->get(),
            'ports' => Port::orderBy('code')->get(),
            'batches' => ReleasingBatch::latest('date_from')->limit(100)->get(),
            'selectivities' => app(OperationalOptionService::class)->selectivities(),
        ];
    }
}
