<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends Model
{
    protected $table = 'leave_application_t';
    protected $primaryKey = 'LeaveCode';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'LeaveCode', 'EmployeeID', 'LeaveTypeCode', 'StartDate', 'EndDate', 'TotalDays', 'Reason', 'ApprovalStatus'
    ];

    public function employee() {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'EmployeeID');
    }
    public function leaveType() {
        return $this->belongsTo(LeaveType::class, 'LeaveTypeCode', 'LeaveTypeCode');
    }
}
 