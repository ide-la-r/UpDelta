<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DispatchDueMonitorsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_command_dispatches_only_active_monitors_that_are_due(): void
    {
        Carbon::setTestNow('2026-12-27 12:00:00');
        Queue::fake();

        $neverChecked = Monitor::factory()->create([
            'name' => 'never checked',
            'interval_minutes' => 5,
            'last_checked_at' => null,
        ]);
        $due = Monitor::factory()->create([
            'name' => 'due',
            'interval_minutes' => 5,
            'last_checked_at' => now()->subMinutes(5),
        ]);
        $recent = Monitor::factory()->create([
            'name' => 'recent',
            'interval_minutes' => 5,
            'last_checked_at' => now()->subMinutes(4),
        ]);
        $inactive = Monitor::factory()->inactive()->create([
            'name' => 'inactive',
            'interval_minutes' => 5,
            'last_checked_at' => null,
        ]);

        $this->artisan('monitors:dispatch-due')
            ->expectsOutput('Dispatched 2 monitor check(s).')
            ->assertSuccessful();

        Queue::assertPushed(CheckMonitorJob::class, 2);
        Queue::assertPushed(
            CheckMonitorJob::class,
            fn (CheckMonitorJob $job) => $job->monitor->is($neverChecked),
        );
        Queue::assertPushed(
            CheckMonitorJob::class,
            fn (CheckMonitorJob $job) => $job->monitor->is($due),
        );
        Queue::assertNotPushed(
            CheckMonitorJob::class,
            fn (CheckMonitorJob $job) => $job->monitor->is($recent),
        );
        Queue::assertNotPushed(
            CheckMonitorJob::class,
            fn (CheckMonitorJob $job) => $job->monitor->is($inactive),
        );
    }

    public function test_command_does_not_dispatch_the_same_monitor_twice_while_a_check_is_unique(): void
    {
        Carbon::setTestNow('2026-12-27 12:00:00');
        Queue::fake();

        $monitor = Monitor::factory()->create([
            'last_checked_at' => null,
        ]);

        $this->artisan('monitors:dispatch-due')->assertSuccessful();
        $this->artisan('monitors:dispatch-due')->assertSuccessful();

        Queue::assertPushed(CheckMonitorJob::class, 1);
        Queue::assertPushed(
            CheckMonitorJob::class,
            fn (CheckMonitorJob $job) => $job->monitor->is($monitor),
        );
    }

    public function test_scheduler_registers_the_dispatch_command_every_minute(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('monitors:dispatch-due')
            ->assertSuccessful();
    }
}
