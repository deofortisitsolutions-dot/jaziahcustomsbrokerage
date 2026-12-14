@extends('layouts.site')
@section('title', 'About Us | Jaziah Customs Brokerage')
@section('meta_description', 'Learn how Jaziah Customs Brokerage approaches customs processing, cargo releasing and shipment coordination.')
@section('content')
<section class="page-hero">
    <div class="site-container page-hero-inner"><span class="eyebrow">Company</span><h1>About Us</h1><p>Customs brokerage grounded in clear documentation, responsive coordination and accountable follow-through.</p></div>
</section>

<section class="site-section">
    <div class="site-container split-section">
        <div class="split-content">
            <span class="eyebrow">Jaziah Customs Brokerage</span>
            <h2>Supporting importers through every release milestone</h2>
            <p>Jaziah Customs Brokerage helps clients manage the operational detail behind customs clearance and cargo releasing. Our work connects shipment and B/L information, customs entries, container movements, deadlines, releasing costs and delivery documentation.</p>
            <p>We focus on creating a process clients can follow: requirements are identified early, progress is tracked by stage, costs remain visible and records are retained for review.</p>
        </div>
        <div class="split-image"><img src="{{ asset('images/jaziah-port-hero.png') }}" alt="Cargo vessel and cranes at a container port" loading="lazy"></div>
    </div>
</section>

<section class="site-section section-muted">
    <div class="site-container">
        <div class="section-heading"><span class="eyebrow">Our approach</span><h2>Built around dependable execution</h2></div>
        <div class="values-grid">
            <article class="value-block"><h3>Clarity</h3><p>Clients receive straightforward status updates, documented requirements and visible next steps.</p></article>
            <article class="value-block"><h3>Accountability</h3><p>Entries, deadlines, budgets, disbursements and supporting documents remain traceable.</p></article>
            <article class="value-block"><h3>Coordination</h3><p>We align customs processing, shipping-line requirements, container handling and delivery activities.</p></article>
        </div>
    </div>
</section>

<section class="contact-band"><div class="site-container contact-band-inner"><div><h2>Talk to us about your shipment requirements</h2><p>Share the B/L, cargo type, port and expected arrival details to begin.</p></div><a class="site-btn site-btn-dark" href="{{ route('site.contact') }}">Start an Inquiry</a></div></section>
@endsection
