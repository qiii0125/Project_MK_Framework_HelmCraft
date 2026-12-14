<?php

namespace Tests\Unit;

use App\Services\TelemetryService;
use PHPUnit\Framework\TestCase;

class TelemetryServiceTest extends TestCase
{
    private TelemetryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TelemetryService();
    }

    public function test_calculate_percentile_returns_zero_on_empty_input(): void
    {
        $this->assertSame(0.0, $this->service->calculatePercentile([], 0.95));
    }

    public function test_calculate_percentile_computes_p50_p95_and_p99(): void
    {
        $samples = range(1, 100);

        $this->assertSame(50.0, $this->service->calculatePercentile($samples, 0.50));
        $this->assertSame(95.0, $this->service->calculatePercentile($samples, 0.95));
        $this->assertSame(99.0, $this->service->calculatePercentile($samples, 0.99));
    }

    public function test_evaluate_health_status_respects_warning_and_critical_boundaries(): void
    {
        $this->assertSame('HEALTHY', $this->service->evaluateHealthStatus(4.99, 49.99, 299.99));

        $this->assertSame('WARNING', $this->service->evaluateHealthStatus(5.0, 10.0, 50.0));
        $this->assertSame('WARNING', $this->service->evaluateHealthStatus(0.0, 50.0, 50.0));
        $this->assertSame('WARNING', $this->service->evaluateHealthStatus(0.0, 10.0, 300.0));

        $this->assertSame('CRITICAL', $this->service->evaluateHealthStatus(20.0, 10.0, 50.0));
        $this->assertSame('CRITICAL', $this->service->evaluateHealthStatus(0.0, 80.0, 50.0));
        $this->assertSame('CRITICAL', $this->service->evaluateHealthStatus(0.0, 10.0, 1000.0));
    }

    public function test_normalize_window_defaults_unknown_values_to_all(): void
    {
        $this->assertSame('15m', $this->service->normalizeWindow('15m'));
        $this->assertSame('1h', $this->service->normalizeWindow('1h'));
        $this->assertSame('24h', $this->service->normalizeWindow('24h'));
        $this->assertSame('all', $this->service->normalizeWindow('invalid'));
        $this->assertSame('all', $this->service->normalizeWindow(null));
    }
}
