<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\ShipmentService;
use App\Services\TrackingService;

class TrackingController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    public function store(StoreTrackingEventRequest $request, int $id)
    {
        $shipment = $this->shipmentService->findVisible(
            $request->user(),
            $id
        );

        $this->authorize('create', TrackingEvent::class);

        $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('shipments.show', $shipment->id)
            ->with('success', 'Tracking event berhasil ditambahkan.');
    }
}
