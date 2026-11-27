<?php

namespace Tests\Unit;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use PHPUnit\Framework\TestCase;

class CargoTraceEnumsTest extends TestCase
{
    public function test_shipment_status_allowed_transitions(): void
    {
        $this->assertTrue(ShipmentStatus::CREATED->canTransitionTo(ShipmentStatus::BOOKED));
        $this->assertTrue(ShipmentStatus::CREATED->canTransitionTo(ShipmentStatus::CANCELLED));
        $this->assertTrue(ShipmentStatus::BOOKED->canTransitionTo(ShipmentStatus::PICKED_UP));
        $this->assertTrue(ShipmentStatus::BOOKED->canTransitionTo(ShipmentStatus::CANCELLED));
        $this->assertTrue(ShipmentStatus::PICKED_UP->canTransitionTo(ShipmentStatus::IN_TRANSIT));
        $this->assertTrue(ShipmentStatus::IN_TRANSIT->canTransitionTo(ShipmentStatus::DELIVERED));
    }

    public function test_shipment_status_blocks_invalid_and_terminal_transitions(): void
    {
        $this->assertFalse(ShipmentStatus::CREATED->canTransitionTo(ShipmentStatus::IN_TRANSIT));
        $this->assertFalse(ShipmentStatus::PICKED_UP->canTransitionTo(ShipmentStatus::CANCELLED));
        $this->assertFalse(ShipmentStatus::IN_TRANSIT->canTransitionTo(ShipmentStatus::BOOKED));

        foreach (ShipmentStatus::cases() as $target) {
            $this->assertFalse(ShipmentStatus::DELIVERED->canTransitionTo($target));
            $this->assertFalse(ShipmentStatus::CANCELLED->canTransitionTo($target));
        }

        $this->assertTrue(ShipmentStatus::DELIVERED->isTerminal());
        $this->assertTrue(ShipmentStatus::CANCELLED->isTerminal());
        $this->assertFalse(ShipmentStatus::IN_TRANSIT->isTerminal());
    }

    public function test_exception_status_transitions(): void
    {
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertTrue(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::OPEN));

        foreach (ExceptionStatus::cases() as $target) {
            $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo($target));
        }
    }
}
