<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackEventController extends Controller
{
    public function __invoke(Request $request, AnalyticsTracker $tracker): JsonResponse
    {
        $validated = $request->validate([
            'event_type' => ['required', 'string', 'in:whatsapp_click,phone_click,share_click'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'path' => ['nullable', 'string', 'max:255'],
        ]);

        $tracker->track(
            request: $request,
            eventType: $validated['event_type'],
            vehicleId: $validated['vehicle_id'] ?? null,
            customPath: $validated['path'] ?? null,
        );

        return response()->json(['ok' => true], 202);
    }
}
