<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Position;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Services\PayrollRunService;

class AdminDashboardController extends Controller
{
    public function __construct(private PayrollRunService $payrollRunService)
    {
    }

    public function index(Request $request)
    {
        AttendanceController::autoTimeOutIfPastFive();

        $user = session('user');

        if (empty($user['is_head'])) {
            abort(403, 'Access Denied: The Admin Dashboard is restricted to Department Heads only.');
        }

        $deptCode      = $user['dept_code'];
        $isItHead      = ($deptCode === 'DPT02');
        $isHrHead      = ($deptCode === 'DPT01');
        $isFinanceHead = ($deptCode === 'DPT03');
        $today         = Carbon::today('Asia/Manila')->toDateString();

        $search          = $request->query('search');
        $deptFilter      = $request->query('dept_filter');
        $attDeptFilter   = $request->query('att_dept');
        $attStatusFilter = $request->query('att_status');
        $lvDeptFilter    = $request->query('lv_dept');
        $lvStatusFilter  = $request->query('lv_status');
        $salDeptFilter   = $request->query('sal_dept');
        $payStatusFilter = $request->query('pay_status');

        // 1. Employee Directory
        $canViewAllEmployees = ($isItHead || $isHrHead);
        $employees = Employee::with(['department', 'position'])
            ->when(!$canViewAllEmployees, fn($q) => $q->where('DeptCode', $deptCode))
            ->when($canViewAllEmployees && $deptFilter, fn($q) => $q->where('DeptCode', $deptFilter))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('EmployeeID', 'like', "%{$search}%")
                      ->orWhere('FirstName', 'like', "%{$search}%")
                      ->orWhere('LastName', 'like', "%{$search}%");
                });
            })
            ->orderBy('EmployeeID')
            ->get();

        $allEmployees = Employee::with('department')->orderBy('EmployeeID')->get();

        // 2. Attendance Logs (HR Head: all depts & dates; IT & Finance Heads: today only for own dept)
        $attendances = Attendance::with(['employee.department'])
            ->when(!$isHrHead, function ($q) use ($deptCode, $today) {
                $q->where('AttendanceDate', $today)
                  ->whereHas('employee', fn($emp) => $emp->where('DeptCode', $deptCode));
            })
            ->when($isHrHead && $attDeptFilter, function ($q) use ($attDeptFilter) {
                $q->whereHas('employee', fn($emp) => $emp->where('DeptCode', $attDeptFilter));
            })
            ->when($isHrHead && $attStatusFilter, fn($q) => $q->where('AttendanceStatus', $attStatusFilter))
            ->orderBy('AttendanceDate', 'desc')
            ->orderBy('TimeIn', 'desc')
            ->get();

        // 3. Leave Applications (HR Head DPT01 only)
        $leaves = $isHrHead
            ? LeaveApplication::with(['employee.department', 'leaveType'])
                ->when($lvDeptFilter, function ($q) use ($lvDeptFilter) {
                    $q->whereHas('employee', fn($emp) => $emp->where('DeptCode', $lvDeptFilter));
                })
                ->when($lvStatusFilter, fn($q) => $q->where('ApprovalStatus', $lvStatusFilter))
                ->orderBy('StartDate', 'desc')
                ->get()
            : collect();

        // 4. Finance Head: Payrolls, Basic Salaries, & Components
        $payrolls = Payroll::with(['employee.department'])
            ->when(!$isFinanceHead, function ($q) use ($deptCode) {
                $q->whereHas('employee', fn($emp) => $emp->where('DeptCode', $deptCode));
            })
            ->when($isFinanceHead && $payStatusFilter, fn($q) => $q->where('PayrollStatus', $payStatusFilter))
            ->orderBy('PayrollID', 'desc')
            ->get();

        $salaries = DB::table('employee_salary_t')
            ->join('employee_t', 'employee_salary_t.EmployeedID', '=', 'employee_t.EmployeeID')
            ->join('department_t', 'employee_t.DeptCode', '=', 'department_t.DeptCode')
            ->select(
                'employee_salary_t.*',
                'employee_t.FirstName',
                'employee_t.LastName',
                'employee_t.DeptCode',
                'department_t.DeptName'
            )
            ->when(!$isFinanceHead, fn($q) => $q->where('employee_t.DeptCode', $deptCode))
            ->when($isFinanceHead && $salDeptFilter, fn($q) => $q->where('employee_t.DeptCode', $salDeptFilter))
            ->orderBy('employee_salary_t.SalaryID', 'desc')
            ->get();

        $payrollItems = DB::table('payroll_item_t')
            ->join('payroll_t', 'payroll_item_t.PayrollID', '=', 'payroll_t.PayrollID')
            ->join('payroll_component_t', 'payroll_item_t.ComponentID', '=', 'payroll_component_t.ComponentID')
            ->join('employee_t', 'payroll_t.EmployeeID', '=', 'employee_t.EmployeeID')
            ->join('department_t', 'employee_t.DeptCode', '=', 'department_t.DeptCode')
            ->select(
                'payroll_item_t.PayrollID',
                'employee_t.EmployeeID',
                'employee_t.FirstName',
                'employee_t.LastName',
                'department_t.DeptName',
                'payroll_component_t.ComponentName',
                'payroll_component_t.ComponentType',
                'payroll_item_t.Amount'
            )
            ->when(!$isFinanceHead, fn($q) => $q->where('employee_t.DeptCode', $deptCode))
            ->orderBy('payroll_item_t.PayrollID', 'desc')
            ->get();

        $payrollComponents = DB::table('payroll_component_t')
            ->where('IsAutomatic', false)
            ->orderBy('ComponentType')
            ->orderBy('ComponentName')
            ->get();
        $leaveTypes = LeaveType::orderBy('LeaveName')->get();

        $stats = [
            'employees'      => $employees->count(),
            'present_today'  => $attendances->where('AttendanceDate', $today)->count(),
            'pending_leaves' => $isHrHead ? $leaves->where('ApprovalStatus', 'Pending')->count() : 0,
            'payrolls'       => $payrolls->count(),
        ];

        $departments = Department::all();
        $positions = Position::all();
        $permissions = json_decode(Storage::get('permissions.json'), true) ?? [];
        $passwordOverrides = Storage::exists('password_overrides.json')
            ? json_decode(Storage::get('password_overrides.json'), true)
            : [];

        return view('admin', compact(
            'employees', 'allEmployees', 'attendances', 'leaves', 'payrolls', 'salaries',
            'payrollItems', 'payrollComponents', 'leaveTypes', 'departments', 'positions', 'permissions',
            'passwordOverrides', 'search', 'deptFilter', 'attDeptFilter', 'attStatusFilter',
            'lvDeptFilter', 'lvStatusFilter', 'salDeptFilter', 'payStatusFilter', 'stats'
        ));
    }

    public function storeEmployee(Request $request)
    {
        if (session('user.dept_code') !== 'DPT02') {
            abort(403, 'Access Denied: Only the IT Head can add new employees.');
        }

        $request->validate([
            'EmployeeID'       => 'required|alpha_num|max:50|unique:employee_t,EmployeeID',
            'DeptCode'         => 'required|exists:department_t,DeptCode',
            'PositionCode'     => 'required|exists:position_t,PositionCode',
            'FirstName'        => 'required|string|max:50',
            'LastName'         => 'required|string|max:50',
            'BirthDate'        => 'required|date|before:-18 years',
            'Gender'           => 'required|in:Male,Female',
            'ContactNo'        => ['required', 'regex:/^09\d{9}$/'],
            'Email'            => 'required|email|max:50|unique:employee_t,Email',
            'Address'          => 'required|string|max:50',
            'DateHired'        => 'required|date|after_or_equal:BirthDate',
            'EmploymentStatus' => 'required|in:Regular,Probationary,Contractual,Inactive',
        ], [
            'EmployeeID.unique'        => 'This Employee ID already exists.',
            'BirthDate.before'         => 'The employee must be at least 18 years old.',
            'ContactNo.regex'          => 'Contact number must be a valid 11-digit Philippine mobile number (e.g., 09171234567).',
            'Email.unique'             => 'This email address is already registered to another employee.',
            'DateHired.after_or_equal' => 'Date Hired cannot be earlier than Birth Date.',
        ]);

        Employee::create($request->only([
            'EmployeeID', 'DeptCode', 'PositionCode', 'FirstName', 'LastName',
            'BirthDate', 'Gender', 'ContactNo', 'Email', 'Address', 'DateHired', 'EmploymentStatus'
        ]));

        return back()->with('success', "Employee {$request->EmployeeID} has been added successfully.");
    }

    public function updateEmployee(Request $request, $employeeId)
    {
        if (session('user.dept_code') !== 'DPT01') {
            abort(403, 'Access Denied: Only the HR Head is authorized to edit employee records.');
        }

        $employee = Employee::where('EmployeeID', $employeeId)->firstOrFail();

        $request->validate([
            'DeptCode'         => 'required|exists:department_t,DeptCode',
            'PositionCode'     => 'required|exists:position_t,PositionCode',
            'FirstName'        => 'required|string|max:50',
            'LastName'         => 'required|string|max:50',
            'BirthDate'        => 'required|date|before:-18 years',
            'Gender'           => 'required|in:Male,Female',
            'ContactNo'        => ['required', 'regex:/^09\d{9}$/'],
            'Email'            => "required|email|max:50|unique:employee_t,Email,{$employeeId},EmployeeID",
            'Address'          => 'required|string|max:50',
            'DateHired'        => 'required|date|after_or_equal:BirthDate',
            'EmploymentStatus' => 'required|in:Regular,Probationary,Contractual,Inactive',
        ], [
            'BirthDate.before'         => 'The employee must be at least 18 years old.',
            'ContactNo.regex'          => 'Contact number must be a valid 11-digit Philippine mobile number (e.g., 09171234567).',
            'Email.unique'             => 'This email address is already registered to another employee.',
            'DateHired.after_or_equal' => 'Date Hired cannot be earlier than Birth Date.',
        ]);

        $employee->update($request->only([
            'DeptCode', 'PositionCode', 'FirstName', 'LastName',
            'BirthDate', 'Gender', 'ContactNo', 'Email', 'Address', 'DateHired', 'EmploymentStatus'
        ]));

        return back()->with('success', "Employee {$employeeId} record has been updated successfully.");
    }

    public function updateEmployeePassword(Request $request)
    {
        if (session('user.dept_code') !== 'DPT02') {
            abort(403, 'Access Denied: Only the IT Head can reset or manage employee passwords.');
        }

        $request->validate([
            'EmployeeID'   => 'required|exists:employee_t,EmployeeID',
            'new_password' => 'nullable|string|min:4|max:100',
        ], [
            'EmployeeID.required' => 'Please select an employee first.',
            'new_password.min'    => 'Custom password must be at least 4 characters long.',
        ]);

        $overrides = Storage::exists('password_overrides.json')
            ? json_decode(Storage::get('password_overrides.json'), true)
            : [];

        if ($request->filled('new_password')) {
            $overrides[$request->EmployeeID] = $request->new_password;
            $msg = "Custom password has been set for {$request->EmployeeID}.";
        } else {
            unset($overrides[$request->EmployeeID]);
            $msg = "Password for {$request->EmployeeID} has been reset to default (LastName + BirthDate).";
        }

        Storage::put('password_overrides.json', json_encode($overrides, JSON_PRETTY_PRINT));
        return back()->with('success', $msg);
    }

    public function storeSalary(Request $request)
    {
        if (session('user.dept_code') !== 'DPT03') {
            abort(403, 'Access Denied: Only the Finance Head can add basic salary records.');
        }

        $request->validate([
            'EmployeeID'    => 'required|exists:employee_t,EmployeeID',
            'BasicSalary'   => 'required|numeric|min:1',
            'EffectiveDate' => 'required|date',
            'EndDate'       => 'nullable|date|after_or_equal:EffectiveDate',
        ], [
            'BasicSalary.min'        => 'Basic salary must be greater than 0.',
            'EndDate.after_or_equal' => 'End Date cannot be earlier than Effective Date.',
        ]);

        if (!$request->filled('EndDate')) {
            DB::table('employee_salary_t')
                ->where('EmployeedID', $request->EmployeeID)
                ->where(function ($query) {
                    $query->whereNull('EndDate')
                        ->orWhere('EndDate', '');
                })
                ->update(['EndDate' => $request->EffectiveDate]);
        }

        $nextSalaryId = ((int) DB::table('employee_salary_t')->max('SalaryID')) + 1;

        DB::table('employee_salary_t')->insert([
            'SalaryID'      => $nextSalaryId,
            'EmployeedID'   => $request->EmployeeID,
            'BasicSalary'   => $request->BasicSalary,
            'EffectiveDate' => $request->EffectiveDate,
            'EndDate'       => $request->EndDate,
        ]);

        foreach (Payroll::where('EmployeeID', $request->EmployeeID)
            ->where('PayrollStatus', 'Pending')
            ->get() as $payroll) {
            $this->recalculatePayrollTotals($payroll);
        }

        return back()->with('success', "Basic salary for {$request->EmployeeID} has been saved successfully.");
    }

    public function storePayroll(Request $request)
    {
        if (session('user.dept_code') !== 'DPT03') {
            abort(403, 'Access Denied: Only the Finance Head can encode payroll records.');
        }

        $request->validate([
            'EmployeeID'     => 'required|exists:employee_t,EmployeeID',
            'PayPeriodStart' => 'required|date',
            'PayPeriodEnd'   => 'required|date|after_or_equal:PayPeriodStart',
            'PaymentDate'    => 'required|date',
            'PayrollStatus'  => 'required|in:Pending,Processed,Released',
        ], [
            'PayPeriodEnd.after_or_equal' => 'Pay Period End cannot be earlier than Pay Period Start.',
        ]);

        $periodStart = Carbon::parse($request->PayPeriodStart);
        $periodEnd = Carbon::parse($request->PayPeriodEnd);
        $isFullMonth = $periodStart->day === 1
            && $periodStart->format('Y-m') === $periodEnd->format('Y-m')
            && $periodEnd->day === $periodEnd->daysInMonth;
        $isFirstHalf = $periodStart->day === 1
            && $periodStart->format('Y-m') === $periodEnd->format('Y-m')
            && $periodEnd->day === 15;
        $isSecondHalf = $periodStart->day === 16
            && $periodStart->format('Y-m') === $periodEnd->format('Y-m')
            && $periodEnd->day === $periodEnd->daysInMonth;

        if (! $isFullMonth && ! $isFirstHalf && ! $isSecondHalf) {
            return back()->withErrors([
                'payroll' => 'Use a full calendar month, the 1st-15th, or the 16th through the last day of the month.',
            ])->withInput();
        }

        $overlappingPayroll = Payroll::where('EmployeeID', $request->EmployeeID)
            ->where('PayPeriodStart', '<=', $request->PayPeriodEnd)
            ->where('PayPeriodEnd', '>=', $request->PayPeriodStart)
            ->exists();

        if ($overlappingPayroll) {
            return back()->withErrors([
                'payroll' => "A payroll record already overlaps this employee's selected pay period.",
            ])->withInput();
        }

        $basicSalary = $this->applicableBasicSalary(
            $request->EmployeeID,
            $request->PayPeriodEnd
        );

        if ($basicSalary === null) {
            return back()->withErrors([
                'payroll' => 'No applicable basic salary exists for this employee on the pay period end date.'
            ]);
        }

        $nextPayrollId = (Payroll::max('PayrollID') ?? 1000) + 1;

        DB::transaction(function () use ($request, $nextPayrollId): void {
            $payroll = Payroll::create([
                'PayrollID'       => $nextPayrollId,
                'EmployeeID'      => $request->EmployeeID,
                'PayPeriodStart'  => $request->PayPeriodStart,
                'PayPeriodEnd'    => $request->PayPeriodEnd,
                'GrossPay'        => 0,
                'TotalDeductions' => 0,
                'NetPay'           => 0,
                'PaymentDate'     => $request->PaymentDate,
                'PayrollStatus'   => $request->PayrollStatus,
                'PayrollRunDate'  => Carbon::now('Asia/Manila')->toDateString(),
            ]);

            $this->recalculatePayrollTotals($payroll);
        });

        return back()->with('success', "Payroll #{$nextPayrollId} created with automatic statutory deductions.");
    }

    public function updatePayroll(Request $request, $payrollId)
    {
        if (session('user.dept_code') !== 'DPT03') {
            abort(403, 'Access Denied: Only the Finance Head can update payroll records.');
        }

        $payroll = Payroll::where('PayrollID', $payrollId)->firstOrFail();

        $request->validate([
            'PaymentDate'   => 'required|date',
            'PayrollStatus' => 'required|in:Pending,Processed,Released',
        ]);

        $payroll->update([
            'PaymentDate'   => $request->PaymentDate,
            'PayrollStatus' => $request->PayrollStatus,
        ]);

        return back()->with('success', "Payroll #{$payrollId} payment date and status updated successfully.");
    }

    public function storePayrollItem(Request $request)
    {
        if (session('user.dept_code') !== 'DPT03') {
            abort(403, 'Access Denied: Only the Finance Head can add payroll component items.');
        }

        $request->validate([
            'PayrollID'   => 'required|exists:payroll_t,PayrollID',
            'ComponentID' => 'required|exists:payroll_component_t,ComponentID',
            'Amount'      => 'required|numeric|min:0.01',
        ], [
            'PayrollID.required'   => 'Please select a valid Payroll ID.',
            'ComponentID.required' => 'Please select an earning or deduction component.',
            'Amount.min'           => 'Component amount must be greater than 0.',
        ]);

        $component = DB::table('payroll_component_t')
            ->where('ComponentID', $request->ComponentID)
            ->first();

        if ($component && strcasecmp(trim($component->ComponentName), 'Basic Salary') === 0) {
            return back()->withErrors([
                'payrollItem' => 'Basic Salary must come from the employee salary record and cannot be added as a payroll component.'
            ]);
        }

        if ($component && $component->IsAutomatic) {
            return back()->withErrors([
                'payrollItem' => 'Statutory deductions are calculated automatically and cannot be added manually.'
            ]);
        }

        $payroll = Payroll::where('PayrollID', $request->PayrollID)->firstOrFail();
        $basicSalary = $this->applicableBasicSalary($payroll->EmployeeID, $payroll->PayPeriodEnd);

        if ($basicSalary === null) {
            return back()->withErrors([
                'payrollItem' => 'No applicable basic salary exists for this employee on the pay period end date.'
            ]);
        }

        $insertData = [
            'PayrollID'   => $request->PayrollID,
            'ComponentID' => $request->ComponentID,
            'Amount'      => $request->Amount,
        ];

        if (Schema::hasColumn('payroll_item_t', 'PayrollItemID')) {
            $insertData['PayrollItemID'] = ((int) DB::table('payroll_item_t')->max('PayrollItemID')) + 1;
        }

        DB::table('payroll_item_t')->insert($insertData);
        $this->recalculatePayrollTotals($payroll);

        return back()->with('success', "Component added to Payroll #{$request->PayrollID}. Gross Pay, Deductions, and Net Pay updated.");
    }

    public function updateLeaveTypePayStatus(Request $request, $leaveTypeCode)
    {
        if (session('user.dept_code') !== 'DPT01') {
            abort(403, 'Access Denied: Only the HR Head can configure leave pay treatment.');
        }

        $request->validate([
            'IsPaid' => 'required|boolean',
        ]);

        $leaveType = LeaveType::where('LeaveTypeCode', $leaveTypeCode)->firstOrFail();
        DB::table('leave_type_t')
            ->where('LeaveTypeCode', $leaveType->LeaveTypeCode)
            ->update(['IsPaid' => $request->boolean('IsPaid')]);

        return back()->with('success', "Pay treatment for {$leaveType->LeaveName} updated.");
    }

    private function applicableBasicSalary($employeeId, $payPeriodEnd): ?float
    {
        $salary = DB::table('employee_salary_t')
            ->where('EmployeedID', $employeeId)
            ->where('EffectiveDate', '<=', $payPeriodEnd)
            ->where(function ($query) use ($payPeriodEnd) {
                $query->whereNull('EndDate')
                    ->orWhere('EndDate', '')
                    ->orWhere('EndDate', '>=', $payPeriodEnd);
            })
            ->orderByDesc('EffectiveDate')
            ->orderByDesc('SalaryID')
            ->first();

        return $salary ? (float) preg_replace('/[^0-9.-]/', '', $salary->BasicSalary) : null;
    }

    private function recalculatePayrollTotals(Payroll $payroll): bool
    {
        $this->payrollRunService->recalculate($payroll);

        return true;
    }

    public function storeDepartment(Request $request)
    {
        $request->validate([
            'DeptCode' => 'required|alpha_num|max:50|unique:department_t,DeptCode',
            'DeptName' => 'required|string|max:50',
        ], [
            'DeptCode.unique' => 'This Department Code already exists.',
        ]);

        Department::create($request->only('DeptCode', 'DeptName'));
        return back()->with('success', 'New department has been added successfully.');
    }

    public function updatePermissions(Request $request)
    {
        $current = json_decode(Storage::get('permissions.json'), true) ?? [];
        $submitted = $request->input('perms', []);

        foreach ($current as $dept => $flags) {
            if ($dept === 'DPT02') {
                continue;
            }
            foreach ($flags as $key => $val) {
                $current[$dept][$key] = isset($submitted[$dept][$key]);
            }
        }

        Storage::put('permissions.json', json_encode($current, JSON_PRETTY_PRINT));
        return back()->with('success', 'Department permissions updated successfully! Changes will take effect upon next login.');
    }
}