<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Shipment::class);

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
            15
        );

        return view('shipments.index', compact('shipments', 'filters'));
    }

    public function create()
    {
        $this->authorize('create', Shipment::class);

        $shipment = null;
        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.form', compact('shipment', 'customers', 'carriers', 'locations'));
    }

    public function store(StoreShipmentRequest $request)
    {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->create(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('shipments.show', $shipment->id)
            ->with('success', 'Shipment created successfully.');
    }

    public function show(Request $request, int $id)
{
    $shipment = $this->shipmentService->findVisible(
        $request->user(),
        $id
    );

    $this->authorize('view', $shipment);

    $locations = Location::orderBy('name')->get();

    return view('shipments.show', compact('shipment', 'locations'));
}

    public function edit(Request $request, int $id)
    {
        $shipment = $this->shipmentService->findVisible($request->user(), $id);

        $this->authorize('update', $shipment);

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.form', compact('shipment', 'customers', 'carriers', 'locations'));
    }

    public function update(UpdateShipmentRequest $request, int $id)
    {
        $shipment = $this->shipmentService->findVisible($request->user(), $id);

        $this->authorize('update', $shipment);

        $shipment = $this->shipmentService->update($shipment, $request->validated());

        return redirect()
            ->route('shipments.show', $shipment->id)
            ->with('success', 'Shipment updated successfully.');
    }

    public function destroy(Request $request, int $id)
    {
        $shipment = $this->shipmentService->findVisible($request->user(), $id);

        $this->authorize('delete', $shipment);

        $this->shipmentService->delete($shipment);

        return redirect()
            ->route('shipments.index')
            ->with('success', 'Shipment deleted successfully.');
    }
}
