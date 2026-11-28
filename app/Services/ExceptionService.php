<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    /**
     * Record a new operational exception in OPEN status.
     *
     * @param  array{type: ExceptionType|string, severity: Severity|string, description: string, detected_at?: mixed}  $data
     */
    public function createException(Shipment $shipment, User $actor, array $data): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $actor, $data): ShipmentException {
            $type = $data['type'] instanceof ExceptionType
                ? $data['type']
                : ExceptionType::from((string) $data['type']);

            $severity = $data['severity'] instanceof Severity
                ? $data['severity']
                : Severity::from((string) $data['severity']);

            return ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $type,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN,
                'description' => $data['description'],
                'detected_at' => $data['detected_at'] ?? now(),
                'created_by' => $actor->id,
            ]);
        });
    }

    /**
     * Controlled status lifecycle transition: OPEN -> INVESTIGATING -> RESOLVED.
     */
    public function transitionStatus(ShipmentException $exception, ExceptionStatus $targetStatus): ShipmentException
    {
        return DB::transaction(function () use ($exception, $targetStatus): ShipmentException {
            $currentStatus = $exception->status;

            if (! $currentStatus instanceof ExceptionStatus) {
                $currentStatus = ExceptionStatus::from((string) $currentStatus);
            }

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new DomainException(
                    "Cannot transition exception #{$exception->id} from {$currentStatus->value} to {$targetStatus->value}."
                );
            }

            $exception->status = $targetStatus;

            if ($targetStatus === ExceptionStatus::RESOLVED && $exception->resolved_at === null) {
                $exception->resolved_at = now();
            }

            $exception->save();

            return $exception->refresh();
        });
    }
}
