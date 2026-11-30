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
        private readonly EtaService $etaService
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
                    'occurred_at' => 'Waktu event tidak boleh lebih awal dari tracking event sebelumnya.',
                ]);
            }

            $futureTolerance = (int) config(
                'cargotrace.tracking.future_tolerance_minutes',
                5
            );

            if ($occurredAt->gt(now()->addMinutes($futureTolerance))) {
                throw ValidationException::withMessages([
                    'occurred_at' => 'Waktu event tidak boleh terlalu jauh di masa depan.',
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
                        'status' => 'Perubahan status shipment tidak diizinkan.',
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
