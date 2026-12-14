@extends('layouts.site')
@section('title', 'Jaziah Customs Brokerage | Customs Clearance & Releasing')
@section('meta_description', 'Jaziah Customs Brokerage coordinates customs clearance, cargo releasing, shipment documentation and deadline monitoring for Philippine importers.')
@section('content')
<section class="site-hero">
    <div class="site-container hero-inner">
        <span class="eyebrow">Customs clearance &amp; releasing</span>
        <h1>Jaziah Customs Brokerage</h1>
        <p>Reliable customs processing, cargo releasing and shipment coordination from document review through delivery.</p>
        <div class="hero-actions">
            <a class="site-btn site-btn-primary" href="{{ route('site.contact') }}">Request Assistance</a>
            <a class="site-btn site-btn-outline" href="{{ route('site.services') }}">Explore Services</a>
        </div>
    </div>
</section>

<section class="capability-band" aria-label="Core capabilities">
    <div class="site-container capability-grid">
        <div class="capability-item"><strong>BOC &amp; E-Trade</strong><span>Structured processing and milestone coordination</span></div>
        <div class="capability-item"><strong>FCL &amp; LCL Cargo</strong><span>Container, CBM, RT and package-level support</span></div>
        <div class="capability-item"><strong>Deadline Visibility</strong><span>Storage, delivery order and detention monitoring</span></div>
    </div>
</section>

<section class="site-section">
    <div class="site-container split-section">
        <div class="split-image">
            <img src="{{ asset('images/jaziah-port-hero.png') }}" alt="Container vessel being handled at a modern port" loading="lazy">
        </div>
        <div class="split-content">
            <span class="eyebrow">About Jaziah</span>
            <h2>Clear coordination across every customs milestone</h2>
            <p>Import processing involves more than filing. Jaziah connects shipment records, customs entry work, container status, releasing budgets, deadlines and delivery follow-through in one accountable workflow.</p>
            <ul class="check-list">
                <li>Shipment and B/L documentation coordination</li>
                <li>Customs entry and split-entry handling</li>
                <li>Container and releasing-status monitoring</li>
            </ul>
            <div class="section-actions"><a class="site-btn site-btn-dark" href="{{ route('site.about') }}">About Our Work</a></div>
        </div>
    </div>
</section>

<section class="site-section section-muted">
    <div class="site-container">
        <div class="section-heading centered">
            <span class="eyebrow">Our services</span>
            <h2>Practical support from arrival to release</h2>
            <p>Focused customs brokerage services built around document accuracy, timely coordination and financial visibility.</p>
        </div>
        <div class="services-grid">
            <article class="service-card"><span class="service-code">CC</span><h3>Customs Clearance</h3><p>Entry preparation, BOC/E-Trade milestone coordination, examiner and appraiser follow-through.</p><a href="{{ route('site.services') }}#clearance">View service</a></article>
            <article class="service-card"><span class="service-code">SR</span><h3>Shipment &amp; Releasing</h3><p>B/L, shipment, delivery order and cargo release coordination across responsible parties.</p><a href="{{ route('site.services') }}#releasing">View service</a></article>
            <article class="service-card"><span class="service-code">CT</span><h3>Container Tracking</h3><p>FCL and shared-container visibility, deposit monitoring and pull-out status tracking.</p><a href="{{ route('site.services') }}#containers">View service</a></article>
            <article class="service-card"><span class="service-code">DM</span><h3>Deadline Monitoring</h3><p>Storage, delivery order and detention dates monitored before avoidable charges accumulate.</p><a href="{{ route('site.services') }}#monitoring">View service</a></article>
            <article class="service-card"><span class="service-code">RB</span><h3>Releasing Budget</h3><p>Rate-based estimates, exceptional charges, approvals, disbursements and liquidation support.</p><a href="{{ route('site.services') }}#budgeting">View service</a></article>
            <article class="service-card"><span class="service-code">DR</span><h3>Document Control</h3><p>Organized handling of commercial invoices, packing lists, B/Ls, receipts and release documents.</p><a href="{{ route('site.services') }}#documents">View service</a></article>
        </div>
    </div>
</section>

<section class="site-section section-dark">
    <div class="site-container">
        <div class="section-heading">
            <span class="eyebrow">How we work</span>
            <h2>A clear path through complex requirements</h2>
            <p>Every engagement follows visible milestones, documented costs and coordinated handoffs.</p>
        </div>
        <div class="process-grid">
            <article class="process-step"><span>01</span><h3>Review</h3><p>We check shipment information and required supporting documents.</p></article>
            <article class="process-step"><span>02</span><h3>Prepare</h3><p>We organize the customs entry and align the required processing details.</p></article>
            <article class="process-step"><span>03</span><h3>Coordinate</h3><p>We track assessment, releasing, deadlines, containers and related charges.</p></article>
            <article class="process-step"><span>04</span><h3>Complete</h3><p>We follow through on release, delivery, liquidation and final documentation.</p></article>
        </div>
    </div>
</section>

<section class="contact-band">
    <div class="site-container contact-band-inner">
        <div><h2>Need help with an incoming shipment?</h2><p>Send the shipment details and our team can review the next steps.</p></div>
        <a class="site-btn site-btn-dark" href="{{ route('site.contact') }}">Contact Jaziah</a>
    </div>
</section>
@endsection
