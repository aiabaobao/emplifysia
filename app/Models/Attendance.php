<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $table = 'attendance_t';
    protected $primaryKey = 'AttendanceCode';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = [
        'AttendanceCode', 'EmployeeID', 'PayrollID', 'LeaveCode', 'AttendanceDate', 'TimeIn', 'TimeOut', 'AttendanceStatus'
    ];

    public function employee() {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'EmployeeID');
    }
}
 