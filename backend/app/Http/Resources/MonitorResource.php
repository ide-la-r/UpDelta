<?php

namespace App\Http\Resources;

use App\Models\Monitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Monitor
 */
class MonitorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $latest = $this->latestCheckResult;
        $lastChange = $this->latestContentChange;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'method' => $this->method,
            'interval_minutes' => $this->interval_minutes,
            'timeout_seconds' => $this->timeout_seconds,
            'expected_status' => $this->expected_status,
            'is_active' => $this->is_active,
            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'last_is_up' => $latest?->is_up,
            'last_latency_ms' => $latest?->response_time_ms,
            'last_detected_change' => $lastChange === null ? null : [
                'id' => $lastChange->id,
                'checked_at' => $lastChange->checked_at?->toIso8601String(),
                'content_hash' => $lastChange->content_hash,
            ],
            'uptime_percent_24h' => $this->uptimePercent24h(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    private function uptimePercent24h(): ?float
    {
        $total = (int) $this->checks_last_24h_count;

        if ($total === 0) {
            return null;
        }

        return round(((int) $this->up_checks_last_24h_count / $total) * 100, 2);
    }
}
