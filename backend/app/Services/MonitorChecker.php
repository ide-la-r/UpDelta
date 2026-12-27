<?php

namespace App\Services;

use App\Models\CheckResult;
use App\Models\Monitor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class MonitorChecker
{
    /**
     * Perform one HTTP check, persist the result, and update the monitor summary.
     */
    public function check(Monitor $monitor): CheckResult
    {
        $checkedAt = now();
        $startedAt = hrtime(true);

        try {
            $response = Http::timeout($monitor->timeout_seconds)
                ->send(strtoupper($monitor->method), $monitor->url);

            $responseTimeMs = $this->elapsedMilliseconds($startedAt);

            return $this->storeHttpResult($monitor, $response, $responseTimeMs, $checkedAt);
        } catch (ConnectionException $exception) {
            return $this->storeFailure(
                $monitor,
                $this->elapsedMilliseconds($startedAt),
                $checkedAt,
                $this->cleanErrorMessage($exception),
            );
        } catch (Throwable $exception) {
            return $this->storeFailure(
                $monitor,
                $this->elapsedMilliseconds($startedAt),
                $checkedAt,
                $this->cleanErrorMessage($exception),
            );
        }
    }

    private function storeHttpResult(
        Monitor $monitor,
        Response $response,
        int $responseTimeMs,
        mixed $checkedAt,
    ): CheckResult {
        $statusCode = $response->status();
        $contentHash = hash('sha256', $response->body());
        $isUp = $statusCode === $monitor->expected_status;
        $contentChanged = $this->contentHasChanged($monitor, $contentHash);
        $errorMessage = $isUp
            ? null
            : sprintf('Unexpected HTTP status %d (expected %d)', $statusCode, $monitor->expected_status);

        return $this->persist(
            $monitor,
            [
                'status_code' => $statusCode,
                'response_time_ms' => $responseTimeMs,
                'is_up' => $isUp,
                'content_hash' => $contentHash,
                'content_changed' => $contentChanged,
                'error_message' => $errorMessage,
                'checked_at' => $checkedAt,
            ],
            $contentHash,
            $checkedAt,
        );
    }

    private function storeFailure(
        Monitor $monitor,
        int $responseTimeMs,
        mixed $checkedAt,
        string $errorMessage,
    ): CheckResult {
        return $this->persist(
            $monitor,
            [
                'status_code' => null,
                'response_time_ms' => $responseTimeMs,
                'is_up' => false,
                'content_hash' => null,
                'content_changed' => false,
                'error_message' => $errorMessage,
                'checked_at' => $checkedAt,
            ],
            null,
            $checkedAt,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persist(
        Monitor $monitor,
        array $attributes,
        ?string $contentHash,
        mixed $checkedAt,
    ): CheckResult {
        return DB::transaction(function () use ($monitor, $attributes, $contentHash, $checkedAt) {
            $result = $monitor->checkResults()->create($attributes);

            $monitor->forceFill([
                'last_checked_at' => $checkedAt,
                'last_content_hash' => $contentHash ?? $monitor->last_content_hash,
            ])->save();

            return $result;
        });
    }

    private function contentHasChanged(Monitor $monitor, string $contentHash): bool
    {
        if ($monitor->last_content_hash === null) {
            return false;
        }

        return $monitor->last_content_hash !== $contentHash;
    }

    private function elapsedMilliseconds(int $startedAt): int
    {
        return (int) max(0, round((hrtime(true) - $startedAt) / 1_000_000));
    }

    private function cleanErrorMessage(Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        if ($message === '') {
            $message = class_basename($exception);
        }

        $message = preg_replace('/\s+/', ' ', $message) ?? $message;

        return mb_substr($message, 0, 500);
    }
}
