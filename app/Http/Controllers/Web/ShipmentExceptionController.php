<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\StoreShipmentExceptionRequest;
use App\Http\Requests\Exception\UpdateShipmentExceptionStatusRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShipmentExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptionService)
    {
    }

    public function all(Request $request): View
    {
        $this->authorize('viewAny', ShipmentException::class);

        $filters = $request->only(['search', 'status', 'severity']);
        $perPage = (int) config('cargotrace.pagination.per_page', 15);

        $exceptions = $this->exceptionService->listVisible(
            $request->user(),
            $filters,
            $perPage
        );

        return view('exceptions.global', [
            'exceptions' => $exceptions,
            'filters' => $filters,
            'statuses' => ExceptionStatus::cases(),
            'severities' => Severity::cases(),
        ]);
    }

    public function index(Request $request, int $shipmentId): View
    {
        $shipment = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'exceptions.creator'])
            ->findOrFail($shipmentId);

        $this->authorize('view', $shipment);

        return view('exceptions.index', [
            'shipment' => $shipment,
            'statuses' => ExceptionStatus::cases(),
        ]);
    }

    public function store(StoreShipmentExceptionRequest $request, int $shipmentId): RedirectResponse
    {
        $shipment = Shipment::query()
            ->visibleTo($request->user())
            ->findOrFail($shipmentId);

        $this->authorize('create', ShipmentException::class);

        $this->exceptionService->createException(
            $shipment,
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('shipments.exceptions.index', $shipment->id)
            ->with('success', 'Shipment exception recorded successfully.');
    }

    public function update(
        UpdateShipmentExceptionStatusRequest $request,
        int $exceptionId
    ): RedirectResponse {
        $exception = ShipmentException::with('shipment')->findOrFail($exceptionId);

        $this->authorize('update', $exception);

        $status = ExceptionStatus::from($request->validated('status'));

        try {
            $this->exceptionService->transitionStatus(
                $exception,
                $status,
                $request->user()
            );
        } catch (DomainException $e) {
            throw ValidationException::withMessages([
                'status' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('shipments.exceptions.index', $exception->shipment_id)
            ->with('success', 'Exception status updated successfully.');
    }
}
