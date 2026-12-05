<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Build role-aware dashboard metrics, chart datasets, and recent lists.
     * All shipment and exception queries are scoped via Shipment::scopeVisibleTo().
     *
     * @return array<string, mixed>
     */
    public function getSummary(User $user): array
    {
        $delayThresholdHours = (int) config('cargotrace.scenario.delay_threshold_hours', 12);

        $baseShipments = Shipment::query()->visibleTo($user);
        $baseExceptions = ShipmentException::query()
            ->whereHas('shipment', fn ($query) => $query->visibleTo($user));

        $totalShipments = (clone $baseShipments)->count();
        $inTransitShipments = (clone $baseShipments)
            ->where('current_status', ShipmentStatus::IN_TRANSIT->value)
            ->count();
        $deliveredShipments = (clone $baseShipments)
            ->where('current_status', ShipmentStatus::DELIVERED->value)
            ->count();
        $delayedShipmentsCount = (clone $baseShipments)
            ->where('is_delayed', true)
            ->count();
        $thresholdDelayedCount = (clone $baseShipments)
            ->where('is_delayed', true)
            ->where('delay_hours', '>=', $delayThresholdHours)
            ->count();

        $openExceptionsCount = (clone $baseExceptions)
            ->where('status', ExceptionStatus::OPEN->value)
            ->count();

        $shipmentsWithExceptions = (clone $baseShipments)
            ->whereHas('exceptions')
            ->count();

        $onTimeDeliveredCount = (clone $baseShipments)
            ->where('current_status', ShipmentStatus::DELIVERED->value)
            ->where('is_delayed', false)
            ->count();

        $delayRate = $totalShipments > 0
            ? round(($delayedShipmentsCount / $totalShipments) * 100, 1)
            : 0.0;

        $exceptionRate = $totalShipments > 0
            ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1)
            : 0.0;

        $onTimeDeliveryRate = $deliveredShipments > 0
            ? round(($onTimeDeliveredCount / $deliveredShipments) * 100, 1)
            : 0.0;

        $statusCounts = (clone $baseShipments)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $statusLabels = [];
        $statusSeries = [];
        foreach (ShipmentStatus::cases() as $status) {
            $statusLabels[] = $status->value;
            $statusSeries[] = (int) ($statusCounts[$status->value] ?? 0);
        }

        $carrierRows = (clone $baseShipments)
            ->select('carrier_id', DB::raw('COUNT(*) as total'))
            ->groupBy('carrier_id')
            ->with('carrier:id,name')
            ->orderByDesc('total')
            ->get();

        $carrierLabels = [];
        $carrierSeries = [];
        foreach ($carrierRows as $row) {
            $carrierLabels[] = $row->carrier?->name ?? 'Unknown';
            $carrierSeries[] = (int) $row->total;
        }

        $recentShipments = (clone $baseShipments)
            ->with([
                'customer:id,name',
                'carrier:id,name',
                'origin:id,name,city,country,latitude,longitude',
                'destination:id,name,city,country,latitude,longitude',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $delayedShipments = (clone $baseShipments)
            ->where('is_delayed', true)
            ->with([
                'customer:id,name',
                'carrier:id,name',
                'origin:id,name,city,country,latitude,longitude',
                'destination:id,name,city,country,latitude,longitude',
            ])
            ->orderByDesc('delay_hours')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $mapShipments = (clone $baseShipments)
            ->with([
                'carrier:id,name',
                'origin:id,name,city,country,latitude,longitude',
                'destination:id,name,city,country,latitude,longitude',
                'trackingEvents' => fn ($query) => $query
                    ->with('location:id,name,city,country,latitude,longitude')
                    ->orderBy('occurred_at')
                    ->orderBy('id'),
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(function (Shipment $shipment): ?array {
                if (
                    $shipment->origin?->latitude === null
                    || $shipment->origin?->longitude === null
                    || $shipment->destination?->latitude === null
                    || $shipment->destination?->longitude === null
                ) {
                    return null;
                }

                $latestPoint = null;
                foreach ($shipment->trackingEvents->reverse() as $event) {
                    $lat = $event->latitude ?? $event->location?->latitude;
                    $lng = $event->longitude ?? $event->location?->longitude;

                    if ($lat !== null && $lng !== null) {
                        $latestPoint = [
                            'lat' => (float) $lat,
                            'lng' => (float) $lng,
                            'location_name' => $event->location?->name ?? $event->event_type,
                            'event_type' => $event->event_type,
                            'status' => $event->status?->value,
                            'occurred_at' => $event->occurred_at?->format('d M Y H:i'),
                            'is_exception' => (bool) $event->is_exception,
                        ];
                        break;
                    }
                }

                return [
                    'id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'url' => route('shipments.show', $shipment->id),
                    'status' => $shipment->current_status?->value,
                    'is_delayed' => (bool) $shipment->is_delayed,
                    'delay_hours' => $shipment->delay_hours !== null ? (float) $shipment->delay_hours : 0.0,
                    'carrier' => $shipment->carrier?->name,
                    'origin' => [
                        'name' => $shipment->origin->name,
                        'city' => $shipment->origin->city,
                        'country' => $shipment->origin->country,
                        'lat' => (float) $shipment->origin->latitude,
                        'lng' => (float) $shipment->origin->longitude,
                    ],
                    'destination' => [
                        'name' => $shipment->destination->name,
                        'city' => $shipment->destination->city,
                        'country' => $shipment->destination->country,
                        'lat' => (float) $shipment->destination->latitude,
                        'lng' => (float) $shipment->destination->longitude,
                    ],
                    'latest_point' => $latestPoint,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $openExceptions = (clone $baseExceptions)
            ->where('status', ExceptionStatus::OPEN->value)
            ->with(['shipment:id,shipment_number,customer_id', 'creator:id,name'])
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'stats' => [
                'total_shipments' => $totalShipments,
                'in_transit_shipments' => $inTransitShipments,
                'delivered_shipments' => $deliveredShipments,
                'delayed_shipments' => $delayedShipmentsCount,
                'threshold_delayed_shipments' => $thresholdDelayedCount,
                'open_exceptions' => $openExceptionsCount,
            ],
            'rates' => [
                'delay_rate' => $delayRate,
                'exception_rate' => $exceptionRate,
                'on_time_delivery_rate' => $onTimeDeliveryRate,
            ],
            'charts' => [
                'by_status' => [
                    'labels' => $statusLabels,
                    'counts' => $statusSeries,
                ],
                'by_carrier' => [
                    'labels' => $carrierLabels,
                    'counts' => $carrierSeries,
                ],
            ],
            'lists' => [
                'recent_shipments' => $recentShipments,
                'delayed_shipments' => $delayedShipments,
                'open_exceptions' => $openExceptions,
            ],
            'map_shipments' => $mapShipments,
            'scenario' => [
                'delay_threshold_hours' => $delayThresholdHours,
                'route_focus' => (string) config('cargotrace.scenario.route_focus', 'Southeast Asia -> Europe'),
                'main_exception' => (string) config('cargotrace.scenario.main_exception', 'CUSTOMS_HOLD'),
                'kpi_name' => (string) config('cargotrace.scenario.kpi_name', 'on-time delivery rate'),
            ],
        ];
    }
}
