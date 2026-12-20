<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollRunService
{
    private const RULE_ORDER = [
        'sss_ee',
        'philhealth_ee',
        'pagibig_ee',
        'withholding_tax',
    ];

    public function basicPayForPeriod(Payroll $payroll): ?float
    {
        $employee = Employee::where('EmployeeID', $payroll->EmployeeID)->firstOrFail();
        $periodStart = Carbon::parse($payroll->PayPeriodStart)->startOfDay();
        $periodEnd = Carbon::parse($payroll->PayPeriodEnd)->startOfDay();
        $salaryRows = DB::table('employee_salary_t')
            ->where('EmployeedID', $employee->EmployeeID)
            ->where('EffectiveDate', '<=', $periodEnd->toDateString())
            ->where(function ($query) use ($periodStart) {
                $query->whereNull('EndDate')
                    ->orWhere('EndDate', '')
                    ->orWhere('EndDate', '>=', $periodStart->toDateString());
            })
            ->orderByDesc('EffectiveDate')
            ->orderByDesc('SalaryID')
            ->get();

        foreach (CarbonPeriod::create($periodStart, $periodEnd) as $date) {
            if ($date->toDateString() < $employee->DateHired) {
                continue;
            }

            $hasSalary = $salaryRows->contains(function ($row) use ($date) {
                return $row->EffectiveDate <= $date->toDateString()
                    && ($row->EndDate === null
                        || $row->EndDate === ''
                        || $row->EndDate >= $date->toDateString());
            });

            if (! $hasSalary) {
                return null;
            }
        }

        return $this->proratedBasicSalary(
            $employee,
            $periodStart,
            $periodEnd
        );
    }

    public function recalculate(Payroll $payroll, bool $preserveReleasedAmounts = true): void
    {
        DB::transaction(function () use ($payroll, $preserveReleasedAmounts): void {
            $payroll = Payroll::where('PayrollID', $payroll->PayrollID)
                ->lockForUpdate()
                ->firstOrFail();

            $periodStart = Carbon::parse($payroll->PayPeriodStart)->startOfDay();
            $periodEnd = Carbon::parse($payroll->PayPeriodEnd)->startOfDay();
            $employee = Employee::where('EmployeeID', $payroll->EmployeeID)->firstOrFail();
            $monthStart = $periodStart->copy()->startOfMonth();
            $monthEnd = $periodStart->copy()->endOfMonth();
            $payrolls = Payroll::where('EmployeeID', $payroll->EmployeeID)
                ->whereBetween('PayPeriodStart', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->orderBy('PayPeriodStart')
                ->lockForUpdate()
                ->get();

            $this->assertValidMonthlyPeriods($payrolls, $monthStart, $monthEnd);
            $isSemimonthly = $periodStart->day !== 1 || $periodEnd->day !== $periodEnd->daysInMonth;
            $this->removeLegacyAutomaticItems($payrolls);
            $runDate = $payrolls->first()->PayrollRunDate
                ?: ($payrolls->first()->PaymentDate ?: $payrolls->first()->PayPeriodEnd);
            $lateRule = $this->activeRule('late_tardy', $runDate, false);
            $lateRuleConfig = $lateRule
                ? json_decode($lateRule->RuleConfig, true, 512, JSON_THROW_ON_ERROR)
                : null;

            $monthlyBasicSalary = $this->proratedBasicSalary($employee, $monthStart, $monthEnd);
            $periodData = [];
            $monthlyLateDeduction = 0.0;
            $monthlyEarnings = [
                'taxable' => 0.0,
                'sss' => 0.0,
                'philhealth' => 0.0,
                'pagibig' => 0.0,
            ];
            $salaryBases = [
                'sss_compensation' => $monthlyBasicSalary,
                'philhealth_compensation' => $monthlyBasicSalary,
                'pagibig_compensation' => $monthlyBasicSalary,
            ];

            foreach ($payrolls as $monthPayroll) {
                $start = Carbon::parse($monthPayroll->PayPeriodStart)->startOfDay();
                $end = Carbon::parse($monthPayroll->PayPeriodEnd)->startOfDay();
                $basicSalary = $this->proratedBasicSalary($employee, $start, $end);
                $earnings = 0.0;
                $manualDeductions = 0.0;
                $periodBases = [
                    'taxable' => 0.0,
                    'sss' => 0.0,
                    'philhealth' => 0.0,
                    'pagibig' => 0.0,
                ];

                foreach ($this->manualItems($monthPayroll->PayrollID) as $item) {
                    $amount = (float) $item->Amount;

                    if (strtolower(trim($item->ComponentType)) === 'deduction') {
                        $manualDeductions += $amount;

                        continue;
                    }

                    $earnings += $amount;
                    foreach ([
                        'taxable' => 'IsTaxable',
                        'sss' => 'ContributesToSSS',
                        'philhealth' => 'ContributesToPhilHealth',
                        'pagibig' => 'ContributesToPagIbig',
                    ] as $key => $flag) {
                        if ($item->{$flag}) {
                            $periodBases[$key] += $amount;
                        }
                    }
                }

                $lateCalculation = $lateRule
                    ? $this->tardinessForPeriod($employee, $start, $end, $lateRuleConfig)
                    : ['minutes' => 0, 'amount' => 0.0];
                $existingLateAmount = $lateRule
                    && $preserveReleasedAmounts
                    && $monthPayroll->PayrollStatus === 'Released'
                    ? DB::table('payroll_item_t')
                        ->where('PayrollID', $monthPayroll->PayrollID)
                        ->where('AutoRuleKey', $monthPayroll->PayrollID.':late_tardy')
                        ->value('Amount')
                    : null;
                $lateTaxableDeduction = $existingLateAmount === null
                    ? $lateCalculation['amount']
                    : (float) $existingLateAmount;
                $monthlyLateDeduction += $lateTaxableDeduction;

                $periodData[$monthPayroll->PayrollID] = [
                    'payroll' => $monthPayroll,
                    'basic' => $basicSalary,
                    'earnings' => $earnings,
                    'manual_deductions' => $manualDeductions,
                    'gross' => self::money($basicSalary + $earnings),
                    'bases' => $periodBases,
                    'late_calculated_amount' => $lateCalculation['amount'],
                    'late_amount' => $lateTaxableDeduction,
                    'existing_late_amount' => $existingLateAmount,
                ];

                foreach ($periodBases as $key => $amount) {
                    $monthlyEarnings[$key] += $amount;
                }
            }

            foreach ([
                'sss_compensation' => 'sss',
                'philhealth_compensation' => 'philhealth',
                'pagibig_compensation' => 'pagibig',
            ] as $base => $earningsKey) {
                $salaryBases[$base] += $monthlyEarnings[$earningsKey];
            }

            $rules = [];
            foreach (self::RULE_ORDER as $ruleCode) {
                $rules[$ruleCode] = $this->activeRule($ruleCode, $runDate);
            }

            $bases = [];
            $calculated = [];
            foreach (array_slice(self::RULE_ORDER, 0, 3) as $ruleCode) {
                $bases[$ruleCode] = $this->configuredSalaryBase($rules[$ruleCode], $salaryBases);
                $calculated[$ruleCode] = StatutoryDeductionCalculator::calculate(
                    $rules[$ruleCode],
                    $bases[$ruleCode]
                );
            }

            $taxableBase = max(
                0,
                $monthlyBasicSalary + $monthlyEarnings['taxable'] - $monthlyLateDeduction
            );
            $salaryBases['taxable_compensation_after_employee_contributions'] = max(
                0,
                $taxableBase - array_sum($calculated)
            );
            $bases['withholding_tax'] = $this->configuredSalaryBase(
                $rules['withholding_tax'],
                $salaryBases
            );
            $calculated['withholding_tax'] = StatutoryDeductionCalculator::calculate(
                $rules['withholding_tax'],
                $bases['withholding_tax']
            );

            $allocations = $this->allocateMonthlyDeductions(
                $payrolls,
                $periodData,
                $calculated,
                $isSemimonthly,
                $preserveReleasedAmounts
            );

            foreach ($periodData as $payrollId => $data) {
                $payrollRow = $data['payroll'];
                $availablePay = max(0, $data['gross'] - $data['manual_deductions']);
                $actualDeductions = [];

                foreach (self::RULE_ORDER as $ruleCode) {
                    $actualDeductions[$ruleCode] = self::money(
                        min($allocations[$payrollId][$ruleCode], $availablePay)
                    );
                    $availablePay -= $actualDeductions[$ruleCode];

                    $this->upsertAutomaticItem(
                        $payrollId,
                        $rules[$ruleCode],
                        $actualDeductions[$ruleCode],
                        $calculated[$ruleCode],
                        $bases[$ruleCode]
                    );
                }

                $lateAmount = $data['existing_late_amount'] !== null
                    ? (float) $data['existing_late_amount']
                    : self::money(min($data['late_calculated_amount'], $availablePay));
                $availablePay -= $lateAmount;
                if ($lateRule) {
                    $this->upsertAutomaticItem(
                        $payrollId,
                        $lateRule,
                        $lateAmount,
                        $data['late_calculated_amount'],
                        $data['basic']
                    );
                }

                $totalDeductions = self::money(
                    $data['manual_deductions'] + array_sum($actualDeductions) + $lateAmount
                );
                $payrollRow->update([
                    'GrossPay' => $data['gross'],
                    'TotalDeductions' => $totalDeductions,
                    'NetPay' => self::money(max(0, $data['gross'] - $totalDeductions)),
                ]);
            }
        });
    }

    private function assertValidMonthlyPeriods($payrolls, Carbon $monthStart, Carbon $monthEnd): void
    {
        $periods = [];
        foreach ($payrolls as $payroll) {
            $start = Carbon::parse($payroll->PayPeriodStart)->startOfDay();
            $end = Carbon::parse($payroll->PayPeriodEnd)->startOfDay();
            $isFullMonth = $start->equalTo($monthStart) && $end->equalTo($monthEnd);
            $isFirstHalf = $start->equalTo($monthStart) && $end->day === 15;
            $isSecondHalf = $start->day === 16 && $end->equalTo($monthEnd);

            if (! ($isFullMonth || $isFirstHalf || $isSecondHalf)) {
                throw new RuntimeException(
                    'Payroll periods must cover a full month or be the 1st-15th or 16th-month-end.'
                );
            }

            $periods[] = $isFullMonth ? 'full' : ($isFirstHalf ? 'first' : 'second');
        }

        if (count($periods) !== count(array_unique($periods))) {
            throw new RuntimeException('A payroll period already exists for this employee and month.');
        }

        if (in_array('full', $periods, true) && count($periods) > 1) {
            throw new RuntimeException('A full-month payroll cannot coexist with semi-monthly payroll records.');
        }
    }

    private function removeLegacyAutomaticItems($payrolls): void
    {
        $automaticComponentIds = DB::table('payroll_component_t')
            ->where('IsAutomatic', true)
            ->pluck('ComponentID');

        if ($automaticComponentIds->isEmpty()) {
            return;
        }

        foreach ($payrolls as $payroll) {
            DB::table('payroll_item_t')
                ->where('PayrollID', $payroll->PayrollID)
                ->whereIn('ComponentID', $automaticComponentIds)
                ->whereNull('AutoRuleKey')
                ->delete();
        }
    }

    private function allocateMonthlyDeductions(
        $payrolls,
        array $periodData,
        array $calculated,
        bool $isSemimonthly,
        bool $preserveReleasedAmounts
    ): array {
        $allocations = [];
        $availablePay = [];
        foreach ($payrolls as $payroll) {
            $allocations[$payroll->PayrollID] = array_fill_keys(self::RULE_ORDER, 0.0);
            $availablePay[$payroll->PayrollID] = max(
                0,
                $periodData[$payroll->PayrollID]['gross']
                    - $periodData[$payroll->PayrollID]['manual_deductions']
            );
        }

        foreach (self::RULE_ORDER as $ruleCode) {
            $remaining = $calculated[$ruleCode];
            $mutablePayrolls = [];
            $hasReleasedPayroll = false;

            foreach ($payrolls as $payroll) {
                if ($preserveReleasedAmounts && $payroll->PayrollStatus === 'Released') {
                    $existing = DB::table('payroll_item_t')
                        ->where('PayrollID', $payroll->PayrollID)
                        ->where('AutoRuleKey', $payroll->PayrollID.':'.$ruleCode)
                        ->value('Amount');
                    if ($existing !== null) {
                        $allocations[$payroll->PayrollID][$ruleCode] = (float) $existing;
                        $remaining = max(0, $remaining - (float) $existing);
                        $availablePay[$payroll->PayrollID] -= (float) $existing;
                        $hasReleasedPayroll = true;

                        continue;
                    }
                }

                $mutablePayrolls[] = $payroll;
            }

            if (! $mutablePayrolls) {
                continue;
            }

            foreach ($mutablePayrolls as $payroll) {
                if ($isSemimonthly) {
                    $start = Carbon::parse($payroll->PayPeriodStart);
                    $plannedShare = StatutoryDeductionCalculator::monthlyHalfShare(
                        $calculated[$ruleCode],
                        $start->day === 1
                    );
                } else {
                    $plannedShare = $calculated[$ruleCode];
                }

                if ($hasReleasedPayroll) {
                    $plannedShare = $remaining;
                }

                $share = min($plannedShare, $remaining, max(0, $availablePay[$payroll->PayrollID]));
                $allocations[$payroll->PayrollID][$ruleCode] = self::money($share);
                $availablePay[$payroll->PayrollID] -= $share;
                $remaining = max(0, $remaining - $share);
            }

            if ($hasReleasedPayroll || count($payrolls) > 1) {
                foreach ($mutablePayrolls as $payroll) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $additional = min($remaining, max(0, $availablePay[$payroll->PayrollID]));
                    $allocations[$payroll->PayrollID][$ruleCode] = self::money(
                        $allocations[$payroll->PayrollID][$ruleCode] + $additional
                    );
                    $availablePay[$payroll->PayrollID] -= $additional;
                    $remaining -= $additional;
                }
            }
        }

        return $allocations;
    }

    private function proratedBasicSalary(Employee $employee, Carbon $periodStart, Carbon $periodEnd): float
    {
        $salaryRows = DB::table('employee_salary_t')
            ->where('EmployeedID', $employee->EmployeeID)
            ->where('EffectiveDate', '<=', $periodEnd->toDateString())
            ->where(function ($query) use ($periodStart) {
                $query->whereNull('EndDate')
                    ->orWhere('EndDate', '')
                    ->orWhere('EndDate', '>=', $periodStart->toDateString());
            })
            ->orderByDesc('EffectiveDate')
            ->orderByDesc('SalaryID')
            ->get();

        $unpaidDates = $this->unpaidWeekdays($employee->EmployeeID, $periodStart, $periodEnd);
        $monthlyTotal = 0.0;

        foreach (CarbonPeriod::create($periodStart, $periodEnd) as $date) {
            if ($date->toDateString() < $employee->DateHired) {
                continue;
            }

            $salary = $salaryRows->first(function ($row) use ($date) {
                return $row->EffectiveDate <= $date->toDateString()
                    && ($row->EndDate === null
                        || $row->EndDate === ''
                        || $row->EndDate >= $date->toDateString());
            });

            if (! $salary) {
                throw new RuntimeException(
                    "No applicable basic salary exists for {$employee->EmployeeID} on {$date->toDateString()}."
                );
            }

            if (isset($unpaidDates[$date->toDateString()])) {
                continue;
            }

            $monthlySalary = (float) preg_replace('/[^0-9.-]/', '', $salary->BasicSalary);
            $monthlyTotal += $monthlySalary / $date->daysInMonth;
        }

        return self::money($monthlyTotal);
    }

    private function unpaidWeekdays(string $employeeId, Carbon $periodStart, Carbon $periodEnd): array
    {
        $unpaidDates = [];

        $leavePeriods = DB::table('leave_application_t as leaves')
            ->join('leave_type_t as types', 'leaves.LeaveTypeCode', '=', 'types.LeaveTypeCode')
            ->where('leaves.EmployeeID', $employeeId)
            ->where('leaves.ApprovalStatus', 'Approved')
            ->where('types.IsPaid', false)
            ->where('leaves.StartDate', '<=', $periodEnd->toDateString())
            ->where('leaves.EndDate', '>=', $periodStart->toDateString())
            ->get(['leaves.StartDate', 'leaves.EndDate']);

        foreach ($leavePeriods as $leave) {
            $start = Carbon::parse($leave->StartDate)->max($periodStart);
            $end = Carbon::parse($leave->EndDate)->min($periodEnd);

            foreach (CarbonPeriod::create($start, $end) as $date) {
                if ($date->isWeekday()) {
                    $unpaidDates[$date->toDateString()] = true;
                }
            }
        }

        $absentDates = DB::table('attendance_t')
            ->where('EmployeeID', $employeeId)
            ->whereBetween('AttendanceDate', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->whereRaw('LOWER(AttendanceStatus) IN (?, ?)', ['absent', 'unpaid'])
            ->pluck('AttendanceDate');

        foreach ($absentDates as $date) {
            $day = Carbon::parse($date);
            if ($day->isWeekday()) {
                $unpaidDates[$day->toDateString()] = true;
            }
        }

        return $unpaidDates;
    }

    private function manualItems(int|string $payrollId)
    {
        return DB::table('payroll_item_t')
            ->join('payroll_component_t', 'payroll_item_t.ComponentID', '=', 'payroll_component_t.ComponentID')
            ->where('payroll_item_t.PayrollID', $payrollId)
            ->where('payroll_component_t.IsAutomatic', false)
            ->select(
                'payroll_item_t.Amount',
                'payroll_component_t.ComponentType',
                'payroll_component_t.IsTaxable',
                'payroll_component_t.ContributesToSSS',
                'payroll_component_t.ContributesToPhilHealth',
                'payroll_component_t.ContributesToPagIbig'
            )
            ->get();
    }

    private function tardinessForPeriod(
        Employee $employee,
        Carbon $periodStart,
        Carbon $periodEnd,
        array $ruleConfig
    ): array {
        $salaryRows = DB::table('employee_salary_t')
            ->where('EmployeedID', $employee->EmployeeID)
            ->where('EffectiveDate', '<=', $periodEnd->toDateString())
            ->where(function ($query) use ($periodStart) {
                $query->whereNull('EndDate')
                    ->orWhere('EndDate', '')
                    ->orWhere('EndDate', '>=', $periodStart->toDateString());
            })
            ->orderByDesc('EffectiveDate')
            ->orderByDesc('SalaryID')
            ->get();

        $attendance = DB::table('attendance_t')
            ->where('EmployeeID', $employee->EmployeeID)
            ->whereBetween('AttendanceDate', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->whereRaw('LOWER(AttendanceStatus) = ?', [strtolower($ruleConfig['attendance_status'])])
            ->whereNotNull('TimeIn')
            ->orderBy('AttendanceDate')
            ->get(['AttendanceDate', 'TimeIn']);

        $entries = [];
        foreach ($attendance as $record) {
            $timeIn = trim((string) $record->TimeIn);
            if ($timeIn === '') {
                continue;
            }

            $attendanceDate = Carbon::parse($record->AttendanceDate)->toDateString();
            $salary = $salaryRows->first(function ($row) use ($attendanceDate) {
                return $row->EffectiveDate <= $attendanceDate
                    && ($row->EndDate === null
                        || $row->EndDate === ''
                        || $row->EndDate >= $attendanceDate);
            });

            if (! $salary) {
                throw new RuntimeException(
                    "No applicable basic salary exists for {$employee->EmployeeID} on late arrival date {$attendanceDate}."
                );
            }

            $entries[] = [
                'time_in' => $timeIn,
                'monthly_salary' => (float) preg_replace('/[^0-9.-]/', '', $salary->BasicSalary),
            ];
        }

        return TardinessDeductionCalculator::calculate(
            $entries,
            $ruleConfig['late_after'],
            (int) $ruleConfig['monthly_salary_divisor']
        );
    }

    private function activeRule(string $ruleCode, string $effectiveDate, bool $required = true): ?object
    {
        $rule = DB::table('payroll_component_t')
            ->where('RuleCode', $ruleCode)
            ->where('IsAutomatic', true)
            ->where('EffectiveFrom', '<=', $effectiveDate)
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('EffectiveTo')
                    ->orWhere('EffectiveTo', '>=', $effectiveDate);
            })
            ->orderByDesc('EffectiveFrom')
            ->first();

        if (! $rule) {
            if (! $required) {
                return null;
            }

            throw new RuntimeException(
                "No effective payroll rule is configured for {$ruleCode} on {$effectiveDate}."
            );
        }

        return $rule;
    }

    private function configuredSalaryBase(object $rule, array $salaryBases): float
    {
        if (! array_key_exists($rule->SalaryBase, $salaryBases)) {
            throw new RuntimeException(
                "Unsupported salary base {$rule->SalaryBase} configured for {$rule->RuleCode}."
            );
        }

        return (float) $salaryBases[$rule->SalaryBase];
    }

    private function upsertAutomaticItem(
        int|string $payrollId,
        object $rule,
        float $amount,
        float $calculatedAmount,
        float $salaryBase
    ): void {
        $autoRuleKey = $payrollId.':'.$rule->RuleCode;
        $existing = DB::table('payroll_item_t')->where('AutoRuleKey', $autoRuleKey)->first();
        $values = [
            'PayrollID' => $payrollId,
            'ComponentID' => $rule->ComponentID,
            'Amount' => $amount,
            'CalculatedAmount' => self::money($calculatedAmount),
            'SalaryBaseAmount' => self::money($salaryBase),
        ];

        if ($existing) {
            DB::table('payroll_item_t')
                ->where('AutoRuleKey', $autoRuleKey)
                ->update($values);

            return;
        }

        $values['AutoRuleKey'] = $autoRuleKey;
        DB::table('payroll_item_t')->insert($values);
    }

    private static function money(float $amount): float
    {
        return round($amount, 2, PHP_ROUND_HALF_UP);
    }
}
