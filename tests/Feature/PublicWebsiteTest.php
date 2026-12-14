<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_available_without_authentication(): void
    {
        $this->get(route('site.home'))->assertOk()->assertSee('Jaziah Customs Brokerage');
        $this->get(route('site.about'))->assertOk()->assertSee('About Us');
        $this->get(route('site.services'))->assertOk()->assertSee('Customs Entry &amp; Clearance', false);
        $this->get(route('site.contact'))->assertOk()->assertSee('Tell us about your shipment');
    }

    public function test_dashboard_stays_protected_after_home_becomes_public(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_contact_form_validates_and_accepts_an_inquiry(): void
    {
        Mail::fake();
        config(['company.email' => 'operations@jaziah.test', 'mail.default' => 'array']);

        $this->post(route('site.contact.send'), [
            'name' => 'Test Importer',
            'email' => 'importer@example.com',
            'phone' => '09170000000',
            'subject' => 'Incoming FCL shipment',
            'message' => 'Please review our incoming shipment requirements.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->post(route('site.contact.send'), [
            'name' => '',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => '',
        ])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
    }

    public function test_contact_form_stores_inquiry_when_mail_is_unconfigured(): void
    {
        config(['company.email' => null, 'mail.default' => 'log']);

        $this->post(route('site.contact.send'), [
            'name' => 'Test Importer',
            'email' => 'importer@example.com',
            'subject' => 'Incoming shipment',
            'message' => 'Please contact me about an incoming shipment.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('contact_inquiries', [
            'email' => 'importer@example.com',
            'status' => 'NEW',
        ]);
    }
}
