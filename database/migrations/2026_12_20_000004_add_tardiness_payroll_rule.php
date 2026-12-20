<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const RULE_CODE = 'late_tardy';

    public function up(): void
    {
        $effectiveFrom = '2026-12-20';
        $ruleSource = 'Company payroll policy: 8:15 AM threshold and 22 days x 8 hours x 60 minutes divisor.';
        $values = [
            'ComponentName' => 'Late / Tardiness Deduction',
            'ComponentType' => 'Deduction',
            'RuleCode' => self::RULE_CODE,
            'Rate' => null,
            'SalaryBase' => 'employee_salary_t.BasicSalary_per_minute',
            'Cap' => null,
            'RoundingMode' => 'half_up_centavo',
            'RuleConfig' => json_encode([
                'attendance_status' => 'Late',
                'late_after' => '08:15:00',
                'monthly_salary_divisor' => 10560,
                'tax_treatment' => 'reduce_taxable_compensation',
                'contribution_bases_affected' => false,
            ], JSON_THROW_ON_ERROR),
            'EffectiveFrom' => $effectiveFrom,
            'EffectiveTo' => null,
            'RuleSource' => $ruleSource,
            'IsAutomatic' => true,
            'IsTaxable' => false,
            'ContributesToSSS' => false,
            'ContributesToPhilHealth' => false,
            'ContributesToPagIbig' => false,
        ];

        $existing = DB::table('payroll_component_t')
            ->where('RuleCode', self::RULE_CODE)
            ->where('EffectiveFrom', $effectiveFrom)
            ->first();

        if ($existing) {
            return;
        }

        $values['ComponentID'] = ((int) DB::table('payroll_component_t')->max('ComponentID')) + 1;
        DB::table('payroll_component_t')->insert($values);
    }

    public function down(): void
    {
        $componentIds = DB::table('payroll_component_t')
            ->where('RuleCode', self::RULE_CODE)
            ->where('RuleSource', 'Company payroll policy: 8:15 AM threshold and 22 days x 8 hours x 60 minutes divisor.')
            ->pluck('ComponentID');

        if ($componentIds->isNotEmpty()) {
            DB::table('payroll_item_t')
                ->whereIn('ComponentID', $componentIds)
                ->where('AutoRuleKey', 'like', '%:'.self::RULE_CODE)
                ->delete();

            DB::table('payroll_component_t')
                ->whereIn('ComponentID', $componentIds)
                ->delete();
        }
    }
};
