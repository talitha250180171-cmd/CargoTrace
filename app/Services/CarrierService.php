<?php

namespace App\Services;

use App\Models\Carrier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CarrierService
{
    public function __construct(
        private readonly AuditLogService $auditLogs
    ) {}

    public function list(int $perPage = 15): LengthAwarePaginator
    {
        return Carrier::query()
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): Carrier
    {
        $carrier = Carrier::create($data);

        $this->auditLogs->record(
            $this->auditLogs->resolveActor(),
            'CARRIER_CREATED',
            Carrier::class,
            $carrier->id,
            null,
            [
                'name' => $carrier->name,
                'code' => $carrier->code,
                'contact_email' => $carrier->contact_email,
                'is_active' => (bool) $carrier->is_active,
            ]
        );

        return $carrier;
    }

    public function update(Carrier $carrier, array $data): Carrier
    {
        $old = [
            'name' => $carrier->name,
            'code' => $carrier->code,
            'contact_email' => $carrier->contact_email,
            'is_active' => (bool) $carrier->is_active,
        ];

        $carrier->update($data);
        $fresh = $carrier->refresh();

        $new = [
            'name' => $fresh->name,
            'code' => $fresh->code,
            'contact_email' => $fresh->contact_email,
            'is_active' => (bool) $fresh->is_active,
        ];

        if ($old !== $new) {
            $this->auditLogs->record(
                $this->auditLogs->resolveActor(),
                'CARRIER_UPDATED',
                Carrier::class,
                $fresh->id,
                $old,
                $new
            );
        }

        return $fresh;
    }

    public function delete(Carrier $carrier): void
    {
        if ($carrier->shipments()->exists()) {
            throw ValidationException::withMessages([
                'carrier' => 'The carrier cannot be deleted because it is still used by shipments.',
            ]);
        }

        $carrierId = $carrier->id;
        $snapshot = [
            'name' => $carrier->name,
            'code' => $carrier->code,
        ];

        $carrier->delete();

        $this->auditLogs->record(
            $this->auditLogs->resolveActor(),
            'CARRIER_DELETED',
            Carrier::class,
            $carrierId,
            $snapshot,
            null
        );
    }
}
