<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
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

        $updated = $shipment->refresh();

        $this->notifyDelayIfNeeded($updated);

        return $updated;
    }

    /**
     * Create in-app delay notifications for the shipment owner and operators
     * without duplicating identical delay condition alerts.
     */
    private function notifyDelayIfNeeded(Shipment $shipment): void
    {
        if (! $shipment->is_delayed || $shipment->current_status === ShipmentStatus::CANCELLED) {
            return;
        }

        $thresholdHours = max(0, (int) config('cargotrace.scenario.delay_threshold_hours', 12));
        if ((float) $shipment->delay_hours < $thresholdHours) {
            return;
        }

        $hours = number_format((float) $shipment->delay_hours, 2, '.', '');
        $severity = $shipment->delay_severity?->value ?? Severity::LOW->value;
        $message = "Shipment {$shipment->shipment_number} is delayed by {$hours} hours (severity: {$severity}).";

        $operatorIds = User::query()
            ->where('role', UserRole::OPERATOR->value)
            ->pluck('id')
            ->all();

        $recipientIds = array_values(array_unique(array_filter(array_merge(
            $shipment->customer_id ? [(int) $shipment->customer_id] : [],
            array_map('intval', $operatorIds)
        ))));

        foreach ($recipientIds as $recipientId) {
            $alreadyNotified = Notification::query()
                ->where('user_id', $recipientId)
                ->where('shipment_id', $shipment->id)
                ->where('type', 'SHIPMENT_DELAYED')
                ->where('message', $message)
                ->exists();

            if (! $alreadyNotified) {
                Notification::create([
                    'user_id' => $recipientId,
                    'shipment_id' => $shipment->id,
                    'type' => 'SHIPMENT_DELAYED',
                    'message' => $message,
                ]);
            }
        }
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
