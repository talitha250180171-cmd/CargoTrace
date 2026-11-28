<?php

namespace App\Models;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    use HasFactory;

    /**
     * Historical fields that must never be altered after an exception is recorded.
     *
     * @var list<string>
     */
    private const IMMUTABLE_HISTORICAL_FIELDS = [
        'shipment_id',
        'type',
        'severity',
        'description',
        'detected_at',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $exception): void {
            foreach (self::IMMUTABLE_HISTORICAL_FIELDS as $field) {
                if ($exception->isDirty($field)) {
                    throw new DomainException("Historical exception field [{$field}] cannot be modified after creation.");
                }
            }

            if ($exception->isDirty('status')) {
                $originalRaw = $exception->getRawOriginal('status');
                $originalStatus = $originalRaw instanceof ExceptionStatus
                    ? $originalRaw
                    : ExceptionStatus::from((string) $originalRaw);

                $newStatus = $exception->status instanceof ExceptionStatus
                    ? $exception->status
                    : ExceptionStatus::from((string) $exception->status);

                if (! $originalStatus->canTransitionTo($newStatus)) {
                    throw new DomainException(
                        "Invalid exception status transition from {$originalStatus->value} to {$newStatus->value}."
                    );
                }
            }

            if ($exception->isDirty('resolved_at') && $exception->getRawOriginal('resolved_at') !== null) {
                throw new DomainException('Historical exception resolved_at timestamp cannot be modified once set.');
            }
        });

        static::deleting(function (): void {
            throw new DomainException('Shipment exceptions are historical records and cannot be deleted.');
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'shipment_id',
        'type',
        'severity',
        'status',
        'description',
        'detected_at',
        'resolved_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ExceptionType::class,
            'severity' => Severity::class,
            'status' => ExceptionStatus::class,
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
