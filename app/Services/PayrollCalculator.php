<?php

namespace App\Services;

class PayrollCalculator
{
    public static function calculate(float $basicSalary, array $earnings, array $deductions): array
    {
        $grossPay = $basicSalary + array_sum($earnings);
        $totalDeductions = array_sum($deductions);

        return [
            'GrossPay' => $grossPay,
            'TotalDeductions' => $totalDeductions,
            'NetPay' => $grossPay - $totalDeductions,
        ];
    }
}