<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $table = 'leave_type_t';
    protected $primaryKey = 'LeaveTypeCode';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
}
 