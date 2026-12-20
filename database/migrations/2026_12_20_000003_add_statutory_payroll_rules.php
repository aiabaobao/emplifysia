<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_component_t', function (Blueprint $table) {
            $table->string('RuleCode', 40)->nullable();
            $table->decimal('Rate', 8, 6)->nullable();
            $table->string('SalaryBase', 80)->nullable();
            $table->decimal('Cap', 12, 2)->nullable();
            $table->string('RoundingMode', 40)->nullable();
            $table->json('RuleConfig')->nullable();
            $table->date('EffectiveFrom')->nullable();
            $table->date('EffectiveTo')->nullable();
            $table->text('RuleSource')->nullable();
            $table->boolean('IsAutomatic')->default(false);
            $table->boolean('IsTaxable')->default(true);
            $table->boolean('ContributesToSSS')->default(true);
            $table->boolean('ContributesToPhilHealth')->default(true);
            $table->boolean('ContributesToPagIbig')->default(true);

            $table->unique(['RuleCode', 'EffectiveFrom'], 'payroll_component_rule_version_unique');
        });

        Schema::table('payroll_item_t', function (Blueprint $table) {
            $table->string('AutoRuleKey', 191)->nullable()->unique('payroll_item_auto_rule_unique');
            $table->decimal('CalculatedAmount', 12, 2)->nullable();
            $table->decimal('SalaryBaseAmount', 12, 2)->nullable();
        });

        Schema::table('payroll_t', function (Blueprint $table) {
            $table->date('PayrollRunDate')->nullable();
        });

        Schema::table('leave_type_t', function (Blueprint $table) {
            $table->boolean('IsPaid')->default(true);
        });

        $this->seedRule([
            'code' => 'sss_ee',
            'name' => 'SSS - Employee',
            'aliases' => ['sss', 'sss employee', 'sss contribution', 'social security'],
            'rate' => 0.05,
            'salary_base' => 'sss_compensation',
            'cap' => 35000,
            'rounding' => 'nearest_500_msc_then_half_up_peso',
            'effective_from' => '2025-01-01',
            'source' => 'https://www.sss.gov.ph/sss-contribution-table/',
            'config' => [
                'minimum_base' => 5000,
                'msc_step' => 500,
            ],
        ]);

        $this->seedRule([
            'code' => 'philhealth_ee',
            'name' => 'PhilHealth - Employee',
            'aliases' => ['philhealth', 'philhealth employee', 'philhealth contribution', 'phic'],
            'rate' => 0.025,
            'salary_base' => 'philhealth_compensation',
            'cap' => 100000,
            'rounding' => 'half_up_centavo',
            'effective_from' => '2024-01-01',
            'source' => 'https://www.philhealth.gov.ph/partners/employers/',
            'config' => [
                'minimum_base' => 10000,
                'employee_share' => 0.5,
                'total_premium_rate' => 0.05,
            ],
        ]);

        $this->seedRule([
            'code' => 'pagibig_ee',
            'name' => 'Pag-IBIG - Employee',
            'aliases' => ['pag-ibig', 'pagibig', 'pag-ibig contribution', 'pagibig contribution', 'hdmf'],
            'rate' => 0.02,
            'salary_base' => 'pagibig_compensation',
            'cap' => 10000,
            'rounding' => 'whole_peso_half_up',
            'effective_from' => '2024-02-01',
            'source' => 'https://www.pagibigfund.gov.ph/document/pdf/circulars/HDMF%20Circular%20No.%20460.pdf',
            'config' => [
                'lower_rate' => 0.01,
                'rate_threshold' => 1500,
            ],
        ]);

        $this->seedRule([
            'code' => 'withholding_tax',
            'name' => 'Withholding Tax',
            'aliases' => ['withholding tax', 'income tax', 'withholding tax on compensation'],
            'rate' => 0.35,
            'salary_base' => 'taxable_compensation_after_employee_contributions',
            'cap' => null,
            'rounding' => 'half_up_centavo',
            'effective_from' => '2023-01-01',
            'source' => 'https://lawphil.net/statutes/repacts/ra2017/ra_10963_2017.html',
            'config' => [
                'brackets' => [
                    ['up_to' => 20833, 'base_tax' => 0, 'rate' => 0, 'excess_over' => 0],
                    ['up_to' => 33333, 'base_tax' => 0, 'rate' => 0.15, 'excess_over' => 20833],
                    ['up_to' => 66667, 'base_tax' => 1875, 'rate' => 0.20, 'excess_over' => 33333],
                    ['up_to' => 166667, 'base_tax' => 8541.80, 'rate' => 0.25, 'excess_over' => 66667],
                    ['up_to' => 666667, 'base_tax' => 33541.80, 'rate' => 0.30, 'excess_over' => 166667],
                    ['up_to' => null, 'base_tax' => 183541.80, 'rate' => 0.35, 'excess_over' => 666667],
                ],
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('leave_type_t', function (Blueprint $table) {
            $table->dropColumn('IsPaid');
        });

        Schema::table('payroll_t', function (Blueprint $table) {
            $table->dropColumn('PayrollRunDate');
        });

        Schema::table('payroll_item_t', function (Blueprint $table) {
            $table->dropUnique('payroll_item_auto_rule_unique');
            $table->dropColumn(['AutoRuleKey', 'CalculatedAmount', 'SalaryBaseAmount']);
        });

        Schema::table('payroll_component_t', function (Blueprint $table) {
            $table->dropUnique('payroll_component_rule_version_unique');
            $table->dropColumn([
                'RuleCode', 'Rate', 'SalaryBase', 'Cap', 'RoundingMode', 'RuleConfig',
                'EffectiveFrom', 'EffectiveTo', 'RuleSource', 'IsAutomatic', 'IsTaxable',
                'ContributesToSSS', 'ContributesToPhilHealth', 'ContributesToPagIbig',
            ]);
        });
    }

    private function seedRule(array $rule): void
    {
        $values = [
            'ComponentName' => $rule['name'],
            'ComponentType' => 'Deduction',
            'RuleCode' => $rule['code'],
            'Rate' => $rule['rate'],
            'SalaryBase' => $rule['salary_base'],
            'Cap' => $rule['cap'],
            'RoundingMode' => $rule['rounding'],
            'RuleConfig' => json_encode($rule['config'], JSON_THROW_ON_ERROR),
            'EffectiveFrom' => $rule['effective_from'],
            'EffectiveTo' => null,
            'RuleSource' => $rule['source'],
            'IsAutomatic' => true,
        ];

        $existing = DB::table('payroll_component_t')
            ->where('RuleCode', $rule['code'])
            ->where('EffectiveFrom', $rule['effective_from'])
            ->first();

        if ($existing) {
            DB::table('payroll_component_t')
                ->where('RuleCode', $rule['code'])
                ->where('EffectiveFrom', $rule['effective_from'])
                ->update($values);

            return;
        }

        $aliases = array_map('strtolower', $rule['aliases']);
        $matchingComponents = DB::table('payroll_component_t')
            ->whereRaw('LOWER(TRIM(ComponentName)) IN ('.implode(',', array_fill(0, count($aliases), '?')).')', $aliases)
            ->orderBy('ComponentID')
            ->get();

        if ($matchingComponents->isNotEmpty()) {
            $matchingIds = $matchingComponents->pluck('ComponentID')->filter()->all();
            if ($matchingIds) {
                DB::table('payroll_component_t')
                    ->whereIn('ComponentID', $matchingIds)
                    ->update(['IsAutomatic' => true]);
            }
            if ($matchingComponents->contains(fn ($component) => $component->ComponentID === null)) {
                DB::table('payroll_component_t')
                    ->whereNull('ComponentID')
                    ->whereRaw(
                        'LOWER(TRIM(ComponentName)) IN ('.implode(',', array_fill(0, count($aliases), '?')).')',
                        $aliases
                    )
                    ->update(['IsAutomatic' => true]);
            }
        }

        $values['ComponentID'] = ((int) DB::table('payroll_component_t')->max('ComponentID')) + 1;
        DB::table('payroll_component_t')->insert($values);
    }
};
