<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    /**
     * List exceptions visible to the user with optional search, status, and severity filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listVisible(
        User $user,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = ShipmentException::query()
            ->whereHas('shipment', fn ($builder) => $builder->visibleTo($user))
            ->with([
                'shipment:id,shipment_number,customer_id,current_status',
                'shipment.customer:id,name',
                'creator:id,name',
            ]);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('description', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($shipQuery) => $shipQuery->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['severity'])) {
            $query->where('severity', (string) $filters['severity']);
        }

        return $query
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
    /**
     * Create a permanent exception record, notify the shipment customer,
     * and write an audit entry in one database transaction.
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

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $type,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN,
                'description' => $data['description'],
                'detected_at' => $data['detected_at'] ?? now(),
                'created_by' => $actor->id,
            ]);

            $snapshot = [
                'shipment_id' => $shipment->id,
                'type' => $type->value,
                'severity' => $severity->value,
                'status' => ExceptionStatus::OPEN->value,
                'description' => $exception->description,
                'detected_at' => $exception->detected_at?->toISOString(),
            ];

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'SHIPMENT_EXCEPTION_CREATED',
                'entity_type' => ShipmentException::class,
                'entity_id' => $exception->id,
                'old_values' => null,
                'new_values' => $snapshot,
                'ip_address' => request()->ip(),
            ]);

            // Notify the shipment owner; do not notify unrelated customers.
            if ($shipment->customer_id) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'SHIPMENT_EXCEPTION_CREATED',
                    'message' => "A new issue was reported on shipment {$shipment->shipment_number}: {$type->value}.",
                ]);
            }

            return $exception->refresh();
        });
    }

    /**
     * Apply only allowed lifecycle transitions and record their history.
     */
    public function transitionStatus(
        ShipmentException $exception,
        ExceptionStatus $targetStatus,
        User $actor
    ): ShipmentException {
        return DB::transaction(function () use ($exception, $targetStatus, $actor): ShipmentException {
            $locked = ShipmentException::query()
                ->whereKey($exception->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $locked->status instanceof ExceptionStatus
                ? $locked->status
                : ExceptionStatus::from((string) $locked->status);

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new DomainException(
                    "Cannot transition exception #{$locked->id} from {$currentStatus->value} to {$targetStatus->value}."
                );
            }

            $oldValues = ['status' => $currentStatus->value];

            $locked->status = $targetStatus;

            if ($targetStatus === ExceptionStatus::RESOLVED && $locked->resolved_at === null) {
                $locked->resolved_at = now();
            }

            $locked->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'SHIPMENT_EXCEPTION_STATUS_CHANGED',
                'entity_type' => ShipmentException::class,
                'entity_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $targetStatus->value,
                    'resolved_at' => $locked->resolved_at?->toISOString(),
                ],
                'ip_address' => request()->ip(),
            ]);

            $locked->loadMissing('shipment');

            if ($locked->shipment?->customer_id) {
                Notification::create([
                    'user_id' => $locked->shipment->customer_id,
                    'shipment_id' => $locked->shipment_id,
                    'type' => 'SHIPMENT_EXCEPTION_STATUS_CHANGED',
                    'message' => "The issue status of shipment {$locked->shipment->shipment_number} changed to {$targetStatus->value}.",
                ]);
            }

            return $locked->refresh();
        });
    }
}
