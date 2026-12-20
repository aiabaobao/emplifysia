<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Employee;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $roleType =$request->query('type', 'employee');
        return view('login', compact('roleType'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string|max:50',
            'password'    => 'required|string|max:100',
        ]);

        $employee = Employee::with(['department', 'position'])
            ->where('EmployeeID', $request->employee_id)
            ->first();

        if (!$employee) {
            return back()->withErrors(['login' => 'Invalid Employee ID or Password.']);
        }

        // Security Validation: I-block ang login kung Inactive, Resigned, o Terminated na
        if (in_array($employee->EmploymentStatus, ['Inactive', 'Resigned', 'Terminated'])) {
            return back()->withErrors(['login' => 'Your account is inactive. Please contact IT Admin.']);
        }

        // Check kung may custom password override mula sa IT Head; kung wala, LastName + BirthDate
        $overrides = Storage::exists('password_overrides.json')
            ? json_decode(Storage::get('password_overrides.json'), true)
            : [];

        $expectedPassword = $overrides[$employee->EmployeeID] ?? ($employee->LastName .$employee->BirthDate);

        if ($request->password !==$expectedPassword) {
            return back()->withErrors(['login' => 'Invalid Employee ID or Password.']);
        }

        // EMP01 = HR Head (DPT01), EMP02 = IT Head (DPT02), EMP04 = Finance Head (DPT03)
        $deptHeads = ['EMP01', 'EMP02', 'EMP04'];
        $isHead = in_array($employee->EmployeeID, $deptHeads);$allPermissions = json_decode(Storage::get('permissions.json'), true);

        session([
            'user' => [
                'id'          => $employee->EmployeeID,
                'name'        => $employee->FirstName . ' ' .$employee->LastName,
                'dept_code'   => $employee->DeptCode,
                'dept_name'   => $employee->department->DeptName ?? $employee->DeptCode,
                'pos_code'    => $employee->PositionCode,
                'is_head'     => $isHead,
                'permissions' => $isHead ? ($allPermissions[$employee->DeptCode] ?? []) : []
            ]
        ]);

        if ($isHead &&$request->role_type === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('employee.portal');
    }

    public function logout()
    {
        session()->forget('user');
        return redirect()->route('home');
    }
}