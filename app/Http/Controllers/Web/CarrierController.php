<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Http\Requests\Carrier\UpdateCarrierRequest;
use App\Models\Carrier;
use App\Services\CarrierService;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function __construct(
        protected CarrierService $carrierService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Carrier::class);

        $carriers = $this->carrierService->list(15);

        return view('carriers.index', compact('carriers'));
    }

    public function create()
    {
        $this->authorize('create', Carrier::class);

        $carrier = null;

        return view('carriers.form', compact('carrier'));
    }

    public function store(StoreCarrierRequest $request)
    {
        $this->authorize('create', Carrier::class);

        $this->carrierService->create($request->validated());

        return redirect()
            ->route('carriers.index')
            ->with('success', 'Carrier added successfully.');
    }

    public function edit(Carrier $carrier)
    {
        $this->authorize('update', $carrier);

        return view('carriers.form', compact('carrier'));
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier)
    {
        $this->authorize('update', $carrier);

        $this->carrierService->update($carrier, $request->validated());

        return redirect()
            ->route('carriers.index')
            ->with('success', 'Carrier updated successfully.');
    }

    public function destroy(Carrier $carrier)
    {
        $this->authorize('delete', $carrier);

        $this->carrierService->delete($carrier);

        return redirect()
            ->route('carriers.index')
            ->with('success', 'Carrier deleted successfully.');
    }
}
