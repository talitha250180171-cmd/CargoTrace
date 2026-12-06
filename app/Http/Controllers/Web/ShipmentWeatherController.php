<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentWeatherController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected WeatherService $weatherService
    ) {}

    /**
     * GET /shipments/{id}/weather
     *
     * Weather at the shipment's latest tracked position (falls back to the
     * origin port). Visibility rules are the same as the shipment itself:
     * customers only reach their own shipments.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $shipment = $this->shipmentService->findVisible($request->user(), $id);

        $this->authorize('view', $shipment);

        $point = $this->currentPoint($shipment);

        if ($point === null) {
            return response()->json([
                'available' => false,
                'reason' => 'no_coordinates',
                'message' => 'This shipment has no known position yet.',
                'location' => null,
            ]);
        }

        $weather = $this->weatherService->current($point['latitude'], $point['longitude']);

        return response()->json(array_merge($weather, ['location' => $point['label']]));
    }

    /**
     * @return array{latitude: float, longitude: float, label: string}|null
     */
    private function currentPoint(Shipment $shipment): ?array
    {
        $event = $shipment->trackingEvents
            ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
            ->last();

        if ($event !== null) {
            return [
                'latitude' => (float) $event->latitude,
                'longitude' => (float) $event->longitude,
                'label' => $event->location?->name ?? 'Last tracked position',
            ];
        }

        $origin = $shipment->origin;

        if ($origin !== null && $origin->latitude !== null && $origin->longitude !== null) {
            return [
                'latitude' => (float) $origin->latitude,
                'longitude' => (float) $origin->longitude,
                'label' => $origin->name . ' (origin)',
            ];
        }

        return null;
    }
}
