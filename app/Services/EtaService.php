<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use InvalidArgumentException;

class EtaService
{
    /**
     * Calculate delay and severity, then persist the result.
     *
     * For delivered shipments, actual_arrival is used instead
     * of estimated_arrival so completed shipments are not
     * continuously evaluated using an outdated estimate.
     */
    public function calculateAndUpdate(Shipment $shipment): Shipment
    {
        $referenceArrival = $shipment->current_status === ShipmentStatus::DELIVERED
            ? $shipment->actual_arrival
            : $shipment->estimated_arrival;

        if (!$referenceArrival || !$shipment->expected_arrival) {
            $shipment->forceFill([
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
            ])->save();

            return $shipment->refresh();
        }

        $delaySeconds = $referenceArrival->getTimestamp()
            - $shipment->expected_arrival->getTimestamp();

        $delayHours = max(0, $delaySeconds / 3600);

        $severity = $this->determineSeverity($delayHours);

        $shipment->forceFill([
            'is_delayed' => $delayHours > 0,
            'delay_hours' => round($delayHours, 2),
            'delay_severity' => $severity,
        ])->save();

        return $shipment->refresh();
    }

    /**
     * Determine severity based on configured hour thresholds.
     */
    public function determineSeverity(float $delayHours): ?Severity
    {
        if ($delayHours < 0) {
            throw new InvalidArgumentException(
                'Delay hours cannot be negative.'
            );
        }

        if ($delayHours == 0) {
            return null;
        }

        $thresholds = config('cargotrace.delay.severity_thresholds');

        $lowMax = (float) ($thresholds['low_max_hours'] ?? 6);
        $mediumMax = (float) ($thresholds['medium_max_hours'] ?? 24);

        if ($lowMax <= 0 || $mediumMax <= $lowMax) {
            throw new InvalidArgumentException(
                'Delay severity thresholds are invalid.'
            );
        }

        if ($delayHours <= $lowMax) {
            return Severity::LOW;
        }

        if ($delayHours <= $mediumMax) {
            return Severity::MEDIUM;
        }

        return Severity::HIGH;
    }
}
