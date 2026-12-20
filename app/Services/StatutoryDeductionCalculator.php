<?php

namespace App\Services;

use InvalidArgumentException;

class StatutoryDeductionCalculator
{
    public static function monthlyHalfShare(float $monthlyAmount, bool $firstHalf): float
    {
        $firstShare = round($monthlyAmount / 2, 2, PHP_ROUND_HALF_UP);

        return $firstHalf ? $firstShare : round($monthlyAmount - $firstShare, 2, PHP_ROUND_HALF_UP);
    }

    public static function calculate(object $rule, float $salaryBase): float
    {
        $config = json_decode($rule->RuleConfig, true, 512, JSON_THROW_ON_ERROR);
        $base = max(0, $salaryBase);
        $rate = (float) $rule->Rate;

        if ($base <= 0) {
            return 0.0;
        }

        return match ($rule->RuleCode) {
            'sss_ee' => self::calculateSss($base, $rate, $rule, $config),
            'philhealth_ee' => self::roundAmount(
                min((float) $rule->Cap, max((float) $config['minimum_base'], $base)) * $rate,
                $rule->RoundingMode
            ),
            'pagibig_ee' => self::calculatePagIbig($base, $rate, $rule, $config),
            'withholding_tax' => self::calculateWithholdingTax($base, $rule, $config),
            default => throw new InvalidArgumentException("Unsupported statutory rule: {$rule->RuleCode}"),
        };
    }

    private static function calculateSss(float $base, float $rate, object $rule, array $config): float
    {
        if ($rule->RoundingMode !== 'nearest_500_msc_then_half_up_peso') {
            throw new InvalidArgumentException("Unsupported SSS rounding mode: {$rule->RoundingMode}");
        }

        $cappedBase = min((float) $rule->Cap, max((float) $config['minimum_base'], $base));
        $monthlySalaryCredit = round(
            $cappedBase / (float) $config['msc_step'],
            0,
            PHP_ROUND_HALF_UP
        ) * (float) $config['msc_step'];

        return self::roundAmount($monthlySalaryCredit * $rate, 'whole_peso_half_up');
    }

    private static function calculatePagIbig(float $base, float $rate, object $rule, array $config): float
    {
        $cappedBase = min((float) $rule->Cap, $base);
        $contributionRate = $base <= (float) $config['rate_threshold']
            ? (float) $config['lower_rate']
            : $rate;

        return self::roundAmount($cappedBase * $contributionRate, $rule->RoundingMode);
    }

    private static function calculateWithholdingTax(float $base, object $rule, array $config): float
    {
        foreach ($config['brackets'] as $bracket) {
            if ($bracket['up_to'] === null || $base <= (float) $bracket['up_to']) {
                $tax = (float) $bracket['base_tax']
                    + max(0, $base - (float) $bracket['excess_over']) * (float) $bracket['rate'];

                return self::roundAmount(max(0, $tax), $rule->RoundingMode);
            }
        }

        throw new InvalidArgumentException('Withholding-tax rules have no top bracket.');
    }

    private static function roundAmount(float $amount, string $roundingMode): float
    {
        return match ($roundingMode) {
            'half_up_centavo' => round($amount, 2, PHP_ROUND_HALF_UP),
            'whole_peso_half_up' => round($amount, 0, PHP_ROUND_HALF_UP),
            default => throw new InvalidArgumentException("Unsupported rounding mode: {$roundingMode}"),
        };
    }
}
