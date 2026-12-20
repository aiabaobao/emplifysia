<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $updated = DB::table('payroll_component_t')
            ->where('RuleCode', 'late_tardy')
            ->where('EffectiveFrom', '2026-12-20')
            ->update(['EffectiveFrom' => '2026-11-01']);

        if ($updated !== 1) {
            throw new RuntimeException('Expected exactly one tardiness rule to backdate.');
        }
    }

    public function down(): void
    {
        $updated = DB::table('payroll_component_t')
            ->where('RuleCode', 'late_tardy')
            ->where('EffectiveFrom', '2026-11-01')
            ->update(['EffectiveFrom' => '2026-12-20']);

        if ($updated !== 1) {
            throw new RuntimeException('Expected exactly one tardiness rule to restore.');
        }
    }
};
