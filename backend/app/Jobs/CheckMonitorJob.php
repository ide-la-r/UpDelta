<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Services\MonitorChecker;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckMonitorJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Retry only unexpected infrastructure failures. HTTP downs are stored by the checker.
     */
    public int $tries = 3;

    /**
     * Stay below the database queue retry_after (90s) so a slow check is not reserved twice.
     */
    public int $timeout = 60;

    /**
     * Hold the unique lock long enough for a queued check to finish or expire.
     */
    public int $uniqueFor = 120;

    public function __construct(public Monitor $monitor) {}

    public function uniqueId(): string
    {
        return (string) $this->monitor->id;
    }

    public function handle(MonitorChecker $checker): void
    {
        $checker->check($this->monitor);
    }
}
