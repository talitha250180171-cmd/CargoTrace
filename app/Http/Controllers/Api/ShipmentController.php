<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * GET /api/shipments
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Shipment::class);

        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100
        );

        $filters = $request->only([
            'search',
            'status',
            'carrier_id',
            'origin_id',
            'destination_id',
            'date_from',
            'date_to',
            'is_delayed',
            'sort',
            'direction',
        ]);

        $shipments = $this->shipmentService->list(
            $request->user(),
            $filters,
            $perPage
        );

        return ShipmentResource::collection($shipments);
    }

    /**
     * POST /api/shipments
     */
    public function store(
    StoreShipmentRequest $request
): JsonResponse {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create(
            $request->validated(),
            $request->user()
        );

        return (new ShipmentResource($shipment))
            ->additional([
                'message' => 'Shipment created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/shipments/{id}
     */
    public function show(int $id): ShipmentResource
    {
        $shipment = $this->shipmentService->findVisible(
            request()->user(),
            $id
        );

        $this->authorize('view', $shipment);

        return new ShipmentResource($shipment);
    }

    /**
     * PUT/PATCH /api/shipments/{id}
     */
    public function update(
        UpdateShipmentRequest $request,
        int $id
    ): ShipmentResource {
        $shipment = $this->shipmentService->findVisible(
            $request->user(),
            $id
        );

        $this->authorize('update', $shipment);

        $shipment = $this->shipmentService->update(
            $shipment,
            $request->validated()
        );

        return (new ShipmentResource($shipment))
            ->additional([
                'message' => 'Shipment updated successfully.',
            ]);
    }

    /**
     * DELETE /api/shipments/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $shipment = $this->shipmentService->findVisible(
            request()->user(),
            $id
        );

        $this->authorize('delete', $shipment);

        $this->shipmentService->delete($shipment);

        return response()->json([
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }
}
