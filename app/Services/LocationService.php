<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class LocationService
{
    public function __construct(
        private readonly AuditLogService $auditLogs
    ) {}

    public function list(int $perPage = 15): LengthAwarePaginator
    {
        return Location::query()
            ->orderBy('country')
            ->orderBy('city')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): Location
    {
        $location = Location::create($data);

        $this->auditLogs->record(
            $this->auditLogs->resolveActor(),
            'LOCATION_CREATED',
            Location::class,
            $location->id,
            null,
            [
                'name' => $location->name,
                'city' => $location->city,
                'country' => $location->country,
                'latitude' => (string) $location->latitude,
                'longitude' => (string) $location->longitude,
            ]
        );

        return $location;
    }

    public function update(Location $location, array $data): Location
    {
        $old = [
            'name' => $location->name,
            'city' => $location->city,
            'country' => $location->country,
            'latitude' => (string) $location->latitude,
            'longitude' => (string) $location->longitude,
        ];

        $location->update($data);
        $fresh = $location->refresh();

        $new = [
            'name' => $fresh->name,
            'city' => $fresh->city,
            'country' => $fresh->country,
            'latitude' => (string) $fresh->latitude,
            'longitude' => (string) $fresh->longitude,
        ];

        if ($old !== $new) {
            $this->auditLogs->record(
                $this->auditLogs->resolveActor(),
                'LOCATION_UPDATED',
                Location::class,
                $fresh->id,
                $old,
                $new
            );
        }

        return $fresh;
    }

    public function delete(Location $location): void
    {
        $isUsedByShipment =
            $location->originShipments()->exists()
            || $location->destinationShipments()->exists();

        $isUsedByTracking = $location->trackingEvents()->exists();

        if ($isUsedByShipment || $isUsedByTracking) {
            throw ValidationException::withMessages([
                'location' => 'The location cannot be deleted because it is still used by shipments or tracking events.',
            ]);
        }

        $locationId = $location->id;
        $snapshot = [
            'name' => $location->name,
            'city' => $location->city,
            'country' => $location->country,
        ];

        $location->delete();

        $this->auditLogs->record(
            $this->auditLogs->resolveActor(),
            'LOCATION_DELETED',
            Location::class,
            $locationId,
            $snapshot,
            null
        );
    }
}
