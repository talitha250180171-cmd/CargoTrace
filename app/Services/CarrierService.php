<?php

namespace App\Services;

use App\Models\Carrier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CarrierService
{
    public function list(int $perPage = 15): LengthAwarePaginator
    {
        return Carrier::query()
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): Carrier
    {
        return Carrier::create($data);
    }

    public function update(Carrier $carrier, array $data): Carrier
    {
        $carrier->update($data);

        return $carrier->refresh();
    }

    public function delete(Carrier $carrier): void
    {
        if ($carrier->shipments()->exists()) {
            throw ValidationException::withMessages([
                'carrier' => 'The carrier cannot be deleted because it is still used by shipments.',
            ]);
        }

        $carrier->delete();
    }
}
