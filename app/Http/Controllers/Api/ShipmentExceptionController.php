<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExceptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\StoreShipmentExceptionRequest;
use App\Http\Requests\Exception\UpdateShipmentExceptionStatusRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptionService)
    {
    }

    public function index(Request $request, int $shipmentId): JsonResponse
    {
        $shipment = Shipment::query()
            ->visibleTo($request->user())
            ->with('exceptions.creator')
            ->findOrFail($shipmentId);

        $this->authorize('view', $shipment);

        return response()->json([
            'data' => $shipment->exceptions->map(fn (ShipmentException $exception) => $this->serialize($exception)),
        ]);
    }

    public function store(StoreShipmentExceptionRequest $request, int $shipmentId): JsonResponse
    {
        $shipment = Shipment::query()
            ->visibleTo($request->user())
            ->findOrFail($shipmentId);

        $this->authorize('create', ShipmentException::class);

        $exception = $this->exceptionService->createException(
            $shipment,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Shipment exception created successfully.',
            'data' => $this->serialize($exception),
        ], 201);
    }

    public function update(
        UpdateShipmentExceptionStatusRequest $request,
        int $exceptionId
    ): JsonResponse {
        $exception = ShipmentException::with('shipment')->findOrFail($exceptionId);

        $this->authorize('update', $exception);

        $exception = $this->exceptionService->transitionStatus(
            $exception,
            ExceptionStatus::from($request->validated('status')),
            $request->user()
        );

        return response()->json([
            'message' => 'Shipment exception status updated successfully.',
            'data' => $this->serialize($exception),
        ]);
    }

    private function serialize(ShipmentException $exception): array
    {
        return [
            'id' => $exception->id,
            'shipment_id' => $exception->shipment_id,
            'type' => $exception->type?->value,
            'severity' => $exception->severity?->value,
            'status' => $exception->status?->value,
            'description' => $exception->description,
            'detected_at' => $exception->detected_at?->toISOString(),
            'resolved_at' => $exception->resolved_at?->toISOString(),
            'created_by' => $exception->created_by,
        ];
    }
}
