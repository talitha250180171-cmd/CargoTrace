<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogs
    ) {
    }

    public function addEvent(
        Shipment $shipment,
        array $data,
        User $actor
    ): TrackingEvent {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            // Lock shipment to prevent concurrent events bypassing chronology checks.
            $lockedShipment = Shipment::query()
                ->lockForUpdate()
                ->findOrFail($shipment->id);

            $occurredAt = Carbon::parse($data['occurred_at']);

            $lastEvent = $lockedShipment->trackingEvents()
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->first();

            // Historical events must not precede the latest event.
            if ($lastEvent && $occurredAt->lt($lastEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => 'The event time cannot be earlier than the previous tracking event.',
                ]);
            }

            $futureTolerance = (int) config(
                'cargotrace.tracking.future_tolerance_minutes',
                5
            );

            if ($occurredAt->gt(now()->addMinutes($futureTolerance))) {
                throw ValidationException::withMessages([
                    'occurred_at' => 'The event time cannot be too far in the future.',
                ]);
            }

            $newStatus = null;

            if (! empty($data['status'])) {
                $newStatus = ShipmentStatus::from($data['status']);
                $currentStatus = $lockedShipment->current_status;

                // Only permitted status transitions are accepted.
                if (
                    ! $currentStatus instanceof ShipmentStatus ||
                    ! $currentStatus->canTransitionTo($newStatus)
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'This shipment status change is not allowed.',
                    ]);
                }
            }

            $event = $lockedShipment->trackingEvents()->create([
                'event_type' => $data['event_type'],
                'status' => $newStatus?->value,
                'location_id' => $data['location_id'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => $data['description'],
                'occurred_at' => $occurredAt,
                'is_exception' => $data['is_exception'] ?? false,
                'created_by' => $actor->id,
            ]);

            $previousStatus = $lockedShipment->current_status instanceof ShipmentStatus
                ? $lockedShipment->current_status->value
                : (string) $lockedShipment->current_status;

            if ($newStatus !== null) {
                $lockedShipment->current_status = $newStatus;

                // Delivery event time is the actual arrival time.
                if ($newStatus === ShipmentStatus::DELIVERED) {
                    $lockedShipment->actual_arrival = $occurredAt;
                }

                $lockedShipment->save();
            }

            // Recalculate delay using the latest ETA or actual arrival.
            $this->etaService->calculateAndUpdate($lockedShipment);

            $this->auditLogs->record(
                $actor,
                'TRACKING_EVENT_ADDED',
                TrackingEvent::class,
                $event->id,
                null,
                [
                    'shipment_id' => $lockedShipment->id,
                    'event_type' => $event->event_type,
                    'status' => $newStatus?->value,
                    'location_id' => $event->location_id,
                    'occurred_at' => $event->occurred_at?->toISOString(),
                    'is_exception' => (bool) $event->is_exception,
                ]
            );

            if ($newStatus !== null) {
                $this->auditLogs->record(
                    $actor,
                    'SHIPMENT_STATUS_CHANGED',
                    Shipment::class,
                    $lockedShipment->id,
                    ['current_status' => $previousStatus],
                    [
                        'current_status' => $newStatus->value,
                        'actual_arrival' => $lockedShipment->actual_arrival?->toISOString(),
                    ]
                );
            }

            return $event->load(['location', 'creator']);
        });
    }

    public function listEvents(Shipment $shipment)
    {
        return $shipment->trackingEvents()
            ->with(['location', 'creator'])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();
    }
}
