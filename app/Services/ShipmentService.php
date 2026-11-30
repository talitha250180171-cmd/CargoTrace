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
        private readonly EtaService $etaService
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

            return Shipment::create($data)->load([
                'customer',
                'carrier',
                'origin',
                'destination',
            ]);
        });
    }

    public function update(Shipment $shipment, array $data): Shipment
    {
        return DB::transaction(function () use ($shipment, $data) {
            // Identitas shipment dan pencatat awal tidak boleh diganti
            // melalui proses update CRUD biasa.
            unset(
                $data['shipment_number'],
                $data['created_by'],
                $data['current_status'],
                $data['is_delayed'],
                $data['delay_hours'],
                $data['delay_severity'],
                $data['actual_arrival']
            );

            $shipment->update($data);

            // Recalculate delay whenever expected or estimated arrival changes.
$this->etaService->calculateAndUpdate($shipment);

return $shipment->refresh()->load([
    'customer',
    'carrier',
    'origin',
    'destination',
]);

            return $shipment->refresh()->load([
                'customer',
                'carrier',
                'origin',
                'destination',
            ]);
        });
    }

    public function delete(Shipment $shipment): void
    {
        if (
            $shipment->trackingEvents()->exists()
            || $shipment->exceptions()->exists()
        ) {
            throw ValidationException::withMessages([
                'shipment' => 'Shipment tidak dapat dihapus karena sudah memiliki riwayat tracking atau exception.',
            ]);
        }

        DB::transaction(function () use ($shipment) {
            $shipment->delete();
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
