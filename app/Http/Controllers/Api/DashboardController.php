<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    /**
     * GET /api/dashboard/summary
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->authorize('viewAny', Shipment::class);

        $summary = $this->dashboardService->getSummary($user);

        return response()->json([
            'data' => [
                'stats' => $summary['stats'],
                'rates' => $summary['rates'],
                'charts' => $summary['charts'],
                'lists' => [
                    'recent_shipments' => ShipmentResource::collection($summary['lists']['recent_shipments'])->resolve($request),
                    'delayed_shipments' => ShipmentResource::collection($summary['lists']['delayed_shipments'])->resolve($request),
                    'open_exceptions' => $summary['lists']['open_exceptions']
                        ->map(fn (ShipmentException $exception): array => [
                            'id' => $exception->id,
                            'shipment_id' => $exception->shipment_id,
                            'shipment_number' => $exception->shipment?->shipment_number,
                            'type' => $exception->type?->value,
                            'severity' => $exception->severity?->value,
                            'status' => $exception->status?->value,
                            'description' => $exception->description,
                            'detected_at' => $exception->detected_at?->toISOString(),
                            'created_by' => $exception->created_by,
                        ])
                        ->values()
                        ->all(),
                ],
                'map_shipments' => $summary['map_shipments'],
                'scenario' => $summary['scenario'],
            ],
        ]);
    }
}
