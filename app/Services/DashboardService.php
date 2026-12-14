<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\BudgetRequest;
use App\Models\Container;
use App\Models\ContainerDeposit;
use App\Models\CustomsEntry;
use App\Models\Shipment;
use App\Models\SystemAlert;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(private OperationalOptionService $options) {}

    public function metrics(): array
    {
        $pendingBilling = Billing::query()
            ->whereIn('status', ['PENDING', 'PARTIAL'])
            ->withSum('payments', 'amount')
            ->get()
            ->sum(fn (Billing $billing) => max(0, (float) $billing->amount - (float) ($billing->payments_sum_amount ?? 0)));

        return [
            'shipments' => Shipment::count(),
            'entries' => CustomsEntry::count(),
            'containers' => Container::count(),
            'on_process' => CustomsEntry::where('status', 'ON PROCESS')->count(),
            'released' => CustomsEntry::where('status', 'RELEASED')->count(),
            'open_alerts' => SystemAlert::whereNull('resolved_at')->count(),
            'pending_billing' => (float) $pendingBilling,
            'open_budgets' => (float) BudgetRequest::whereNotIn('status', ['CLOSED', 'REJECTED'])->sum('total_budget'),
            'pending_deposits' => (float) ContainerDeposit::whereIn('status', ['PAID', 'FOR REFUND', 'FOLLOW-UP'])->sum('amount'),
        ];
    }

    public function statusBreakdown()
    {
        return CustomsEntry::selectRaw('status, count(*) total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();
    }

    public function portBreakdown()
    {
        return CustomsEntry::with('port')
            ->selectRaw('port_id, count(*) total')
            ->groupBy('port_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
    }

    public function selectivityBreakdown(): Collection
    {
        $counts = CustomsEntry::query()
            ->whereNotNull('selectivity')
            ->selectRaw('selectivity, count(*) total')
            ->groupBy('selectivity')
            ->pluck('total', 'selectivity');

        return $this->options->selectivities()->map(fn ($selectivity) => (object) [
            'selectivity' => $selectivity->code,
            'color' => $selectivity->color,
            'total' => (int) ($counts[$selectivity->code] ?? 0),
        ]);
    }

    public function shipmentTrend(int $months): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $counts = Shipment::query()
            ->whereNotNull('eta')
            ->whereDate('eta', '>=', $start)
            ->get(['eta'])
            ->countBy(fn (Shipment $shipment) => $shipment->eta->format('Y-m'));

        return collect(range($months - 1, 0))->map(function (int $offset) use ($counts) {
            $month = now()->startOfMonth()->subMonths($offset);

            return (object) [
                'key' => $month->format('Y-m'),
                'label' => $month->format('M'),
                'full_label' => $month->format('F Y'),
                'total' => (int) ($counts[$month->format('Y-m')] ?? 0),
            ];
        });
    }

    public function alertSummary(): Collection
    {
        $counts = SystemAlert::query()
            ->whereNull('resolved_at')
            ->selectRaw('severity, count(*) total')
            ->groupBy('severity')
            ->pluck('total', 'severity');

        return collect(['danger', 'warning', 'info'])->mapWithKeys(
            fn (string $severity) => [$severity => (int) ($counts[$severity] ?? 0)]
        );
    }
}
