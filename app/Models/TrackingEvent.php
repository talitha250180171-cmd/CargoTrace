<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new DomainException('Tracking events are append-only historical records and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new DomainException('Tracking events are historical records and cannot be deleted.');
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'shipment_id',
        'event_type',
        'status',
        'location_id',
        'latitude',
        'longitude',
        'description',
        'occurred_at',
        'is_exception',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'occurred_at' => 'datetime',
            'is_exception' => 'boolean',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
