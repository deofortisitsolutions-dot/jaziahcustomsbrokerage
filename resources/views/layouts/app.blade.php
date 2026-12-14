<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101c35">
    <title>@yield('title', 'Admin Console') · {{ config('app.name', 'Shipment Management System') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=20261111">
    <script src="{{ asset('js/admin.js') }}?v=20261111" defer></script>
    @stack('styles')
</head>
<body>
@php
    $activeBusiness = \App\Models\Business::find(session('business_id'));
    $navigation = [
        'Workspace' => [
            ['dashboard', 'dashboard', 'Overview', 'dashboard'],
            ['dashboard.all-businesses', 'dashboard.all-businesses', 'All businesses', 'buildings'],
            ['businesses', 'businesses', 'Switch business', 'switch'],
        ],
        'Business operations' => [
            ['sales', 'sales*', 'Sales', 'sales'],
            ['expenses', 'expenses*', 'Expenses', 'receipt'],
            ['cash', 'cash*', 'Cash management', 'wallet'],
            ['inventory', 'inventory*', 'Supplies inventory', 'box'],
        ],
        'Team & administration' => [
            ['employees', 'employees', 'Employees', 'people'],
            ['attendance', 'attendance*', 'Attendance', 'calendar'],
            ['payroll', 'payroll*', 'Payroll', 'payroll'],
            ['users', 'users*', 'Users & access', 'shield'],
        ],
    ];
@endphp
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="app">
    <aside class="sidebar" id="admin-navigation" aria-label="Admin navigation">
        <div class="brand-row">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="{{ config('app.name') }} overview">
                <span class="brand-mark"><x-icon name="brand" /></span>
                <span>{{ config('app.name') }}<small>BUSINESS WORKSPACE</small></span>
            </a>
            <button type="button" class="sidebar-close icon-button" aria-label="Close navigation" data-nav-close><x-icon name="close" /></button>
        </div>
        <div class="workspace-label"><span class="workspace-dot"></span> Your management workspace</div>
        <nav aria-label="Main menu">
            @foreach($navigation as $group => $items)
                <div class="nav-group">
                    <div class="section-label">{{ $group }}</div>
                    @foreach($items as [$route, $pattern, $label, $icon])
                        <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                            <x-icon :name="$icon" /><span>{{ $label }}</span>
                            @if(request()->routeIs($pattern))<span class="nav-active-dot" aria-hidden="true"></span>@endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="account">
            <div class="account-details">
                <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="account-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }} account</small></div>
            </div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="logout" type="submit"><x-icon name="logout" /> Sign out</button></form>
        </div>
    </aside>
    <button type="button" class="sidebar-backdrop" aria-label="Close navigation" data-nav-close hidden></button>
    <div class="content" id="admin-content">
        <header class="topbar">
            <div class="topbar-heading">
                <button type="button" class="menu-toggle icon-button" aria-label="Open navigation" aria-controls="admin-navigation" aria-expanded="false" data-nav-toggle><x-icon name="menu" /></button>
                <div class="console-label">Admin console<span>Clarity for every business day.</span></div>
            </div>
            <div class="topbar-tools">
                <span class="topbar-date"><x-icon name="calendar" />{{ now()->format('D, M j, Y') }}</span>
                <a class="active-business" href="{{ route('businesses') }}">
                    <span class="business-symbol"><x-icon name="store" /></span>
                    <span class="business-context"><small>ACTIVE BUSINESS</small><strong>{{ $activeBusiness?->name ?? 'Choose a business' }}</strong></span>
                    <x-icon name="chevron" />
                </a>
            </div>
        </header>
        <main class="main" id="main-content" tabindex="-1">
            @if(session('success'))<div class="notice" role="status"><x-icon name="check" /><span>{{ session('success') }}</span></div>@endif
            @if($errors->any())<div class="notice error" role="alert"><x-icon name="info" /><span>{{ $errors->first() }}</span></div>@endif
            @yield('content')
            <footer class="page-footer"><span>{{ config('app.name') }} <span class="footer-separator">/</span> Business management, made clearer.</span><span>Asia/Manila</span></footer>
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
