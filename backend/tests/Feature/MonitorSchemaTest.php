<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonitorSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitors_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('monitors'));
        $this->assertTrue(Schema::hasColumns('monitors', [
            'id',
            'name',
            'url',
            'method',
            'interval_minutes',
            'timeout_seconds',
            'expected_status',
            'is_active',
            'last_checked_at',
            'last_content_hash',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_check_results_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('check_results'));
        $this->assertTrue(Schema::hasColumns('check_results', [
            'id',
            'monitor_id',
            'status_code',
            'response_time_ms',
            'is_up',
            'content_hash',
            'content_changed',
            'error_message',
            'checked_at',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_monitor_columns_use_the_documented_defaults(): void
    {
        $id = DB::table('monitors')->insertGetId([
            'name' => 'Example API',
            'url' => 'https://example.com/health',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $monitor = DB::table('monitors')->where('id', $id)->first();

        $this->assertNotNull($monitor);
        $this->assertSame('GET', $monitor->method);
        $this->assertSame(5, (int) $monitor->interval_minutes);
        $this->assertSame(10, (int) $monitor->timeout_seconds);
        $this->assertSame(200, (int) $monitor->expected_status);
        $this->assertTrue((bool) $monitor->is_active);
        $this->assertNull($monitor->last_checked_at);
        $this->assertNull($monitor->last_content_hash);
    }

    public function test_check_result_content_changed_defaults_to_false(): void
    {
        $monitorId = DB::table('monitors')->insertGetId([
            'name' => 'Example API',
            'url' => 'https://example.com/health',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $id = DB::table('check_results')->insertGetId([
            'monitor_id' => $monitorId,
            'is_up' => true,
            'checked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = DB::table('check_results')->where('id', $id)->first();

        $this->assertNotNull($result);
        $this->assertFalse((bool) $result->content_changed);
        $this->assertNull($result->status_code);
        $this->assertNull($result->response_time_ms);
        $this->assertNull($result->content_hash);
        $this->assertNull($result->error_message);
    }

    public function test_production_indexes_exist(): void
    {
        $monitorIndexes = collect(DB::select(
            'select indexdef from pg_indexes where tablename = ?',
            ['monitors']
        ))->pluck('indexdef');

        $resultIndexes = collect(DB::select(
            'select indexdef from pg_indexes where tablename = ?',
            ['check_results']
        ))->pluck('indexdef');

        $this->assertTrue(
            $monitorIndexes->contains(
                fn (string $definition) => str_contains($definition, 'is_active')
                    && str_contains($definition, 'last_checked_at')
            ),
            'Expected composite index (is_active, last_checked_at) on monitors.'
        );

        $this->assertTrue(
            $resultIndexes->contains(
                fn (string $definition) => str_contains($definition, 'monitor_id')
                    && str_contains($definition, 'checked_at')
            ),
            'Expected composite index (monitor_id, checked_at) on check_results.'
        );
    }

    public function test_deleting_a_monitor_cascades_to_check_results(): void
    {
        $monitorId = DB::table('monitors')->insertGetId([
            'name' => 'Example API',
            'url' => 'https://example.com/health',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('check_results')->insert([
            'monitor_id' => $monitorId,
            'is_up' => true,
            'checked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('monitors')->where('id', $monitorId)->delete();

        $this->assertSame(0, DB::table('check_results')->count());
    }
}
