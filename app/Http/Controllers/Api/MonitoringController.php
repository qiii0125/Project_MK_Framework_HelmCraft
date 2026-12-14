<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TelemetryService;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function __construct(private readonly TelemetryService $telemetry)
    {
    }

    public function metrics(Request $request)
    {
        $window = $request->query('window', 'all');

        return response()->json($this->telemetry->getMetrics($window), 200);
    }

    public function logs(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        $logs = $this->telemetry->getLogs([
            'only_errors'  => $request->query('only_errors'),
            'status_group' => $request->query('status_group'),
            'search'       => $request->query('search'),
        ], $perPage);

        return response()->json([
            'status' => 'success',
            'data'   => $logs,
        ], 200);
    }

    public function clear()
    {
        $this->telemetry->clearLogs();

        return response()->json([
            'status'  => 'success',
            'message' => 'Seluruh log monitoring berhasil dibersihkan.',
        ], 200);
    }
}
