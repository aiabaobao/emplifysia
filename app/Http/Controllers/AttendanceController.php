<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public static function autoTimeOutIfPastFive(): void
    {
        $now = Carbon::now('Asia/Manila');

        if ($now->format('H:i:s') < '17:00:00') {
            return;
        }

        Attendance::where('AttendanceDate', $now->toDateString())
            ->whereNotNull('TimeIn')
            ->whereNull('TimeOut')
            ->where('TimeIn', '<', '17:00:00')
            ->update(['TimeOut' => '17:00:00']);
    }

    public function timeIn()
    {
        $empId = session('user.id');
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();

        // Validation: Bawal mag-Time In kung nakapag-Time In na ngayong araw
        $existing = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        if ($existing) {
            return back()->withErrors(['attendance' => 'Nakapag-Time In ka na ngayong araw (' . $existing->TimeIn . ').']);
        }

        $nextCode = (Attendance::max('AttendanceCode') ?? 100) + 1;
        $status = $now->format('H:i:s') > '08:15:00' ? 'Late' : 'Present';

        Attendance::create([
            'AttendanceCode'   => $nextCode,
            'EmployeeID'       => $empId,
            'AttendanceDate'   => $today,
            'TimeIn'           => $now->format('H:i:s'),
            'TimeOut'          => null,
            'AttendanceStatus' => $status,
        ]);

        return back()->with('success', "Time In recorded ({$status}) at " . $now->format('h:i A'));
    }

    public function timeOut()
    {
        $empId = session('user.id');
        $now = Carbon::now('Asia/Manila');
        $today = $now->toDateString();

        $attendance = Attendance::where('EmployeeID', $empId)
            ->where('AttendanceDate', $today)
            ->first();

        // Validation 1: Bawal mag-Time Out kung walang Time In today
        if (!$attendance) {
            return back()->withErrors(['attendance' => 'You need to Time In first before you can Time Out.']);
        }

        // Validation 2: Bawal mag-Time Out nang dalawang beses
        if ($attendance->TimeOut !== null) {
            return back()->withErrors(['attendance' => 'You have already clocked out today (' . $attendance->TimeOut . ').']);
        }

        $timeOut = $now->format('H:i:s');
        $attendance->update(['TimeOut' => $timeOut]);

        return back()->with('success', 'Time Out recorded at ' . $now->format('h:i A'));
    }
}
