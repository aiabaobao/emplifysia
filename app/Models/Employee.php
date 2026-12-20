<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'employee_t';
    protected $primaryKey = 'EmployeeID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = [
        'EmployeeID', 'DeptCode', 'PositionCode', 'FirstName', 'LastName',
        'BirthDate', 'Gender', 'ContactNo', 'Email', 'Address', 'DateHired', 'EmploymentStatus'
    ];

    public function department() {
        return $this->belongsTo(Department::class, 'DeptCode', 'DeptCode');
    }
    public function position() {
        return $this->belongsTo(Position::class, 'PositionCode', 'PositionCode');
    }
} 
