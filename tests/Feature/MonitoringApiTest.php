<?php

namespace Tests\Feature;

use App\Models\ApiLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MonitoringApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_records_api_requests_and_sets_telemetry_headers(): void
    {
        $response = $this->getJson('/api/pesanan');

        $response->assertStatus(200);
        $this->assertNotNull($response->headers->get('X-Response-Time-Ms'));
        $this->assertNotNull($response->headers->get('X-Memory-Usage-Mb'));

        $this->assertDatabaseHas('api_logs', [
            'method'      => 'GET',
            'endpoint'    => '/api/pesanan',
            'status_code' => 200,
            'is_error'    => false,
        ]);
    }

    public function test_metrics_endpoint_reports_four_golden_signals_and_ignores_self(): void
    {
        $this->getJson('/api/pesanan')->assertStatus(200);
        $this->getJson('/api/pesanan/999999')->assertStatus(404);

        $metrics = $this->getJson('/api/monitoring/metrics?window=1h');

        $metrics->assertStatus(200)
            ->assertJsonPath('window', '1h')
            ->assertJsonPath('signals.traffic.total_requests', 2)
            ->assertJsonPath('signals.errors.total_errors', 1)
            ->assertJsonPath('signals.errors.client_4xx', 1)
            ->assertJsonPath('signals.errors.error_rate_pct', 50)
            ->assertJsonPath('health_status', 'CRITICAL')
            ->assertJsonStructure([
                'signals' => [
                    'latency' => ['avg_ms', 'min_ms', 'max_ms', 'p50_ms', 'p95_ms', 'p99_ms'],
                ],
            ]);

        // Self-calls to /api/monitoring/* must not be recorded in api_logs.
        $this->assertSame(2, ApiLog::count());
    }

    public function test_metrics_window_filters_out_stale_logs(): void
    {
        $old = ApiLog::create([
            'method'         => 'GET',
            'endpoint'       => '/api/pesanan',
            'status_code'    => 200,
            'latency_ms'     => 10.0,
            'memory_mb'      => 12.0,
            'memory_percent' => 2.0,
            'is_error'       => false,
        ]);
        ApiLog::where('id', $old->id)->update(['created_at' => now()->subHours(3)]);

        $this->getJson('/api/pesanan')->assertStatus(200);

        $this->getJson('/api/monitoring/metrics?window=15m')
            ->assertStatus(200)
            ->assertJsonPath('signals.traffic.total_requests', 1);

        $this->getJson('/api/monitoring/metrics?window=all')
            ->assertStatus(200)
            ->assertJsonPath('signals.traffic.total_requests', 2);
    }

    public function test_logs_support_status_group_search_and_require_auth_to_clear(): void
    {
        $this->getJson('/api/pesanan')->assertStatus(200);
        $this->getJson('/api/pesanan/999999')->assertStatus(404);

        $this->getJson('/api/monitoring/logs?status_group=4xx')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.data');

        $this->getJson('/api/monitoring/logs?search=999999')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.data');

        // Unauthenticated API callers cannot clear monitoring logs.
        $this->deleteJson('/api/monitoring/logs')->assertStatus(401);
        $this->assertSame(2, ApiLog::count());

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson('/api/monitoring/logs')->assertStatus(200);
        $this->assertSame(0, ApiLog::count());
    }

    public function test_monitoring_view_uses_safe_dom_rendering_against_xss_payloads(): void
    {
        $this->getJson('/api/pesanan/not-a-number-xss-probe')->assertStatus(404);

        $page = $this->get('/monitoring');
        $page->assertStatus(200);
        $this->assertStringNotContainsString('innerHTML', $page->getContent());
    }
}
