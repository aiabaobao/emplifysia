<?php

namespace Tests\Unit;

use App\Services\StatutoryDeductionCalculator;
use PHPUnit\Framework\TestCase;

class StatutoryDeductionCalculatorTest extends TestCase
{
    public function test_monthly_deduction_shares_reconcile_centavo_rounding(): void
    {
        self::assertSame(5.01, StatutoryDeductionCalculator::monthlyHalfShare(10.01, true));
        self::assertSame(5.00, StatutoryDeductionCalculator::monthlyHalfShare(10.01, false));
        self::assertSame(
            10.01,
            StatutoryDeductionCalculator::monthlyHalfShare(10.01, true)
                + StatutoryDeductionCalculator::monthlyHalfShare(10.01, false)
        );
    }

    public function test_sss_uses_the_minimum_salary_credit_and_caps_at_the_maximum(): void
    {
        $rule = $this->rule('sss_ee', 0.05, 35000, [
            'minimum_base' => 5000,
            'msc_step' => 500,
        ], 'nearest_500_msc_then_half_up_peso');

        self::assertSame(250.0, StatutoryDeductionCalculator::calculate($rule, 1000));
        self::assertSame(275.0, StatutoryDeductionCalculator::calculate($rule, 5250));
        self::assertSame(1750.0, StatutoryDeductionCalculator::calculate($rule, 40000));
        self::assertSame(0.0, StatutoryDeductionCalculator::calculate($rule, 0));
    }

    public function test_philhealth_applies_its_floor_and_ceiling_but_not_to_zero_pay(): void
    {
        $rule = $this->rule('philhealth_ee', 0.025, 100000, [
            'minimum_base' => 10000,
        ]);

        self::assertSame(250.0, StatutoryDeductionCalculator::calculate($rule, 8000));
        self::assertSame(2500.0, StatutoryDeductionCalculator::calculate($rule, 150000));
        self::assertSame(0.0, StatutoryDeductionCalculator::calculate($rule, 0));
    }

    public function test_pagibig_applies_the_low_and_high_rates_and_cap(): void
    {
        $rule = $this->rule('pagibig_ee', 0.02, 10000, [
            'lower_rate' => 0.01,
            'rate_threshold' => 1500,
        ], 'whole_peso_half_up');

        self::assertSame(15.0, StatutoryDeductionCalculator::calculate($rule, 1500));
        self::assertSame(30.0, StatutoryDeductionCalculator::calculate($rule, 1501));
        self::assertSame(200.0, StatutoryDeductionCalculator::calculate($rule, 25000));
    }

    public function test_withholding_tax_uses_monthly_brackets_and_centavo_rounding(): void
    {
        $rule = $this->rule('withholding_tax', 0.35, null, [
            'brackets' => [
                ['up_to' => 20833, 'base_tax' => 0, 'rate' => 0, 'excess_over' => 0],
                ['up_to' => 33333, 'base_tax' => 0, 'rate' => 0.15, 'excess_over' => 20833],
                ['up_to' => 66667, 'base_tax' => 1875, 'rate' => 0.20, 'excess_over' => 33333],
                ['up_to' => 166667, 'base_tax' => 8541.80, 'rate' => 0.25, 'excess_over' => 66667],
                ['up_to' => 666667, 'base_tax' => 33541.80, 'rate' => 0.30, 'excess_over' => 166667],
                ['up_to' => null, 'base_tax' => 183541.80, 'rate' => 0.35, 'excess_over' => 666667],
            ],
        ]);

        self::assertSame(0.0, StatutoryDeductionCalculator::calculate($rule, 20833));
        self::assertSame(1875.0, StatutoryDeductionCalculator::calculate($rule, 33333));
        self::assertSame(5208.40, StatutoryDeductionCalculator::calculate($rule, 50000));
        self::assertSame(0.0, StatutoryDeductionCalculator::calculate($rule, 0));
    }

    private function rule(
        string $code,
        float $rate,
        ?float $cap,
        array $config,
        string $roundingMode = 'half_up_centavo'
    ): object {
        return (object) [
            'RuleCode' => $code,
            'Rate' => $rate,
            'Cap' => $cap,
            'RoundingMode' => $roundingMode,
            'RuleConfig' => json_encode($config, JSON_THROW_ON_ERROR),
        ];
    }
}
