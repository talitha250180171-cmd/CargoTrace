<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogs
    ) {
    }

    public function list(
        User $user,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Shipment::query()
            ->visibleTo($user)
            ->with(['customer', 'carrier', 'origin', 'destination']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search) {
                $builder->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        foreach ([
            'status' => 'current_status',
            'carrier_id' => 'carrier_id',
            'origin_id' => 'origin_id',
            'destination_id' => 'destination_id',
        ] as $filter => $column) {
            if (isset($filters[$filter]) && $filters[$filter] !== '') {
                $query->where($column, $filters[$filter]);
            }
        }

        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $query->where('is_delayed', filter_var(
                $filters['is_delayed'],
                FILTER_VALIDATE_BOOLEAN
            ));
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate(
                'expected_arrival',
                '>=',
                $filters['date_from']
            );
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate(
                'expected_arrival',
                '<=',
                $filters['date_to']
            );
        }

        $allowedSorts = [
            'created_at',
            'expected_arrival',
            'shipment_number',
            'current_status',
        ];

        $sort = in_array($filters['sort'] ?? '', $allowedSorts, true)
            ? $filters['sort']
            : 'created_at';

        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc'
            ? 'asc'
            : 'desc';

        return $query
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findVisible(User $user, int $id): Shipment
    {
        return Shipment::query()
            ->visibleTo($user)
            ->with([
                'customer',
                'carrier',
                'origin',
                'destination',
                'items',
                'trackingEvents.location',
                'exceptions',
            ])
            ->findOrFail($id);
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $data['shipment_number'] = $this->generateShipmentNumber();
            $data['created_by'] = $actor->id;
            $data['current_status'] = ShipmentStatus::CREATED;
            $data['is_delayed'] = false;
            $data['delay_hours'] = null;
            $data['delay_severity'] = null;
            $data['estimated_arrival'] = null;
            $data['actual_arrival'] = null;

            $shipment = Shipment::create($data)->load([
                'customer',
                'carrier',
                'origin',
                'destination',
            ]);

            $this->auditLogs->record(
                $actor,
                'SHIPMENT_CREATED',
                Shipment::class,
                $shipment->id,
                null,
                [
                    'shipment_number' => $shipment->shipment_number,
                    'customer_id' => $shipment->customer_id,
                    'carrier_id' => $shipment->carrier_id,
                    'origin_id' => $shipment->origin_id,
                    'destination_id' => $shipment->destination_id,
                    'cargo_type' => $shipment->cargo_type,
                    'current_status' => $shipment->current_status?->value,
                    'expected_departure' => $shipment->expected_departure?->toISOString(),
                    'expected_arrival' => $shipment->expected_arrival?->toISOString(),
                ]
            );

            return $shipment;
        });
    }

    public function update(Shipment $shipment, array $data): Shipment
    {
        return DB::transaction(function () use ($shipment, $data) {
            // Identity and lifecycle fields cannot be changed through a normal update.
            unset(
                $data['shipment_number'],
                $data['created_by'],
                $data['current_status'],
                $data['is_delayed'],
                $data['delay_hours'],
                $data['delay_severity'],
                $data['actual_arrival']
            );

            $trackableKeys = array_keys($data);
            $oldSnapshot = $shipment->only($trackableKeys);

            $shipment->update($data);

            // Recalculate delay whenever expected or estimated arrival changes.
            $this->etaService->calculateAndUpdate($shipment);

            $fresh = $shipment->refresh()->load([
                'customer',
                'carrier',
                'origin',
                'destination',
            ]);

            $newSnapshot = $fresh->only($trackableKeys);
            $changedOld = [];
            $changedNew = [];
            foreach ($trackableKeys as $key) {
                $oldVal = $oldSnapshot[$key] instanceof \DateTimeInterface
                    ? $oldSnapshot[$key]->format(\DateTimeInterface::ATOM)
                    : $oldSnapshot[$key];
                $newVal = $newSnapshot[$key] instanceof \DateTimeInterface
                    ? $newSnapshot[$key]->format(\DateTimeInterface::ATOM)
                    : $newSnapshot[$key];

                if ((string) $oldVal !== (string) $newVal) {
                    $changedOld[$key] = $oldVal;
                    $changedNew[$key] = $newVal;
                }
            }

            if ($changedNew !== []) {
                $this->auditLogs->record(
                    $this->auditLogs->resolveActor(),
                    'SHIPMENT_UPDATED',
                    Shipment::class,
                    $fresh->id,
                    $changedOld,
                    $changedNew
                );
            }

            return $fresh;
        });
    }

    public function delete(Shipment $shipment): void
    {
        if (
            $shipment->trackingEvents()->exists()
            || $shipment->exceptions()->exists()
        ) {
            throw ValidationException::withMessages([
                'shipment' => 'The shipment cannot be deleted because it already has tracking history or exceptions.',
            ]);
        }

        $shipmentId = $shipment->id;
        $snapshot = [
            'shipment_number' => $shipment->shipment_number,
            'customer_id' => $shipment->customer_id,
            'carrier_id' => $shipment->carrier_id,
            'current_status' => $shipment->current_status?->value,
        ];

        DB::transaction(function () use ($shipment, $shipmentId, $snapshot) {
            $shipment->delete();

            $this->auditLogs->record(
                $this->auditLogs->resolveActor(),
                'SHIPMENT_DELETED',
                Shipment::class,
                $shipmentId,
                $snapshot,
                null
            );
        });
    }

    private function generateShipmentNumber(): string
    {
        do {
            $number = 'CT-' . now()->format('Ymd') . '-'
                . Str::upper(Str::random(6));
        } while (
            Shipment::where('shipment_number', $number)->exists()
        );

        return $number;
    }
}
