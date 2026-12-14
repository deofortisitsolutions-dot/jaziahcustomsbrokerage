<?php

namespace Tests\Feature;

use App\Models\ReleasingBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReleasingBatchViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_page_renders_inside_the_authenticated_application_shell(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = ReleasingBatch::create([
            'batch_code' => 'RB-TEST-001',
            'date_from' => '2026-08-24',
            'date_to' => '2026-08-28',
            'status' => 'OPEN',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('releasing-batches.show', $batch));

        $response->assertOk()
            ->assertSee('Manage Entries')
            ->assertSee('data-entry-filter', false)
            ->assertDontSee('@endsection');

        $html = ltrim($response->getContent());
        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertMatchesRegularExpression('/<body>\s*<div class="app">/', $html);
    }
}
