<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\CarrierService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    public function __construct(
        protected CarrierService $carrierService
    ) {}

    /**
     * GET /api/carriers
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Carrier::class);

        $perPage = min(
            max($request->integer('per_page', 15), 1),
            100
        );

        $carriers = $this->carrierService->list($perPage);

        return CarrierResource::collection($carriers);
    }

    /**
     * POST /api/carriers
     */
    public function store(
    StoreCarrierRequest $request
): JsonResponse {
        $this->authorize('create', Carrier::class);

        $carrier = $this->carrierService->create(
            $request->validated()
        );

        return (new CarrierResource($carrier))
            ->additional([
                'message' => 'Carrier created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }
}
