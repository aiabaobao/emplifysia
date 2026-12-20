<?php

namespace Tests\Unit;

use App\Services\TardinessDeductionCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TardinessDeductionCalculatorTest extends TestCase
{
    public function test_lateness_is_counted_only_after_the_configured_threshold(): void
    {
        $result = TardinessDeductionCalculator::calculate([
            ['time_in' => '08:15:00', 'monthly_salary' => 22000],
            ['time_in' => '08:20:00', 'monthly_salary' => 22000],
        ], '08:15:00', 22 * 8 * 60);

        self::assertSame(5, $result['minutes']);
        self::assertSame(10.42, $result['amount']);
    }

    public function test_calculation_uses_salary_effective_for_each_late_arrival(): void
    {
        $result = TardinessDeductionCalculator::calculate([
            ['time_in' => '08:20:00', 'monthly_salary' => 22000],
            ['time_in' => '08:30:00', 'monthly_salary' => 44000],
        ], '08:15:00', 22 * 8 * 60);

        self::assertSame(20, $result['minutes']);
        self::assertSame(72.92, $result['amount']);
    }

    public function test_invalid_salary_divisors_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TardinessDeductionCalculator::calculate([], '08:15:00', 0);
    }
}
