<?php

namespace App\Http\Resources;

use App\Enums\ShipmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,

            'customer_id' => $this->customer_id,
            'carrier_id' => $this->carrier_id,
            'origin_id' => $this->origin_id,
            'destination_id' => $this->destination_id,

            'cargo_type' => $this->cargo_type,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,

            'expected_departure' => $this->expected_departure,
            'expected_arrival' => $this->expected_arrival,
            'estimated_arrival' => $this->estimated_arrival,
            'actual_arrival' => $this->actual_arrival,

            'current_status' => $this->current_status?->value,
            'is_delayed' => $this->is_delayed,
            'delay_hours' => $this->delay_hours,
            'delay_severity' => $this->delay_severity?->value,
            'delay_threshold_hours' => (int) config('cargotrace.scenario.delay_threshold_hours', 12),
            'delay_reason' => $this->delayReason(),

            'customer' => $this->whenLoaded(
                'customer',
                fn () => [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                    'email' => $this->customer->email,
                ]
            ),

            'carrier' => $this->whenLoaded(
                'carrier',
                fn () => new CarrierResource($this->carrier)
            ),

            'origin' => $this->whenLoaded(
                'origin',
                fn () => new LocationResource($this->origin)
            ),

            'destination' => $this->whenLoaded(
                'destination',
                fn () => new LocationResource($this->destination)
            ),

            'items' => $this->whenLoaded(
                'items',
                fn () => $this->items->map(fn ($item) => [
                    'id' => $item->id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'weight_kg' => $item->weight_kg,
                ])
            ),

            'tracking_events' => $this->whenLoaded(
                'trackingEvents',
                fn () => $this->trackingEvents->map(fn ($event) => [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'status' => $event->status?->value,
                    'description' => $event->description,
                    'occurred_at' => $event->occurred_at,
                    'location_id' => $event->location_id,
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                ])
            ),

            'exceptions' => $this->whenLoaded(
                'exceptions',
                fn () => $this->exceptions->map(fn ($exception) => [
                    'id' => $exception->id,
                    'shipment_id' => $exception->shipment_id,
                    'type' => $exception->type?->value,
                    'severity' => $exception->severity?->value,
                    'status' => $exception->status?->value,
                    'description' => $exception->description,
                    'detected_at' => $exception->detected_at?->toISOString(),
                    'resolved_at' => $exception->resolved_at?->toISOString(),
                    'created_by' => $exception->created_by,
                ])
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function delayReason(): string
    {
        $isDelivered = $this->current_status === ShipmentStatus::DELIVERED;
        $reference = $isDelivered ? $this->actual_arrival : $this->estimated_arrival;
        $referenceLabel = $isDelivered ? 'actual arrival' : 'estimated arrival';

        if (! $reference || ! $this->expected_arrival) {
            return 'No arrival estimate has been recorded yet to evaluate delay.';
        }

        if ((bool) $this->is_delayed) {
            $hours = number_format((float) $this->delay_hours, 2, '.', '');

            return "Arrival ({$referenceLabel}) is {$hours} hours later than expected arrival.";
        }

        return 'On schedule (arrival is on or before expected arrival).';
    }
}
