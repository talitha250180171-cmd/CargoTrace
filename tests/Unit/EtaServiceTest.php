<?php

namespace Tests\Unit;

use App\Enums\Severity;
use App\Services\EtaService;
use InvalidArgumentException;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    private EtaService $etaService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cargotrace.delay.severity_thresholds.low_max_hours' => 6,
            'cargotrace.delay.severity_thresholds.medium_max_hours' => 24,
        ]);

        $this->etaService = app(EtaService::class);
    }

    public function test_on_time_shipment_has_no_severity(): void
    {
        $this->assertNull(
            $this->etaService->determineSeverity(0)
        );
    }

    public function test_delay_of_three_hours_is_low(): void
    {
        $this->assertSame(
            Severity::LOW,
            $this->etaService->determineSeverity(3)
        );
    }

    public function test_delay_of_six_hours_is_low(): void
    {
        $this->assertSame(
            Severity::LOW,
            $this->etaService->determineSeverity(6)
        );
    }

    public function test_delay_of_twelve_hours_is_medium(): void
    {
        $this->assertSame(
            Severity::MEDIUM,
            $this->etaService->determineSeverity(12)
        );
    }

    public function test_delay_of_twenty_four_hours_is_medium(): void
    {
        $this->assertSame(
            Severity::MEDIUM,
            $this->etaService->determineSeverity(24)
        );
    }

    public function test_delay_above_twenty_four_hours_is_high(): void
    {
        $this->assertSame(
            Severity::HIGH,
            $this->etaService->determineSeverity(30)
        );
    }

    public function test_negative_delay_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->etaService->determineSeverity(-1);
    }
}
