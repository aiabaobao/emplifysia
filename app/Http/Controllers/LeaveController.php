<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveApplication;
 
class LeaveController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'LeaveTypeCode' => 'required|exists:leave_type_t,LeaveTypeCode',
            'StartDate'     => 'required|date',
            'EndDate'       => 'required|date|after_or_equal:StartDate',
            'Reason'        => 'required|string|min:5|max:255',
        ], [
            'EndDate.after_or_equal' => 'The end date cannot be earlier than the start date.',
        ]);

        $empId = session('user.id');

        $overlap = LeaveApplication::where('EmployeeID',$empId)
            ->whereIn('ApprovalStatus', ['Pending', 'Approved'])
            ->where(function ($q) use ($request) {$q->whereBetween('StartDate', [$request->StartDate,$request->EndDate])
                  ->orWhereBetween('EndDate', [$request->StartDate,$request->EndDate])
                  ->orWhere(function ($sub) use ($request) {
                      $sub->where('StartDate', '<=',$request->StartDate)
                          ->where('EndDate', '>=', $request->EndDate);
                  });
            })
            ->exists();

        if ($overlap) {
            return back()->withErrors(['leave' => 'You already have a pending or approved leave for the selected date(s).']);
        }

        $lastNum = LeaveApplication::selectRaw("MAX(CAST(SUBSTRING(LeaveCode, 4) AS UNSIGNED)) as max_num")
            ->value('max_num') ?? 0;
        $nextCode = 'LVA' . str_pad($lastNum + 1, 2, '0', STR_PAD_LEFT);

        LeaveApplication::create([
            'LeaveCode'      => $nextCode,
            'EmployeeID'     => $empId,
            'LeaveTypeCode'  => $request->LeaveTypeCode,
            'StartDate'      => $request->StartDate,
            'EndDate'        => $request->EndDate,
            'Reason'         => $request->Reason,
            'ApprovalStatus' => 'Pending',
        ]);

        return back()->with('success', "Leave application ({$nextCode}) submitted!");
    }

    public function updateStatus(Request $request,$leaveCode)
    {
        $request->validate([
            'status' => 'required|in:Approved,Rejected',
        ]);

        $leave = LeaveApplication::where('LeaveCode',$leaveCode)->firstOrFail();

        // Validation: Bawal nang baguhin ang leave kung na-Approved o na-Rejected na
        if ($leave->ApprovalStatus !== 'Pending') {
            return back()->withErrors(['leave' => "Leave {$leaveCode} is {$leave->ApprovalStatus} and cannot be changed."]);
        }

        $leave->update(['ApprovalStatus' =>$request->status]);

        return back()->with('success', "Leave {$leaveCode} marked as {$request->status}.");
    }
}