<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Shipment Management') &middot; {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/jaziah-theme.css') }}">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark" role="img" aria-label="Jaziah logo"></span>
            <div class="brand-copy">
                <strong>Jaziah</strong>
                <span>Customs Brokerage</span>
            </div>
        </div>
        <nav class="nav">
            <div class="nav-title">Overview</div>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="icon">&#9672;</span>Dashboard</a>

            @if(auth()->user()->canPermission('shipments.view') || auth()->user()->canPermission('customs.view') || auth()->user()->canPermission('containers.view'))
                <div class="nav-title">Operations</div>
            @endif
            @if(auth()->user()->canPermission('shipments.view'))
                <a href="{{ route('shipments.index') }}" class="{{ request()->routeIs('shipments.*') ? 'active' : '' }}"><span class="icon">&#9649;</span>Shipments / B-L</a>
            @endif
            @if(auth()->user()->canPermission('customs.view'))
                <a href="{{ route('customs-entries.index') }}" class="{{ request()->routeIs('customs-entries.*') ? 'active' : '' }}"><span class="icon">&#9670;</span>Customs Entries</a>
            @endif
            @if(auth()->user()->canPermission('containers.view'))
                <a href="{{ route('containers.index') }}" class="{{ request()->routeIs('containers.*') ? 'active' : '' }}"><span class="icon">&#9635;</span>Containers</a>
            @endif

            @if(auth()->user()->canPermission('budgets.view') || auth()->user()->canPermission('expenses.view') || auth()->user()->canPermission('billings.view'))
                <div class="nav-title">Finance &amp; Releasing</div>
            @endif
            @if(auth()->user()->canPermission('budgets.view'))
                <a href="{{ route('budgets.index') }}" class="{{ request()->routeIs('budgets.*') ? 'active' : '' }}"><span class="icon">&#8369;</span>Releasing Budgets</a>
            @endif
            @if(auth()->user()->canPermission('batches.view'))
                <a href="{{ route('releasing-batches.index') }}" class="{{ request()->routeIs('releasing-batches.*') ? 'active' : '' }}"><span class="icon">&#9637;</span>Releasing Batches</a>
            @endif
            @if(auth()->user()->canPermission('rates.view'))
                <a href="{{ route('rates.index') }}" class="{{ request()->routeIs('rates.*') ? 'active' : '' }}"><span class="icon">&#8787;</span>Rate Master</a>
            @endif
            @if(auth()->user()->canPermission('expenses.view'))
                <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}"><span class="icon">&#8599;</span>Actual Expenses</a>
            @endif
            @if(auth()->user()->canPermission('liquidations.view'))
                <a href="{{ route('liquidations.index') }}" class="{{ request()->routeIs('liquidations.*') ? 'active' : '' }}"><span class="icon">&#10003;</span>Liquidations</a>
            @endif
            @if(auth()->user()->canPermission('deposits.view'))
                <a href="{{ route('container-deposits.index') }}" class="{{ request()->routeIs('container-deposits.*') ? 'active' : '' }}"><span class="icon">&#8634;</span>Container Deposits</a>
            @endif
            @if(auth()->user()->canPermission('billings.view'))
                <a href="{{ route('billings.index') }}" class="{{ request()->routeIs('billings.*') ? 'active' : '' }}"><span class="icon">&#9639;</span>Billing &amp; Payments</a>
            @endif

            @if(auth()->user()->role === 'it' && auth()->user()->canPermission('hr.view'))
                <div class="nav-title">Human Resources</div>
                <a href="{{ route('hr.employees.index') }}" class="{{ request()->routeIs('hr.employees.*') ? 'active' : '' }}"><span class="icon">&#9817;</span>Employees</a>
                <a href="{{ route('hr.attendance.index') }}" class="{{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}"><span class="icon">&#9719;</span>Attendance</a>
                <a href="{{ route('hr.deductions.index') }}" class="{{ request()->routeIs('hr.deductions.*') ? 'active' : '' }}"><span class="icon">&#8722;</span>Deductions</a>
                <a href="{{ route('hr.payroll.index') }}" class="{{ request()->routeIs('hr.payroll.*') ? 'active' : '' }}"><span class="icon">&#8369;</span>Payroll &amp; Payslips</a>
            @endif

            <div class="nav-title">Documents &amp; Reporting</div>
            @if(auth()->user()->canPermission('documents.view'))
                <a href="{{ route('documents.index') }}" class="{{ request()->routeIs('documents.*') ? 'active' : '' }}"><span class="icon">&#9649;</span>CI / PL / Documents</a>
            @endif
            @if(auth()->user()->canPermission('reports.view'))
                <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}"><span class="icon">&#9711;</span>Reports / Export</a>
            @endif
            @if(auth()->user()->canPermission('imports.*'))
                <a href="{{ route('imports.index') }}" class="{{ request()->routeIs('imports.*') ? 'active' : '' }}"><span class="icon">&#8681;</span>Legacy Excel Import</a>
            @endif

            @if(auth()->user()->role === 'admin')
                <div class="nav-title">Administration</div>
                <a href="{{ route('master.home') }}" class="{{ request()->routeIs('master.*') ? 'active' : '' }}"><span class="icon">&#8984;</span>Master Data</a>
                <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}"><span class="icon">&#9817;</span>Users &amp; Roles</a>
                <a href="{{ route('inquiries.index') }}" class="{{ request()->routeIs('inquiries.*') ? 'active' : '' }}"><span class="icon">&#9993;</span>Website Inquiries</a>
                <a href="{{ route('audit.index') }}" class="{{ request()->routeIs('audit.*') ? 'active' : '' }}"><span class="icon">&#9655;</span>Audit Trail</a>
            @endif
        </nav>
    </aside>
    <main class="main">
        <header class="topbar">
            <button class="btn btn-secondary mobile-toggle" data-sidebar-toggle aria-label="Toggle navigation">&#9776;</button>
            <div class="topbar-title"><strong>@yield('page-label', 'Shipment Management System')</strong></div>
            <div class="profile">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <strong>{{ auth()->user()->name }}</strong>
                    <div class="small muted">{{ auth()->user()->role === 'it' ? 'IT' : ucwords(str_replace('_', ' ', auth()->user()->role)) }}</div>
                </div>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-secondary">Logout</button>
                </form>
            </div>
        </header>
        <div class="content">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
</div>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
