<?php

namespace Tests\Feature;

use App\Models\CheckResult;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitorApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_lists_monitors_with_status_summary_without_n_plus_one_queries(): void
    {
        Carbon::setTestNow('2026-12-27 12:00:00');

        $monitors = Monitor::factory()->count(3)->create();

        foreach ($monitors as $index => $monitor) {
            CheckResult::factory()->for($monitor)->create([
                'is_up' => true,
                'response_time_ms' => 40 + $index,
                'content_changed' => false,
                'checked_at' => now()->subHours(2),
            ]);
            CheckResult::factory()->for($monitor)->contentChanged()->create([
                'is_up' => $index !== 2,
                'response_time_ms' => 80 + $index,
                'checked_at' => now()->subHour(),
            ]);
            CheckResult::factory()->for($monitor)->create([
                'is_up' => false,
                'checked_at' => now()->subDays(2),
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/api/monitors');

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.last_is_up', true)
            ->assertJsonPath('data.0.last_latency_ms', 80)
            ->assertJsonPath('data.0.uptime_percent_24h', 100)
            ->assertJsonPath('data.2.last_is_up', false)
            ->assertJsonPath('data.2.uptime_percent_24h', 50);

        $this->assertNotNull($response->json('data.0.last_detected_change.checked_at'));
        $this->assertLessThanOrEqual(4, $queryCount);
    }

    public function test_creates_a_monitor(): void
    {
        $response = $this->postJson('/api/monitors', [
            'name' => 'Example API',
            'url' => 'https://example.com/health',
            'method' => 'get',
            'interval_minutes' => 5,
            'timeout_seconds' => 10,
            'expected_status' => 200,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Example API')
            ->assertJsonPath('data.url', 'https://example.com/health')
            ->assertJsonPath('data.method', 'GET')
            ->assertJsonPath('data.last_is_up', null)
            ->assertJsonPath('data.uptime_percent_24h', null);

        $this->assertDatabaseHas('monitors', [
            'name' => 'Example API',
            'url' => 'https://example.com/health',
            'method' => 'GET',
        ]);
    }

    public function test_rejects_invalid_monitor_payloads_with_422(): void
    {
        $this->postJson('/api/monitors', [
            'name' => 'Bad monitor',
            'url' => 'ftp://example.com/health',
            'method' => 'TRACE',
            'interval_minutes' => 0,
            'timeout_seconds' => 0,
            'expected_status' => 99,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'url',
                'method',
                'interval_minutes',
                'timeout_seconds',
                'expected_status',
            ]);
    }

    public function test_shows_and_updates_a_monitor(): void
    {
        $monitor = Monitor::factory()->create([
            'name' => 'Old name',
            'interval_minutes' => 5,
        ]);

        $this->getJson("/api/monitors/{$monitor->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $monitor->id)
            ->assertJsonPath('data.name', 'Old name');

        $this->patchJson("/api/monitors/{$monitor->id}", [
            'name' => 'New name',
            'interval_minutes' => 15,
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.interval_minutes', 15)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('monitors', [
            'id' => $monitor->id,
            'name' => 'New name',
            'interval_minutes' => 15,
            'is_active' => false,
        ]);
    }

    public function test_deletes_a_monitor_with_204(): void
    {
        $monitor = Monitor::factory()->create();
        CheckResult::factory()->for($monitor)->create();

        $this->deleteJson("/api/monitors/{$monitor->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('monitors', ['id' => $monitor->id]);
        $this->assertDatabaseMissing('check_results', ['monitor_id' => $monitor->id]);
    }

    public function test_returns_404_when_the_monitor_does_not_exist(): void
    {
        $this->getJson('/api/monitors/999999')->assertNotFound();
        $this->patchJson('/api/monitors/999999', ['name' => 'Missing'])->assertNotFound();
        $this->deleteJson('/api/monitors/999999')->assertNotFound();
        $this->getJson('/api/monitors/999999/checks')->assertNotFound();
        $this->postJson('/api/monitors/999999/check')->assertNotFound();
    }

    public function test_returns_paginated_check_history(): void
    {
        $monitor = Monitor::factory()->create();

        CheckResult::factory()->for($monitor)->count(16)->create([
            'checked_at' => now(),
        ]);

        $this->getJson("/api/monitors/{$monitor->id}/checks")
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson("/api/monitors/{$monitor->id}/checks?page=2")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_runs_a_check_and_returns_the_result(): void
    {
        Http::preventStrayRequests();

        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
            'method' => 'GET',
            'expected_status' => 200,
        ]);

        Http::fake([
            'https://example.com/health' => Http::response('{"status":"ok"}', 200),
        ]);

        $this->postJson("/api/monitors/{$monitor->id}/check")
            ->assertCreated()
            ->assertJsonPath('data.monitor_id', $monitor->id)
            ->assertJsonPath('data.is_up', true)
            ->assertJsonPath('data.status_code', 200)
            ->assertJsonPath('data.content_changed', false);

        $this->assertDatabaseCount('check_results', 1);
        $this->assertNotNull($monitor->fresh()->last_checked_at);

        Http::assertSent(fn ($request) => $request->url() === 'https://example.com/health');
    }

    public function test_allows_cors_from_the_configured_frontend_origin(): void
    {
        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'GET',
        ])
            ->options('/api/monitors')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
