<?php

namespace Tests\Unit;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use App\Services\MonitorChecker;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CheckMonitorJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_is_queued_unique_and_has_sensible_retry_limits(): void
    {
        $monitor = Monitor::factory()->create();
        $job = new CheckMonitorJob($monitor);

        $this->assertInstanceOf(ShouldQueue::class, $job);
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame(3, $job->tries);
        $this->assertSame(60, $job->timeout);
        $this->assertSame((string) $monitor->id, $job->uniqueId());
    }

    public function test_job_delegates_the_check_to_the_monitor_checker(): void
    {
        $monitor = Monitor::factory()->create();
        $checker = Mockery::mock(MonitorChecker::class);
        $checker->shouldReceive('check')
            ->once()
            ->with(Mockery::on(fn (Monitor $given) => $given->is($monitor)));

        (new CheckMonitorJob($monitor))->handle($checker);
    }
}
