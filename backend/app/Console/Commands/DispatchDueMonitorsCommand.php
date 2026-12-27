<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('monitors:dispatch-due')]
#[Description('Dispatch a check job for every active monitor whose interval has elapsed')]
class DispatchDueMonitorsCommand extends Command
{
    public function handle(): int
    {
        $now = now();
        $dispatched = 0;

        Monitor::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('last_checked_at')
                    ->orWhereRaw(
                        "last_checked_at + (interval_minutes * INTERVAL '1 minute') <= ?",
                        [$now],
                    );
            })
            ->orderBy('id')
            ->each(function (Monitor $monitor) use (&$dispatched) {
                CheckMonitorJob::dispatch($monitor);
                $dispatched++;
            });

        $this->info("Dispatched {$dispatched} monitor check(s).");

        return self::SUCCESS;
    }
}
