<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApiMonitoringMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('api/*') || $request->is('api/monitoring*')) {
            return $next($request);
        }

        $startTime = microtime(true);

        /** @var Response $response */
        $response = $next($request);

        $latencyMs = round((microtime(true) - $startTime) * 1000, 2);
        $memoryMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
        $memoryLimitMb = $this->getMemoryLimitMb();
        $memoryPercent = $memoryLimitMb > 0 ? round(($memoryMb / $memoryLimitMb) * 100, 2) : 0.0;

        $statusCode = $response->getStatusCode();
        $isError = $statusCode >= 400;
        $errorMessage = null;

        if ($isError) {
            $decoded = json_decode((string) $response->getContent(), true);
            $rawMessage = is_array($decoded)
                ? ($decoded['message'] ?? $decoded['pesan'] ?? "HTTP Error {$statusCode}")
                : "HTTP Error {$statusCode}";
            $errorMessage = Str::limit(trim((string) $rawMessage), 500);
        }

        $logData = [
            'method'         => $request->method(),
            'endpoint'       => Str::limit('/' . $request->path(), 255, ''),
            'status_code'    => $statusCode,
            'latency_ms'     => $latencyMs,
            'memory_mb'      => $memoryMb,
            'memory_percent' => $memoryPercent,
            'is_error'       => $isError,
            'ip_address'     => $request->ip(),
            'user_id'        => optional($request->user())->id,
            'error_message'  => $errorMessage,
        ];

        try {
            ApiLog::create($logData);
        } catch (\Throwable) {
            // Keep API requests serving even if telemetry storage is unavailable.
        }

        Log::build([
            'driver' => 'single',
            'path'   => storage_path('logs/api_monitoring.log'),
        ])->log(
            $isError ? 'error' : 'info',
            "{$logData['method']} {$logData['endpoint']} [{$statusCode}] {$latencyMs}ms",
            $logData
        );

        $response->headers->set('X-Response-Time-Ms', (string) $latencyMs);
        $response->headers->set('X-Memory-Usage-Mb', (string) $memoryMb);

        return $response;
    }

    private function getMemoryLimitMb(): float
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '' || $limit === '-1') {
            return 512.0;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (float) $limit;

        return match ($unit) {
            'g'     => $value * 1024,
            'm'     => $value,
            'k'     => $value / 1024,
            default => $value / 1024 / 1024,
        };
    }
}
