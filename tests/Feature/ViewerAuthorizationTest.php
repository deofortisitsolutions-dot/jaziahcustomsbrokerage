<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewerAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_cannot_open_create_shipment_form(): void
    {
        $u = User::factory()->create(['role' => 'viewer']);
        $this->actingAs($u)->get(route('shipments.create'))->assertForbidden();
    }
}
