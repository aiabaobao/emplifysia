<?php

namespace App\Services;

use DateTimeImmutable;
use InvalidArgumentException;

class TardinessDeductionCalculator
{
    public static function calculate(array $entries, string $lateAfter, int $monthlySalaryDivisor): array
    {
        if ($monthlySalaryDivisor <= 0) {
            throw new InvalidArgumentException('Monthly salary divisor must be greater than zero.');
        }

        $threshold = self::time($lateAfter);
        $totalMinutes = 0;
        $unroundedAmount = 0.0;

        foreach ($entries as $entry) {
            $timeIn = self::time($entry['time_in']);
            $lateSeconds = max(0, $timeIn->getTimestamp() - $threshold->getTimestamp());
            $lateMinutes = intdiv($lateSeconds, 60);
            $totalMinutes += $lateMinutes;
            $monthlySalary = (float) $entry['monthly_salary'];
            $unroundedAmount += ($monthlySalary / $monthlySalaryDivisor) * $lateMinutes;
        }

        return [
            'minutes' => $totalMinutes,
            'amount' => round($unroundedAmount, 2, PHP_ROUND_HALF_UP),
        ];
    }

    private static function time(string $value): DateTimeImmutable
    {
        $time = DateTimeImmutable::createFromFormat('!H:i:s', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $time === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            throw new InvalidArgumentException("Invalid time value: {$value}");
        }

        return $time;
    }
}
