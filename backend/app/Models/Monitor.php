<?php

namespace App\Models;

use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
