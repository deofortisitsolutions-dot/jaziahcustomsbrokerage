<?php

namespace App\Http\Controllers;

use App\Models\BudgetRequest;
use App\Models\CustomsEntry;
use App\Models\SystemAlert;
use App\Services\DashboardService;
use App\Services\OperationalOptionService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $service)
    {
        $range = in_array((int) $request->range, [6, 12], true) ? (int) $request->range : 6;
        $metrics = $service->metrics();
        $statusBreakdown = $service->statusBreakdown();
        $selectivityBreakdown = $service->selectivityBreakdown();
        $portBreakdown = $service->portBreakdown();
        $shipmentTrend = $service->shipmentTrend($range);
        $alertSummary = $service->alertSummary();
        $statusColors = [
            'RELEASED' => '#15803d',
            'ON PROCESS' => '#c6a45a',
            'PENDING' => '#facc15',
            'HOLD' => '#f97316',
            'CLOSED' => '#6c6b66',
        ] + app(OperationalOptionService::class)
            ->statuses('CUSTOMS ENTRY')->pluck('color', 'code')->all();
        $statusTotal = max(1, (int) $statusBreakdown->sum('total'));
        $statusCursor = 0;
        $statusSegments = [];
        foreach ($statusBreakdown as $statusItem) {
            $statusEnd = $statusCursor + ($statusItem->total / $statusTotal * 100);
            $statusColor = $statusColors[$statusItem->status] ?? '#3973a5';
            $statusSegments[] = $statusColor.' '.$statusCursor.'% '.$statusEnd.'%';
            $statusCursor = $statusEnd;
        }
        $donutBackground = $statusSegments
            ? 'conic-gradient('.implode(',', $statusSegments).')'
            : '#e8e8e4';
        $alerts = SystemAlert::with('entry.shipment')
            ->whereNull('resolved_at')
            ->orderByRaw("CASE severity WHEN 'danger' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->limit(8)
            ->get();
        $recentEntries = CustomsEntry::with(['shipment.consignee', 'port'])
            ->latest()
            ->limit(8)
            ->get();
        $pendingBudgets = BudgetRequest::with('entry.shipment.consignee')
            ->whereIn('status', ['DRAFT', 'FOR APPROVAL', 'APPROVED'])
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact(
            'metrics',
            'statusBreakdown',
            'selectivityBreakdown',
            'portBreakdown',
            'shipmentTrend',
            'alertSummary',
            'statusColors',
            'donutBackground',
            'alerts',
            'recentEntries',
            'pendingBudgets',
            'range'
        ));
    }
}
