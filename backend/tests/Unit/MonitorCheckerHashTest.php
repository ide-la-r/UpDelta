<?php

namespace Tests\Unit;

use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonitorCheckerHashTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_sha256_changes_only_when_the_response_body_changes(): void
    {
        $first = hash('sha256', '{"status":"ok"}');
        $same = hash('sha256', '{"status":"ok"}');
        $changed = hash('sha256', '{"status":"degraded"}');

        $this->assertSame(64, strlen($first));
        $this->assertSame($first, $same);
        $this->assertNotSame($first, $changed);
    }

    public function test_monitor_is_due_when_never_checked_or_interval_elapsed(): void
    {
        Carbon::setTestNow('2026-12-27 12:00:00');

        $neverChecked = Monitor::factory()->make([
            'is_active' => true,
            'interval_minutes' => 5,
            'last_checked_at' => null,
        ]);
        $due = Monitor::factory()->make([
            'is_active' => true,
            'interval_minutes' => 5,
            'last_checked_at' => now()->subMinutes(5),
        ]);
        $recent = Monitor::factory()->make([
            'is_active' => true,
            'interval_minutes' => 5,
            'last_checked_at' => now()->subMinutes(4),
        ]);
        $inactive = Monitor::factory()->make([
            'is_active' => false,
            'interval_minutes' => 5,
            'last_checked_at' => null,
        ]);

        $this->assertTrue($neverChecked->isDue());
        $this->assertTrue($due->isDue());
        $this->assertFalse($recent->isDue());
        $this->assertFalse($inactive->isDue());
    }
}
