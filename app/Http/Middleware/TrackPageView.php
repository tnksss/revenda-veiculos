<?php

namespace App\Http\Middleware;

use App\Services\AnalyticsTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackPageView
{
    public function __construct(
        private readonly AnalyticsTracker $tracker
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Registra apenas requisições GET com resposta HTML 200 na vitrine pública
        if (
            $request->isMethod('GET') &&
            ! $request->expectsJson() &&
            $response->getStatusCode() === 200
        ) {
            $vehicle = $request->route('vehicle');
            $vehicleId = is_object($vehicle) && isset($vehicle->id) ? (int) $vehicle->id : null;
            $eventType = $vehicleId !== null ? 'vehicle_view' : 'page_view';

            $this->tracker->track($request, $eventType, $vehicleId);
        }

        return $response;
    }
}
