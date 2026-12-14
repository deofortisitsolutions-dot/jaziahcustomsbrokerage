@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-label', 'Executive Dashboard')

@section('content')
    <div class="page-head dashboard-head">
        <div>
            <h1>Executive Dashboard</h1>
            <p>Operations and financial position as of {{ now()->format('F d, Y') }}.</p>
        </div>
        <div class="actions">
            @if(auth()->user()->canPermission('shipments.*'))
                <a class="btn btn-primary" href="{{ route('shipments.create') }}">New Shipment</a>
            @endif
            <a class="btn btn-secondary" href="{{ route('reports.index') }}">Reports</a>
        </div>
    </div>

    <section class="dashboard-kpi-grid" aria-label="Operational summary">
        <a class="dashboard-kpi" href="{{ route('shipments.index') }}">
            <span class="dashboard-kpi-label">Shipments</span>
            <strong>{{ number_format($metrics['shipments']) }}</strong>
            <span>B/L records</span>
        </a>
        <a class="dashboard-kpi" href="{{ route('customs-entries.index') }}">
            <span class="dashboard-kpi-label">Customs Entries</span>
            <strong>{{ number_format($metrics['entries']) }}</strong>
            <span>Filed entries</span>
        </a>
        <a class="dashboard-kpi" href="{{ route('containers.index') }}">
            <span class="dashboard-kpi-label">Containers</span>
            <strong>{{ number_format($metrics['containers']) }}</strong>
            <span>Tracked units</span>
        </a>
        <a class="dashboard-kpi dashboard-kpi-warning" href="{{ route('customs-entries.index', ['status' => 'ON PROCESS']) }}">
            <span class="dashboard-kpi-label">On Process</span>
            <strong>{{ number_format($metrics['on_process']) }}</strong>
            <span>Open workload</span>
        </a>
        <a class="dashboard-kpi dashboard-kpi-success" href="{{ route('customs-entries.index', ['status' => 'RELEASED']) }}">
            <span class="dashboard-kpi-label">Released</span>
            <strong>{{ number_format($metrics['released']) }}</strong>
            <span>Completed release</span>
        </a>
        <a class="dashboard-kpi {{ $metrics['open_alerts'] ? 'dashboard-kpi-danger' : '' }}" href="#dashboard-queues" data-open-queue="alerts">
            <span class="dashboard-kpi-label">Deadline Alerts</span>
            <strong>{{ number_format($metrics['open_alerts']) }}</strong>
            <span>Storage, DO, detention</span>
        </a>
    </section>

    @if(auth()->user()->canPermission('billings.view') || auth()->user()->canPermission('budgets.view') || auth()->user()->canPermission('deposits.view'))
        <section class="dashboard-finance-strip" aria-label="Financial exposure">
            <div class="dashboard-strip-heading">
                <span>Financial Exposure</span>
                <small>Open balances requiring action</small>
            </div>
            @if(auth()->user()->canPermission('billings.view'))
                <a href="{{ route('billings.index', ['status' => 'PENDING']) }}">
                    <span>Pending Billing</span>
                    <strong>&#8369;{{ number_format($metrics['pending_billing'], 2) }}</strong>
                </a>
            @endif
            @if(auth()->user()->canPermission('budgets.view'))
                <a href="{{ route('budgets.index') }}">
                    <span>Open Budgets</span>
                    <strong>&#8369;{{ number_format($metrics['open_budgets'], 2) }}</strong>
                </a>
            @endif
            @if(auth()->user()->canPermission('deposits.view'))
                <a href="{{ route('container-deposits.index', ['status' => 'FOR REFUND']) }}">
                    <span>Deposit Exposure</span>
                    <strong>&#8369;{{ number_format($metrics['pending_deposits'], 2) }}</strong>
                </a>
            @endif
        </section>
    @endif

    <div class="dashboard-visual-grid">
        <section class="card dashboard-trend-card">
            <div class="dashboard-panel-head">
                <div>
                    <h2 class="section-title">Shipment Volume</h2>
                    <p>Expected arrivals based on ETA</p>
                </div>
                <div class="dashboard-segments" aria-label="Shipment volume period">
                    <a href="{{ route('dashboard', ['range' => 6]) }}" class="{{ $range === 6 ? 'active' : '' }}" aria-current="{{ $range === 6 ? 'true' : 'false' }}">6M</a>
                    <a href="{{ route('dashboard', ['range' => 12]) }}" class="{{ $range === 12 ? 'active' : '' }}" aria-current="{{ $range === 12 ? 'true' : 'false' }}">12M</a>
                </div>
            </div>
            @php($trendMax = max(1, (int) $shipmentTrend->max('total')))
            <div class="dashboard-column-chart" style="--dashboard-columns: {{ $range }}" role="img" aria-label="Shipment volume for the last {{ $range }} months">
                @foreach($shipmentTrend as $point)
                    @php($barHeight = $point->total ? max(6, round($point->total / $trendMax * 100)) : 0)
                    <div class="dashboard-column" title="{{ $point->full_label }}: {{ $point->total }} shipments">
                        <span class="dashboard-column-value">{{ $point->total }}</span>
                        <div class="dashboard-column-track"><span style="--bar-height: {{ $barHeight }}%"></span></div>
                        <span class="dashboard-column-label">{{ $point->label }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card dashboard-mix-card">
            <div class="dashboard-panel-head">
                <div>
                    <h2 class="section-title">Operational Mix</h2>
                    <p>Current customs workload</p>
                </div>
                <div class="dashboard-tabs" role="tablist" aria-label="Operational mix">
                    <button type="button" class="active" role="tab" aria-selected="true" data-dashboard-tab="status" data-tab-group="mix">Status</button>
                    <button type="button" role="tab" aria-selected="false" data-dashboard-tab="selectivity" data-tab-group="mix">Selectivity</button>
                </div>
            </div>

            <div data-dashboard-panel="status" data-panel-group="mix">
                <div class="dashboard-donut-layout">
                    <div class="dashboard-donut" style="--donut-background: {{ $donutBackground }}">
                        <div><strong>{{ number_format($statusBreakdown->sum('total')) }}</strong><span>Entries</span></div>
                    </div>
                    <div class="dashboard-legend">
                        @forelse($statusBreakdown as $item)
                            <a href="{{ route('customs-entries.index', ['status' => $item->status]) }}">
                                <span class="dashboard-legend-dot" style="--legend-color: {{ $statusColors[$item->status] ?? '#3973a5' }}"></span>
                                <span>{{ $item->status }}</span>
                                <strong>{{ $item->total }}</strong>
                            </a>
                        @empty
                            <div class="empty">No customs entries.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div data-dashboard-panel="selectivity" data-panel-group="mix" hidden>
                @php($selectivityMax = max(1, (int) $selectivityBreakdown->max('total')))
                <div class="dashboard-selectivity-list">
                    @foreach($selectivityBreakdown as $item)
                        <a href="{{ route('customs-entries.index', ['selectivity' => $item->selectivity]) }}">
                            <div><span class="selectivity-swatch" style="--selectivity-color: {{ $item->color }}"></span><strong>{{ $item->selectivity }}</strong></div>
                            <div class="dashboard-selectivity-track"><span style="width: {{ round($item->total / $selectivityMax * 100) }}%; --selectivity-color: {{ $item->color }}"></span></div>
                            <strong>{{ $item->total }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <section class="card dashboard-port-card">
        <div class="dashboard-panel-head">
            <div>
                <h2 class="section-title">Port Workload</h2>
                <p>Customs entries by assigned port</p>
            </div>
            <a class="dashboard-text-link" href="{{ route('customs-entries.index') }}">View all entries</a>
        </div>
        @php($portMax = max(1, (int) $portBreakdown->max('total')))
        <div class="dashboard-port-grid">
            @forelse($portBreakdown as $item)
                <a href="{{ route('customs-entries.index', ['port_id' => $item->port_id ?: 'unassigned']) }}" class="dashboard-port-row">
                    <span>{{ $item->port?->code ?? 'Unassigned' }}</span>
                    <div class="dashboard-port-track"><span style="width: {{ round($item->total / $portMax * 100) }}%"></span></div>
                    <strong>{{ $item->total }}</strong>
                </a>
            @empty
                <div class="empty">No port data.</div>
            @endforelse
        </div>
    </section>

    <section class="card dashboard-queues" id="dashboard-queues">
        <div class="dashboard-panel-head dashboard-queue-head">
            <div>
                <h2 class="section-title">Work Queues</h2>
                <p>Items requiring review or follow-through</p>
            </div>
            <div class="dashboard-tabs dashboard-queue-tabs" role="tablist" aria-label="Dashboard work queues">
                <button type="button" class="active" role="tab" aria-selected="true" data-dashboard-tab="alerts" data-tab-group="queues">
                    Alerts <span>{{ $alerts->count() }}</span>
                </button>
                <button type="button" role="tab" aria-selected="false" data-dashboard-tab="entries" data-tab-group="queues">
                    Recent Entries <span>{{ $recentEntries->count() }}</span>
                </button>
                @if(auth()->user()->canPermission('budgets.view'))
                    <button type="button" role="tab" aria-selected="false" data-dashboard-tab="budgets" data-tab-group="queues">
                        Budgets <span>{{ $pendingBudgets->count() }}</span>
                    </button>
                @endif
            </div>
        </div>

        <div data-dashboard-panel="alerts" data-panel-group="queues">
            <div class="dashboard-alert-summary">
                <span class="badge badge-danger">Critical {{ $alertSummary['danger'] }}</span>
                <span class="badge badge-warning">Warning {{ $alertSummary['warning'] }}</span>
                <span class="badge badge-info">Info {{ $alertSummary['info'] }}</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Entry</th><th>Alert</th><th>Due</th></tr></thead>
                    <tbody>
                        @forelse($alerts as $alert)
                            <tr>
                                <td><a href="{{ route('customs-entries.show', $alert->entry) }}"><strong>{{ $alert->entry?->display_entry }}</strong></a></td>
                                <td><span class="badge badge-{{ $alert->severity === 'danger' ? 'danger' : ($alert->severity === 'warning' ? 'warning' : 'info') }}">{{ $alert->type }}</span><div class="small">{{ $alert->message }}</div></td>
                                <td class="nowrap">{{ $alert->due_date?->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">No active deadline alerts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div data-dashboard-panel="entries" data-panel-group="queues" hidden>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Entry</th><th>Consignee</th><th>Port</th><th>Stage</th></tr></thead>
                    <tbody>
                        @forelse($recentEntries as $entry)
                            <tr>
                                <td><a href="{{ route('customs-entries.show', $entry) }}"><strong>{{ $entry->display_entry }}</strong></a></td>
                                <td>{{ $entry->shipment?->consignee?->name ?: '-' }}</td>
                                <td>{{ $entry->port?->code ?: 'Unassigned' }}</td>
                                <td><span class="badge badge-info">{{ $entry->current_stage }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">No customs entries.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if(auth()->user()->canPermission('budgets.view'))
            <div data-dashboard-panel="budgets" data-panel-group="queues" hidden>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Budget</th><th>Entry</th><th>Consignee</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($pendingBudgets as $budget)
                                <tr>
                                    <td><a href="{{ route('budgets.show', $budget) }}"><strong>{{ $budget->budget_no }}</strong></a></td>
                                    <td>{{ $budget->entry?->display_entry }}</td>
                                    <td>{{ $budget->entry?->shipment?->consignee?->name ?: '-' }}</td>
                                    <td class="money">&#8369;{{ number_format($budget->total_budget, 2) }}</td>
                                    <td><span class="badge {{ $budget->status === 'APPROVED' ? 'badge-success' : 'badge-warning' }}">{{ $budget->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="empty">No open budgets.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const activateTab = (group, target) => {
                document.querySelectorAll(`[data-dashboard-tab][data-tab-group="${group}"]`).forEach(button => {
                    const active = button.dataset.dashboardTab === target;
                    button.classList.toggle('active', active);
                    button.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                document.querySelectorAll(`[data-dashboard-panel][data-panel-group="${group}"]`).forEach(panel => {
                    panel.hidden = panel.dataset.dashboardPanel !== target;
                });
            };

            document.querySelectorAll('[data-dashboard-tab]').forEach(button => {
                button.addEventListener('click', () => activateTab(button.dataset.tabGroup, button.dataset.dashboardTab));
            });

            document.querySelectorAll('[data-open-queue]').forEach(link => {
                link.addEventListener('click', () => activateTab('queues', link.dataset.openQueue));
            });
        });
    </script>
@endpush
