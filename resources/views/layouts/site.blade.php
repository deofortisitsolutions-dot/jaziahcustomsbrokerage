<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Jaziah Customs Brokerage provides customs clearance, shipment coordination and releasing support in the Philippines.')">
    <title>@yield('title', 'Jaziah Customs Brokerage')</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
<header class="site-header">
    <div class="site-topline">
        <div class="site-container topline-inner">
            <span>{{ config('company.hours') }}</span>
            <div>
                @if(config('company.phone'))<a href="tel:{{ preg_replace('/\s+/', '', config('company.phone')) }}">{{ config('company.phone') }}</a>@endif
                @if(config('company.email'))<a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>@endif
            </div>
        </div>
    </div>
    <div class="site-container nav-shell">
        <a class="site-logo" href="{{ route('site.home') }}" aria-label="Jaziah Customs Brokerage home">
            <span class="site-logo-mark" aria-hidden="true"></span>
            <span><strong>Jaziah</strong><small>Customs Brokerage</small></span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Open navigation" aria-expanded="false" data-site-nav-toggle>&#9776;</button>
        <nav class="site-nav" data-site-nav>
            <a href="{{ route('site.home') }}" class="{{ request()->routeIs('site.home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('site.about') }}" class="{{ request()->routeIs('site.about') ? 'active' : '' }}">About Us</a>
            <a href="{{ route('site.services') }}" class="{{ request()->routeIs('site.services') ? 'active' : '' }}">Services</a>
            <a href="{{ route('site.contact') }}" class="{{ request()->routeIs('site.contact*') ? 'active' : '' }}">Contact</a>
            @auth
                <a class="nav-login" href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a class="nav-login" href="{{ route('login') }}">Login</a>
            @endauth
        </nav>
    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="site-footer">
    <div class="site-container footer-grid">
        <div class="footer-brand">
            <a class="site-logo footer-logo" href="{{ route('site.home') }}">
                <span class="site-logo-mark" aria-hidden="true"></span>
                <span><strong>Jaziah</strong><small>Customs Brokerage</small></span>
            </a>
            <p>Practical customs processing, releasing coordination and shipment visibility for Philippine importers.</p>
        </div>
        <div>
            <h2>Company</h2>
            <a href="{{ route('site.about') }}">About Us</a>
            <a href="{{ route('site.services') }}">Services</a>
            <a href="{{ route('site.contact') }}">Contact</a>
        </div>
        <div>
            <h2>Services</h2>
            <a href="{{ route('site.services') }}#clearance">Customs Clearance</a>
            <a href="{{ route('site.services') }}#releasing">Cargo Releasing</a>
            <a href="{{ route('site.services') }}#monitoring">Shipment Monitoring</a>
        </div>
        <div>
            <h2>Contact</h2>
            <p>{{ config('company.address') }}</p>
            @if(config('company.phone'))<a href="tel:{{ preg_replace('/\s+/', '', config('company.phone')) }}">{{ config('company.phone') }}</a>@endif
            @if(config('company.email'))<a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>@endif
        </div>
    </div>
    <div class="site-container footer-bottom">
        <span>&copy; {{ date('Y') }} Jaziah Customs Brokerage. All rights reserved.</span>
        <a href="{{ route('login') }}">Staff Login</a>
    </div>
</footer>
<script src="{{ asset('js/site.js') }}"></script>
</body>
</html>
