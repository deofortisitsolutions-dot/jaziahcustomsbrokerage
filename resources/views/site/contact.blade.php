@extends('layouts.site')
@section('title', 'Contact | Jaziah Customs Brokerage')
@section('meta_description', 'Contact Jaziah Customs Brokerage for customs clearance, cargo releasing and shipment coordination assistance.')
@section('content')
<section class="page-hero">
    <div class="site-container page-hero-inner"><span class="eyebrow">Get in touch</span><h1>Contact</h1><p>Send your shipment details and the assistance you need. Our team will review your inquiry.</p></div>
</section>

<section class="site-section section-muted">
    <div class="site-container contact-layout">
        <div class="contact-copy">
            <span class="eyebrow">Contact Jaziah</span>
            <h2>Tell us about your shipment</h2>
            <p>Include the port, cargo type, B/L or entry reference, expected arrival date and current processing stage when available.</p>
            <div class="contact-list">
                <div class="contact-item"><strong>Location</strong><span>{{ config('company.address') }}</span></div>
                @if(config('company.phone'))<div class="contact-item"><strong>Phone</strong><a href="tel:{{ preg_replace('/\s+/', '', config('company.phone')) }}">{{ config('company.phone') }}</a></div>@endif
                @if(config('company.email'))<div class="contact-item"><strong>Email</strong><a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a></div>@endif
                <div class="contact-item"><strong>Business hours</strong><span>{{ config('company.hours') }}</span></div>
            </div>
        </div>
        <form class="contact-form" method="post" action="{{ route('site.contact.send') }}">
            @csrf
            @if(session('success'))<div class="site-alert site-alert-success">{{ session('success') }}</div>@endif
            <div class="honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="contact-form-grid">
                <div class="site-field"><label for="name">Name *</label><input id="name" name="name" value="{{ old('name') }}" required>@error('name')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div class="site-field"><label for="email">Email *</label><input id="email" name="email" type="email" value="{{ old('email') }}" required>@error('email')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div class="site-field"><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone') }}">@error('phone')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div class="site-field"><label for="subject">Subject *</label><input id="subject" name="subject" value="{{ old('subject') }}" required>@error('subject')<div class="field-error">{{ $message }}</div>@enderror</div>
                <div class="site-field full"><label for="message">Shipment details / message *</label><textarea id="message" name="message" required>{{ old('message') }}</textarea>@error('message')<div class="field-error">{{ $message }}</div>@enderror</div>
            </div>
            <button class="site-btn site-btn-primary" type="submit" style="margin-top:18px">Send Inquiry</button>
        </form>
    </div>
</section>
@endsection
