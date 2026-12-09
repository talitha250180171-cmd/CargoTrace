<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Models\Location;
use App\Services\GeocodingService;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(
        protected LocationService $locationService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Location::class);

        $locations = $this->locationService->list(15);

        return view('locations.index', compact('locations'));
    }

    public function create()
    {
        $this->authorize('create', Location::class);

        $location = null;

        return view('locations.form', compact('location'));
    }

    public function store(StoreLocationRequest $request)
    {
        $this->authorize('create', Location::class);

        $this->locationService->create($request->validated());

        return redirect()
            ->route('locations.index')
            ->with('success', 'Location added successfully.');
    }

    public function geocode(Request $request, GeocodingService $geocoding): JsonResponse
    {
        $this->authorize('create', Location::class);

        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        return response()->json($geocoding->geocode($validated['query']));
    }

    public function edit(Location $location)
    {
        $this->authorize('update', $location);

        return view('locations.form', compact('location'));
    }

    public function update(UpdateLocationRequest $request, Location $location)
    {
        $this->authorize('update', $location);

        $this->locationService->update($location, $request->validated());

        return redirect()
            ->route('locations.index')
            ->with('success', 'Location updated successfully.');
    }

    public function destroy(Location $location)
    {
        $this->authorize('delete', $location);

        $this->locationService->delete($location);

        return redirect()
            ->route('locations.index')
            ->with('success', 'Location deleted successfully.');
    }
}
