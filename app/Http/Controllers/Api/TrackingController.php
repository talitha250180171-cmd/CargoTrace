<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    public function index(Request $request, int $id)
    {
        // findVisible returns 404 if a customer requests another customer's shipment.
        $shipment = $this->shipmentService->findVisible(
            $request->user(),
            $id
        );

        $this->authorize('viewAny', TrackingEvent::class);

        $events = $this->trackingService->listEvents($shipment);

        return TrackingEventResource::collection($events);
    }

    public function store(StoreTrackingEventRequest $request, int $id)
    {
        $shipment = $this->shipmentService->findVisible(
            $request->user(),
            $id
        );

        $this->authorize('create', TrackingEvent::class);

        $event = $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return (new TrackingEventResource($event))
            ->response()
            ->setStatusCode(201);
    }
}
