<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function __construct(
        protected LocationService $locationService
    ) {}

    /**
     * GET /api/locations
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Location::class);

        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100
        );

        $locations = $this->locationService->list($perPage);

        return LocationResource::collection($locations);
    }

    /**
     * POST /api/locations
     */
    public function store(
    StoreLocationRequest $request
): JsonResponse {
        $this->authorize('create', Location::class);

        $location = $this->locationService->create(
            $request->validated()
        );

        return (new LocationResource($location))
            ->additional([
                'message' => 'Location created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }
}
