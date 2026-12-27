<?php

namespace App\Models;

use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'url',
    'method',
    'interval_minutes',
    'timeout_seconds',
    'expected_status',
    'is_active',
    'last_checked_at',
    'last_content_hash',
])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    /** @var list<string> */
    public const METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'];

    public const MIN_INTERVAL_MINUTES = 1;

    public const MAX_INTERVAL_MINUTES = 1440;

    public const MIN_TIMEOUT_SECONDS = 1;

    public const MAX_TIMEOUT_SECONDS = 60;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'interval_minutes' => 'integer',
            'timeout_seconds' => 'integer',
            'expected_status' => 'integer',
            'is_active' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<CheckResult, $this>
     */
    public function checkResults(): HasMany
    {
        return $this->hasMany(CheckResult::class);
    }

    /**
     * @return HasOne<CheckResult, $this>
     */
    public function latestCheckResult(): HasOne
    {
        return $this->hasOne(CheckResult::class)->latestOfMany('checked_at');
    }

    /**
     * @return HasOne<CheckResult, $this>
     */
    public function latestContentChange(): HasOne
    {
        return $this->hasOne(CheckResult::class)->ofMany(
            ['checked_at' => 'max', 'id' => 'max'],
            function (Builder $query): void {
                $query->where('content_changed', true);
            },
        );
    }

    /**
     * Load last check, last detected change, and 24h uptime counts in a constant number of queries.
     *
     * @param  Builder<Monitor>  $query
     * @return Builder<Monitor>
     */
    public function scopeWithStatusSummary(Builder $query): Builder
    {
        $since = now()->subDay();

        return $query
            ->with(['latestCheckResult', 'latestContentChange'])
            ->withCount([
                'checkResults as checks_last_24h_count' => function (Builder $results) use ($since): void {
                    $results->where('checked_at', '>=', $since);
                },
                'checkResults as up_checks_last_24h_count' => function (Builder $results) use ($since): void {
                    $results->where('checked_at', '>=', $since)->where('is_up', true);
                },
            ]);
    }

    public function isDue(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->last_checked_at === null) {
            return true;
        }

        return $this->last_checked_at->copy()->addMinutes($this->interval_minutes)->lte(now());
    }
}
