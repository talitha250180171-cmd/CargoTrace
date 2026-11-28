<?php

namespace App\Policies;

use App\Models\TrackingEvent;
use App\Models\User;

class TrackingEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOperator() || $user->isCustomer();
    }

    public function view(User $user, TrackingEvent $trackingEvent): bool
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $user->isCustomer()
            && (int) $trackingEvent->shipment?->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Tracking events are append-only historical records.
     */
    public function update(User $user, TrackingEvent $trackingEvent): bool
    {
        return false;
    }

    /**
     * Tracking events are historical records and must never be deleted.
     */
    public function delete(User $user, TrackingEvent $trackingEvent): bool
    {
        return false;
    }
}
