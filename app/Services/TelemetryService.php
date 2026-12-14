<?php

namespace App\Services;

use App\Models\ApiLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TelemetryService
{
    public const MAX_RPM_CAPACITY = 60;
    private const PERCENTILE_SAMPLE_LIMIT = 2000;

    public function resolveWindowStart(?string $window): ?Carbon
    {
        return match ($window) {
            '15m' => now()->subMinutes(15),
            '1h'  => now()->subHour(),
            '24h' => now()->subDay(),
            default => null,
        };
    }

    public function normalizeWindow(?string $window): string
    {
        return in_array($window, ['15m', '1h', '24h', 'all'], true) ? $window : 'all';
    }

    public function getMetrics(?string $window = 'all'): array
    {
        $normalizedWindow = $this->normalizeWindow($window);
        $since = $this->resolveWindowStart($normalizedWindow);

        $aggregate = $this->scopedQuery($since)
            ->selectRaw('
                COUNT(*) as total_requests,
                COALESCE(AVG(latency_ms), 0) as avg_latency_ms,
                COALESCE(MIN(latency_ms), 0) as min_latency_ms,
                COALESCE(MAX(latency_ms), 0) as max_latency_ms,
                COALESCE(SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END), 0) as total_errors,
                COALESCE(SUM(CASE WHEN status_code BETWEEN 400 AND 499 THEN 1 ELSE 0 END), 0) as client_4xx,
                COALESCE(SUM(CASE WHEN status_code >= 500 THEN 1 ELSE 0 END), 0) as server_5xx,
                COALESCE(AVG(memory_mb), 0) as avg_memory_mb,
                COALESCE(MAX(memory_mb), 0) as peak_memory_mb,
                COALESCE(AVG(memory_percent), 0) as avg_memory_pct
            ')
            ->first();

        $totalRequests = (int) ($aggregate->total_requests ?? 0);
        $rpm = ApiLog::where('created_at', '>=', now()->subMinute())->count();

        $avgLatency = round((float) ($aggregate->avg_latency_ms ?? 0), 2);
        $minLatency = round((float) ($aggregate->min_latency_ms ?? 0), 2);
        $maxLatency = round((float) ($aggregate->max_latency_ms ?? 0), 2);

        // Bound in-memory percentile sampling so large tables cannot exhaust PHP RAM.
        $recentLatencies = $this->scopedQuery($since)
            ->orderByDesc('id')
            ->limit(self::PERCENTILE_SAMPLE_LIMIT)
            ->pluck('latency_ms')
            ->map(static fn ($v) => (float) $v)
            ->all();
        sort($recentLatencies, SORT_NUMERIC);

        $p50Latency = $this->calculatePercentile($recentLatencies, 0.50);
        $p95Latency = $this->calculatePercentile($recentLatencies, 0.95);
        $p99Latency = $this->calculatePercentile($recentLatencies, 0.99);

        $topEndpoints = $this->scopedQuery($since)
            ->select(
                'method',
                'endpoint',
                DB::raw('COUNT(*) as hits'),
                DB::raw('ROUND(AVG(latency_ms), 2) as avg_latency_ms'),
                DB::raw('SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as error_count')
            )
            ->groupBy('method', 'endpoint')
            ->orderByDesc('hits')
            ->limit(10)
            ->get();

        $recentTimeline = $this->scopedQuery($since)
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'method', 'endpoint', 'status_code', 'latency_ms', 'memory_mb', 'is_error', 'created_at'])
            ->reverse()
            ->values();

        $totalErrors = (int) ($aggregate->total_errors ?? 0);
        $error4xx = (int) ($aggregate->client_4xx ?? 0);
        $error5xx = (int) ($aggregate->server_5xx ?? 0);
        $errorRate = $totalRequests > 0 ? round(($totalErrors / $totalRequests) * 100, 2) : 0.0;

        $avgMemoryMb = round((float) ($aggregate->avg_memory_mb ?? 0), 2);
        $peakMemoryMb = round((float) ($aggregate->peak_memory_mb ?? 0), 2);
        $avgMemoryPercent = round((float) ($aggregate->avg_memory_pct ?? 0), 2);
        $trafficSaturationPercent = min(100.0, round(($rpm / self::MAX_RPM_CAPACITY) * 100, 2));

        $healthStatus = $this->evaluateHealthStatus($errorRate, $trafficSaturationPercent, $avgLatency);

        return [
            'status'        => 'success',
            'window'        => $normalizedWindow,
            'storage_driver'=> (string) config('database.default'),
            'health_status' => $healthStatus,
            'signals'       => [
                'latency' => [
                    'avg_ms' => $avgLatency,
                    'min_ms' => $minLatency,
                    'max_ms' => $maxLatency,
                    'p50_ms' => $p50Latency,
                    'p95_ms' => $p95Latency,
                    'p99_ms' => $p99Latency,
                ],
                'traffic' => [
                    'total_requests'      => $totalRequests,
                    'requests_per_minute' => $rpm,
                    'by_endpoint'         => $topEndpoints,
                ],
                'errors' => [
                    'total_errors'   => $totalErrors,
                    'client_4xx'     => $error4xx,
                    'server_5xx'     => $error5xx,
                    'error_rate_pct' => $errorRate,
                ],
                'saturation' => [
                    'avg_memory_mb'      => $avgMemoryMb,
                    'peak_memory_mb'     => $peakMemoryMb,
                    'avg_memory_pct'     => $avgMemoryPercent,
                    'rpm_capacity_limit' => self::MAX_RPM_CAPACITY,
                    'traffic_load_pct'   => $trafficSaturationPercent,
                ],
            ],
            'timeline' => $recentTimeline,
        ];
    }

    public function getLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));
        $query = ApiLog::query()->orderByDesc('id');

        if (!empty($filters['only_errors']) && (string) $filters['only_errors'] === '1') {
            $query->where('is_error', true);
        }

        if (!empty($filters['status_group'])) {
            match ($filters['status_group']) {
                '2xx' => $query->whereBetween('status_code', [200, 299]),
                '4xx' => $query->whereBetween('status_code', [400, 499]),
                '5xx' => $query->where('status_code', '>=', 500),
                default => null,
            };
        }

        if (!empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($term) {
                $q->where('endpoint', 'LIKE', "%{$term}%")
                    ->orWhere('method', 'LIKE', "%{$term}%")
                    ->orWhere('error_message', 'LIKE', "%{$term}%");
            });
        }

        return $query->paginate($perPage);
    }

    public function clearLogs(): void
    {
        ApiLog::truncate();
        $logFile = storage_path('logs/api_monitoring.log');
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
        }
    }

    /**
     * Nearest-rank percentile on a pre-sorted numeric array.
     *
     * @param  list<float|int>  $sortedValues
     */
    public function calculatePercentile(array $sortedValues, float $percentile): float
    {
        $count = count($sortedValues);
        if ($count === 0) {
            return 0.0;
        }

        $clamped = max(0.0, min(1.0, $percentile));
        $index = max(0, (int) ceil($count * $clamped) - 1);

        return round((float) $sortedValues[$index], 2);
    }

    public function evaluateHealthStatus(float $errorRate, float $trafficSaturationPercent, float $avgLatencyMs): string
    {
        if ($errorRate >= 20.0 || $trafficSaturationPercent >= 80.0 || $avgLatencyMs >= 1000.0) {
            return 'CRITICAL';
        }

        if ($errorRate >= 5.0 || $trafficSaturationPercent >= 50.0 || $avgLatencyMs >= 300.0) {
            return 'WARNING';
        }

        return 'HEALTHY';
    }

    private function scopedQuery(?Carbon $since): Builder
    {
        $query = ApiLog::query();
        if ($since !== null) {
            $query->where('created_at', '>=', $since);
        }

        return $query;
    }
}
