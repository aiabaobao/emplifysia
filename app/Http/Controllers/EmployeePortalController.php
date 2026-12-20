<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Services\PayrollRunService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeePortalController extends Controller
{
    public function index(PayrollRunService $payrollRunService)
    {
        $empId = session('user.id');
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();

        $todayAttendance = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        $isBeforeEight = $now->format('H:i:s') < '08:00:00';
        $isAfterFive = $now->format('H:i:s') >= '17:00:00';
        $canTimeIn = ! $todayAttendance && ! $isBeforeEight && ! $isAfterFive;
        $canTimeOut = $todayAttendance
            && $todayAttendance->TimeOut === null
            && ! $isAfterFive;

        $attendances = Attendance::where('EmployeeID', $empId)
            ->orderBy('AttendanceDate', 'desc')
            ->get();

        $leaves = LeaveApplication::with('leaveType')
            ->where('EmployeeID', $empId)
            ->orderBy('StartDate', 'desc')
            ->get();

        $payrolls = Payroll::where('EmployeeID', $empId)
            ->orderBy('PayrollID', 'desc')
            ->get();

        $payrollItems = DB::table('payroll_item_t')
            ->join('payroll_component_t', 'payroll_item_t.ComponentID', '=', 'payroll_component_t.ComponentID')
            ->whereIn('payroll_item_t.PayrollID', $payrolls->pluck('PayrollID'))
            ->orderBy('payroll_component_t.ComponentType')
            ->orderBy('payroll_component_t.ComponentName')
            ->get([
                'payroll_item_t.PayrollID',
                'payroll_item_t.Amount',
                'payroll_component_t.ComponentName',
                'payroll_component_t.ComponentType',
            ])
            ->groupBy('PayrollID');

        foreach ($payrolls as $payroll) {
            $items = $payrollItems->get($payroll->PayrollID, collect());
            $payroll->setAttribute('BasicPay', $payrollRunService->basicPayForPeriod($payroll));
            $payroll->setAttribute('EarningsItems', $items->filter(
                fn ($item) => strtolower(trim($item->ComponentType)) !== 'deduction'
            )->values());
            $payroll->setAttribute('DeductionItems', $items->filter(
                fn ($item) => strtolower(trim($item->ComponentType)) === 'deduction'
            )->values());
        }

        $leaveTypes = LeaveType::all();

        return view('employee', compact(
            'todayAttendance',
            'attendances',
            'leaves',
            'payrolls',
            'leaveTypes',
            'canTimeIn',
            'canTimeOut',
            'isBeforeEight',
            'isAfterFive'
        ));
    }
}
