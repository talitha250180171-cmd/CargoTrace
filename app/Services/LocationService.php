<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class LocationService
{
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
        return Location::create($data);
    }

    public function update(Location $location, array $data): Location
    {
        $location->update($data);

        return $location->refresh();
    }

    public function delete(Location $location): void
    {
        $isUsedByShipment =
            $location->originShipments()->exists()
            || $location->destinationShipments()->exists();

        $isUsedByTracking = $location->trackingEvents()->exists();

        if ($isUsedByShipment || $isUsedByTracking) {
            throw ValidationException::withMessages([
                'location' => 'Location tidak dapat dihapus karena masih digunakan oleh shipment atau tracking event.',
            ]);
        }

        $location->delete();
    }
}
