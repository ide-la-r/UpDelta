<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Services\MonitorChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitorCheckerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_first_successful_check_stores_up_latency_hash_and_unchanged_content(): void
    {
        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
            'method' => 'GET',
            'timeout_seconds' => 10,
            'expected_status' => 200,
        ]);

        Http::fake([
            'https://example.com/health' => Http::response('{"status":"ok"}', 200),
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $expectedHash = hash('sha256', '{"status":"ok"}');

        $this->assertTrue($result->is_up);
        $this->assertSame(200, $result->status_code);
        $this->assertIsInt($result->response_time_ms);
        $this->assertGreaterThanOrEqual(0, $result->response_time_ms);
        $this->assertSame($expectedHash, $result->content_hash);
        $this->assertFalse($result->content_changed);
        $this->assertNull($result->error_message);

        $monitor->refresh();
        $this->assertNotNull($monitor->last_checked_at);
        $this->assertSame($expectedHash, $monitor->last_content_hash);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://example.com/health'
                && $request->method() === 'GET';
        });
    }

    public function test_second_check_with_the_same_content_is_not_marked_as_changed(): void
    {
        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
        ]);

        Http::fake([
            'https://example.com/health' => Http::response('same-body', 200),
        ]);

        $checker = app(MonitorChecker::class);
        $checker->check($monitor);
        $second = $checker->check($monitor->fresh());

        $this->assertFalse($second->content_changed);
        $this->assertSame(hash('sha256', 'same-body'), $second->content_hash);
        $this->assertSame(hash('sha256', 'same-body'), $monitor->fresh()->last_content_hash);
        $this->assertSame(2, $monitor->checkResults()->count());
    }

    public function test_check_with_different_content_marks_change_and_updates_hash(): void
    {
        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
        ]);

        Http::fake([
            'https://example.com/health' => Http::sequence()
                ->push('version-1', 200)
                ->push('version-2', 200),
        ]);

        $checker = app(MonitorChecker::class);
        $checker->check($monitor);
        $changed = $checker->check($monitor->fresh());

        $newHash = hash('sha256', 'version-2');

        $this->assertTrue($changed->content_changed);
        $this->assertSame($newHash, $changed->content_hash);
        $this->assertSame($newHash, $monitor->fresh()->last_content_hash);
    }

    public function test_unexpected_status_marks_monitor_down_and_stores_error_message(): void
    {
        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
            'expected_status' => 200,
        ]);

        Http::fake([
            'https://example.com/health' => Http::response('error', 500),
        ]);

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertFalse($result->is_up);
        $this->assertSame(500, $result->status_code);
        $this->assertNotNull($result->error_message);
        $this->assertStringContainsString('500', $result->error_message);
        $this->assertSame(hash('sha256', 'error'), $result->content_hash);
    }

    public function test_connection_timeout_marks_monitor_down_without_crashing(): void
    {
        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
            'last_content_hash' => hash('sha256', 'previous'),
        ]);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $result = app(MonitorChecker::class)->check($monitor);

        $this->assertFalse($result->is_up);
        $this->assertNull($result->status_code);
        $this->assertNull($result->content_hash);
        $this->assertFalse($result->content_changed);
        $this->assertSame('Connection timed out', $result->error_message);

        $monitor->refresh();
        $this->assertNotNull($monitor->last_checked_at);
        $this->assertSame(hash('sha256', 'previous'), $monitor->last_content_hash);
    }

    public function test_checker_honors_the_configured_http_method(): void
    {
        $monitor = Monitor::factory()->create([
            'url' => 'https://example.com/health',
            'method' => 'POST',
        ]);

        Http::fake([
            'https://example.com/health' => Http::response('created', 200),
        ]);

        app(MonitorChecker::class)->check($monitor);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST';
        });
    }
}
