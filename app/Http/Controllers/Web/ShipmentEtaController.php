<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\AuditLogService;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShipmentEtaController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService,
        protected AuditLogService $auditLogs
    ) {}

    /**
     * Update the estimated arrival (ETA) and recalculate delay + severity.
     * Only users allowed to update the shipment (admin/operator) may do this.
     */
    public function update(Request $request, int $id)
    {
        // findVisible hides other customers' shipments (404).
        $shipment = $this->shipmentService->findVisible($request->user(), $id);

        // Customers are rejected here (403) by ShipmentPolicy::update.
        $this->authorize('update', $shipment);

        if ($shipment->current_status->isTerminal()) {
            return back()->withErrors([
                'estimated_arrival' => 'The shipment has a terminal status, so its estimate can no longer be changed.',
            ]);
        }

        $data = $request->validate([
            'estimated_arrival' => [
                'required',
                'date',
                'after:' . $shipment->expected_departure->toDateTimeString(),
            ],
        ]);

        DB::transaction(function () use ($request, $shipment, $data) {
            $oldValues = [
                'estimated_arrival' => $shipment->estimated_arrival?->toISOString(),
                'is_delayed' => (bool) $shipment->is_delayed,
                'delay_hours' => $shipment->delay_hours,
                'delay_severity' => $shipment->delay_severity?->value,
            ];

            $shipment->forceFill([
                'estimated_arrival' => $data['estimated_arrival'],
            ])->save();

            // Delay rule lives in EtaService, not in the controller.
            $updated = $this->etaService->calculateAndUpdate($shipment);

            $newValues = [
                'estimated_arrival' => $updated->estimated_arrival?->toISOString(),
                'is_delayed' => (bool) $updated->is_delayed,
                'delay_hours' => $updated->delay_hours,
                'delay_severity' => $updated->delay_severity?->value,
            ];

            if ($oldValues !== $newValues) {
                $this->auditLogs->record(
                    $request->user(),
                    'SHIPMENT_ETA_UPDATED',
                    Shipment::class,
                    $updated->id,
                    $oldValues,
                    $newValues
                );
            }
        });

        return redirect()
            ->route('shipments.show', $shipment->id)
            ->with('success', 'Estimated arrival updated and delay recalculated.');
    }
}
