<?php

namespace App\Http\Resources;

use App\Models\CheckResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CheckResult
 */
class CheckResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'monitor_id' => $this->monitor_id,
            'status_code' => $this->status_code,
            'response_time_ms' => $this->response_time_ms,
            'is_up' => $this->is_up,
            'content_hash' => $this->content_hash,
            'content_changed' => $this->content_changed,
            'error_message' => $this->error_message,
            'checked_at' => $this->checked_at?->toIso8601String(),
        ];
    }
}
