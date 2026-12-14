@extends('layouts.site')
@section('title', 'Services | Jaziah Customs Brokerage')
@section('meta_description', 'Explore customs clearance, cargo releasing, container tracking, deadline monitoring, budgeting and document services from Jaziah Customs Brokerage.')
@section('content')
<section class="page-hero">
    <div class="site-container page-hero-inner"><span class="eyebrow">What we do</span><h1>Services</h1><p>Coordinated support for the documents, deadlines, costs and movements involved in customs releasing.</p></div>
</section>

<section class="site-section">
    <div class="site-container">
        <div class="section-heading"><span class="eyebrow">Customs &amp; logistics support</span><h2>Services aligned to the full shipment lifecycle</h2><p>Each service can stand alone or form part of an end-to-end customs and releasing engagement.</p></div>
        <article class="service-detail" id="clearance"><span class="service-code">CC</span><div><h2>Customs Entry &amp; Clearance</h2><p>Customs entry preparation and monitoring across filing, assessment, payment, examination and release stages, including split entries and selectivity-based coordination.</p></div></article>
        <article class="service-detail" id="releasing"><span class="service-code">SR</span><div><h2>Shipment &amp; Cargo Releasing</h2><p>Coordination of shipment, B/L, delivery order, shipping-line and release requirements from vessel arrival through cargo availability and delivery.</p></div></article>
        <article class="service-detail" id="containers"><span class="service-code">CT</span><div><h2>Container Tracking &amp; Deposits</h2><p>Container-level monitoring for FCL and shared-container arrangements, including deposit payment, refund follow-up, pull-out and delivery status.</p></div></article>
        <article class="service-detail" id="monitoring"><span class="service-code">DM</span><div><h2>Storage, DO &amp; Detention Monitoring</h2><p>Deadline visibility for storage, delivery order and detention terms so action can be coordinated before avoidable fees accumulate.</p></div></article>
        <article class="service-detail" id="budgeting"><span class="service-code">RB</span><div><h2>Releasing Budget &amp; Liquidation</h2><p>Rate-based cost preparation, manual exceptional charges, controlled approval, cash disbursement, actual expense capture and budget-versus-actual liquidation.</p></div></article>
        <article class="service-detail" id="documents"><span class="service-code">DR</span><div><h2>Shipment Document Control</h2><p>Organized handling of commercial invoices, packing lists, bills of lading, delivery orders, customs files, receipts and other supporting records.</p></div></article>
    </div>
</section>

<section class="contact-band"><div class="site-container contact-band-inner"><div><h2>Looking for support on a current shipment?</h2><p>Tell us where the shipment is in the process and what assistance is required.</p></div><a class="site-btn site-btn-dark" href="{{ route('site.contact') }}">Request Assistance</a></div></section>
@endsection
