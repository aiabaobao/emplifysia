<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payroll_t', 'PayrollRunDate')) {
            Schema::table('payroll_t', function (Blueprint $table) {
                $table->date('PayrollRunDate')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payroll_t', 'PayrollRunDate')) {
            Schema::table('payroll_t', function (Blueprint $table) {
                $table->dropColumn('PayrollRunDate');
            });
        }
    }
};
