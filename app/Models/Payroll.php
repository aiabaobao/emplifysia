<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $table = 'payroll_t';
    protected $primaryKey = 'PayrollID';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'PayrollID',
        'EmployeeID',
        'PayPeriodStart',
        'PayPeriodEnd',
        'GrossPay',
        'TotalDeductions',
        'NetPay',
        'PaymentDate',
        'PayrollStatus',
        'PayrollRunDate',
    ]; 

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'EmployeeID');
    }
}
