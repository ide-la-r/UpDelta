<?php

namespace Tests\Feature;

use App\Models\CheckResult;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_factory_creates_a_persisted_monitor(): void
    {
        $monitor = Monitor::factory()->create();

        $this->assertDatabaseHas('monitors', [
            'id' => $monitor->id,
            'name' => $monitor->name,
            'url' => $monitor->url,
            'method' => 'GET',
        ]);
        $this->assertTrue($monitor->is_active);
        $this->assertSame(5, $monitor->interval_minutes);
        $this->assertSame(10, $monitor->timeout_seconds);
        $this->assertSame(200, $monitor->expected_status);
    }

    public function test_check_result_factory_creates_a_related_result(): void
    {
        $result = CheckResult::factory()->create();

        $this->assertDatabaseHas('check_results', [
            'id' => $result->id,
            'monitor_id' => $result->monitor_id,
            'is_up' => true,
        ]);
        $this->assertInstanceOf(Monitor::class, $result->monitor);
    }

    public function test_monitor_has_many_check_results(): void
    {
        $monitor = Monitor::factory()
            ->has(CheckResult::factory()->count(3), 'checkResults')
            ->create();

        $this->assertCount(3, $monitor->checkResults);
        $this->assertTrue(
            $monitor->checkResults->every(
                fn (CheckResult $result) => $result->monitor_id === $monitor->id
            )
        );
    }

    public function test_check_result_belongs_to_monitor(): void
    {
        $monitor = Monitor::factory()->create();
        $result = CheckResult::factory()->for($monitor)->create();

        $this->assertTrue($result->monitor->is($monitor));
        $this->assertTrue($monitor->checkResults()->whereKey($result->id)->exists());
    }

    public function test_eloquent_casts_boolean_integer_and_datetime_attributes(): void
    {
        $monitor = Monitor::factory()->create([
            'last_checked_at' => now(),
        ]);
        $result = CheckResult::factory()->for($monitor)->create();

        $monitor->refresh();
        $result->refresh();

        $this->assertIsBool($monitor->is_active);
        $this->assertIsInt($monitor->interval_minutes);
        $this->assertIsInt($monitor->timeout_seconds);
        $this->assertIsInt($monitor->expected_status);
        $this->assertNotNull($monitor->last_checked_at);
        $this->assertTrue($monitor->last_checked_at instanceof \DateTimeInterface);

        $this->assertIsBool($result->is_up);
        $this->assertIsBool($result->content_changed);
        $this->assertIsInt($result->status_code);
        $this->assertIsInt($result->response_time_ms);
        $this->assertTrue($result->checked_at instanceof \DateTimeInterface);
    }

    public function test_eloquent_delete_cascades_check_results(): void
    {
        $monitor = Monitor::factory()->create();
        $result = CheckResult::factory()->for($monitor)->create();

        $monitor->delete();

        $this->assertDatabaseMissing('monitors', ['id' => $monitor->id]);
        $this->assertDatabaseMissing('check_results', ['id' => $result->id]);
    }
}
