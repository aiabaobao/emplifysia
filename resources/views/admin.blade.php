<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Emplify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7fb; color: #1e293b; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .topbar { background-color: #244c7c; border-bottom: 1px solid #1b3a60; }
        .brand-badge { background-color: rgba(255, 255, 255, 0.16); padding: 5px 9px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; }
        .panel { background: #ffffff; border: 1px solid #dce5f2; border-radius: 8px; }
        .stat-box { background: #ffffff; border: 1px solid #dce5f2; border-left: 4px solid #244c7c; border-radius: 8px; }
        .panel-title { color: #244c7c; font-size: 1.02rem; font-weight: 600; }
        .table thead th { background-color: #eef3fa; color: #244c7c; font-weight: 600; font-size: 0.84rem; }
        .accordion-button:not(.collapsed) { background-color: #eef3fa; color: #244c7c; box-shadow: none; }
        .accordion-button { background-color: #f8fafd; color: #1e293b; font-size: 0.92rem; }
    </style>
</head>
<body>
@php
    $deptCode      = session('user.dept_code');
    $isItHead      = ($deptCode === 'DPT02');
    $isHrHead      = ($deptCode === 'DPT01');
    $isFinanceHead = ($deptCode === 'DPT03');
    $canViewAllEmp = ($isItHead || $isHrHead);
@endphp

<nav class="navbar navbar-dark topbar px-4 py-2">
    <span class="navbar-brand fs-6 fw-semibold d-flex align-items-center gap-2 mb-0">
        <span class="brand-badge"><i class="bi bi-building-check"></i></span>
        <span>Emplify Admin &middot; {{ session('user.dept_name') }} ({{ $deptCode }}) Head &mdash; {{ session('user.name') }}</span>
    </span>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-sm btn-outline-light d-flex align-items-center gap-1">
            <i class="bi bi-box-arrow-right"></i> Logout
        </button>
    </form>
</nav>

<div class="container my-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-box p-3">
                <div class="text-muted small text-uppercase fw-semibold">{{ $canViewAllEmp ? 'Total Employees' : 'Dept Employees' }}</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['employees'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-box p-3">
                <div class="text-muted small text-uppercase fw-semibold">Logs Today</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['present_today'] }}</div>
            </div>
        </div>
        @if($isHrHead)
        <div class="col-6 col-md-3">
            <div class="stat-box p-3">
                <div class="text-muted small text-uppercase fw-semibold">Pending Leaves</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['pending_leaves'] }}</div>
            </div>
        </div>
        @endif
        <div class="col-6 col-md-3">
            <div class="stat-box p-3">
                <div class="text-muted small text-uppercase fw-semibold">Payroll Records</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['payrolls'] }}</div>
            </div>
        </div>
    </div>

    <!-- 1. Employee Directory -->
    <div class="panel p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="panel-title mb-0">
                    Employee Directory
                    <span class="text-muted fw-normal small ms-1">
                        ({{ $canViewAllEmp ? 'All Departments' : session('user.dept_name') . ' Only' }})
                    </span>
                </h2>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width: 180px;" placeholder="Search Name or ID">

                    @if($canViewAllEmp)
                    <select name="dept_filter" class="form-select form-select-sm" style="width: 190px;">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->DeptCode }}" {{ $deptFilter === $d->DeptCode ? 'selected' : '' }}>
                                {{ $d->DeptName }}
                            </option>
                        @endforeach
                    </select>
                    @endif

                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    @if($search || $deptFilter)
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>

                @if($isItHead)
                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">+ Add Employee</button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Birth Date</th>
                        <th>Gender</th>
                        <th>Contact No</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Date Hired</th>
                        <th>Status</th>
                        @if($isHrHead)
                        <th>Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                    <tr>
                        <td><strong>{{ $emp->EmployeeID }}</strong></td>
                        <td>{{ $emp->FirstName }} {{ $emp->LastName }}</td>
                        <td>{{ $emp->department->DeptName ?? $emp->DeptCode }}</td>
                        <td>{{ $emp->position->PositionName ?? $emp->PositionCode }}</td>
                        <td>{{ $emp->BirthDate }}</td>
                        <td>{{ $emp->Gender }}</td>
                        <td>{{ $emp->ContactNo }}</td>
                        <td>{{ $emp->Email }}</td>
                        <td>{{ $emp->Address }}</td>
                        <td>{{ $emp->DateHired }}</td>
                        <td>
                            @php
                                $statusBadge = match($emp->EmploymentStatus) {
                                    'Regular'      => 'bg-success',
                                    'Probationary' => 'bg-warning text-dark',
                                    'Contractual'  => 'bg-info text-dark',
                                    'Inactive'     => 'bg-danger',
                                    default        => 'bg-secondary',
                                };
                            @endphp
                            <span class="badge {{ $statusBadge }}">
                                {{ $emp->EmploymentStatus }}
                            </span>
                        </td>
                        @if($isHrHead)
                        <td>
                            <button class="btn btn-warning btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->EmployeeID }}">Edit</button>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="{{ $isHrHead ? 12 : 11 }}" class="text-center text-muted py-3">No employees found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- IT Head Only: Add Employee Modal & Manage Passwords -->
    @if($isItHead)
        <div class="modal fade" id="addEmployeeModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ route('admin.emp.store') }}" class="modal-content" onsubmit="return confirm('Add this new employee to the directory?')">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title fs-6 fw-bold">Add New Employee</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body row g-2">
                        <div class="col-md-4"><label class="form-label small">Employee ID</label><input type="text" name="EmployeeID" class="form-control form-control-sm" placeholder="e.g. EMP07" required></div>
                        <div class="col-md-4">
                            <label class="form-label small">Department</label>
                            <select name="DeptCode" class="form-select form-select-sm" required>
                                @foreach($departments as $d)<option value="{{ $d->DeptCode }}">{{ $d->DeptName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Position</label>
                            <select name="PositionCode" class="form-select form-select-sm" required>
                                @foreach($positions as $p)<option value="{{ $p->PositionCode }}">{{ $p->PositionName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small">First Name</label><input type="text" name="FirstName" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Last Name</label><input type="text" name="LastName" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small">Birth Date</label><input type="date" name="BirthDate" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small">Gender</label>
                            <select name="Gender" class="form-select form-select-sm" required>
                                <option value="Male">Male</option><option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small">Contact No (09XXXXXXXXX)</label><input type="text" name="ContactNo" class="form-control form-control-sm" placeholder="09171234567" required></div>
                        <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="Email" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Address</label><input type="text" name="Address" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Date Hired</label><input type="date" name="DateHired" class="form-control form-control-sm" required></div>
                        <div class="col-md-6">
                            <label class="form-label small">Employment Status</label>
                            <select name="EmploymentStatus" class="form-select form-select-sm" required>
                                <option value="Regular">Regular</option>
                                <option value="Probationary">Probationary</option>
                                <option value="Contractual">Contractual</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-success btn-sm">Save Employee</button></div>
                </form>
            </div>
        </div>

        <div class="panel p-3 mb-4">
            <h2 class="panel-title mb-1">Manage / Reset Employee Passwords</h2>
            <p class="small text-muted mb-2">Set a custom password or leave the password field blank to reset to default (<code>LastName + BirthDate</code>).</p>
            <form method="POST" action="{{ route('admin.emp.password') }}" class="row g-2" onsubmit="return confirm('Apply password update for this employee?')">
                @csrf
                <div class="col-md-4">
                    <select name="EmployeeID" class="form-select form-select-sm" required>
                        <option value="">-- Select Employee --</option>
                        @foreach($allEmployees as $emp)
                            <option value="{{ $emp->EmployeeID }}">
                                {{ $emp->EmployeeID }} - {{ $emp->FirstName }} {{ $emp->LastName }} ({{ $emp->department->DeptName ?? $emp->DeptCode }})
                                {{ isset($passwordOverrides[$emp->EmployeeID]) ? '[Custom]' : '[Default]' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="new_password" class="form-control form-control-sm" placeholder="New Custom Password (leave blank to reset)">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-dark btn-sm w-100">Update / Reset Password</button>
                </div>
            </form>
        </div>
    @endif

    <!-- HR Head Only: Edit Employee Modals -->
    @if($isHrHead)
        @foreach($employees as $emp)
        <div class="modal fade" id="editEmpModal{{ $emp->EmployeeID }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ route('admin.emp.update', $emp->EmployeeID) }}" class="modal-content" onsubmit="return confirm('Save changes for employee {{ $emp->EmployeeID }}?')">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title fs-6 fw-bold">Edit Employee: {{ $emp->EmployeeID }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body row g-2">
                        <div class="col-md-6">
                            <label class="form-label small">Department</label>
                            <select name="DeptCode" class="form-select form-select-sm" required>
                                @foreach($departments as $d)<option value="{{ $d->DeptCode }}" {{ $emp->DeptCode === $d->DeptCode ? 'selected' : '' }}>{{ $d->DeptName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Position</label>
                            <select name="PositionCode" class="form-select form-select-sm" required>
                                @foreach($positions as $p)<option value="{{ $p->PositionCode }}" {{ $emp->PositionCode === $p->PositionCode ? 'selected' : '' }}>{{ $p->PositionName }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small">First Name</label><input type="text" name="FirstName" value="{{ $emp->FirstName }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Last Name</label><input type="text" name="LastName" value="{{ $emp->LastName }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small">Birth Date</label><input type="date" name="BirthDate" value="{{ $emp->BirthDate }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4">
                            <label class="form-label small">Gender</label>
                            <select name="Gender" class="form-select form-select-sm" required>
                                <option value="Male" {{ $emp->Gender === 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ $emp->Gender === 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small">Contact No (09XXXXXXXXX)</label><input type="text" name="ContactNo" value="{{ $emp->ContactNo }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="Email" value="{{ $emp->Email }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Address</label><input type="text" name="Address" value="{{ $emp->Address }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small">Date Hired</label><input type="date" name="DateHired" value="{{ $emp->DateHired }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6">
                            <label class="form-label small">Employment Status</label>
                            <select name="EmploymentStatus" class="form-select form-select-sm" required>
                                <option value="Regular" {{ $emp->EmploymentStatus === 'Regular' ? 'selected' : '' }}>Regular</option>
                                <option value="Probationary" {{ $emp->EmploymentStatus === 'Probationary' ? 'selected' : '' }}>Probationary</option>
                                <option value="Contractual" {{ $emp->EmploymentStatus === 'Contractual' ? 'selected' : '' }}>Contractual</option>
                                <option value="Inactive" {{ $emp->EmploymentStatus === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Employee</button></div>
                </form>
            </div>
        </div>
        @endforeach
    @endif

    <!-- 2. Attendance Logs -->
    @if($isHrHead || session('user.permissions.view_attendance'))
    <div class="panel p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="panel-title mb-0">
                {{ $isHrHead ? 'Attendance Logs (All Departments)' : "Today's Attendance Logs (" . now('Asia/Manila')->format('M d, Y') . ")" }}
            </h2>

            @if($isHrHead)
            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2">
                <select name="att_dept" class="form-select form-select-sm" style="width: 180px;">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->DeptCode }}" {{ $attDeptFilter === $d->DeptCode ? 'selected' : '' }}>{{ $d->DeptName }}</option>
                    @endforeach
                </select>
                <select name="att_status" class="form-select form-select-sm" style="width: 160px;">
                    <option value="">All Statuses</option>
                    <option value="Present" {{ $attStatusFilter === 'Present' ? 'selected' : '' }}>Present</option>
                    <option value="Late" {{ $attStatusFilter === 'Late' ? 'selected' : '' }}>Late</option>
                    <option value="Early Out" {{ $attStatusFilter === 'Early Out' ? 'selected' : '' }}>Early Out</option>
                    <option value="Absent" {{ $attStatusFilter === 'Absent' ? 'selected' : '' }}>Absent</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if($attDeptFilter || $attStatusFilter)
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                    <tr>
                        <td>{{ $att->AttendanceDate }}</td>
                        <td>{{ $att->employee->FirstName ?? '' }} {{ $att->employee->LastName ?? $att->EmployeeID }}</td>
                        <td>{{ $att->employee->department->DeptName ?? '-' }}</td>
                        <td>{{ $att->TimeIn ?? '-' }}</td>
                        <td>{{ $att->TimeOut ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $att->AttendanceStatus === 'Present' ? 'bg-success' : ($att->AttendanceStatus === 'Late' ? 'bg-danger' : ($att->AttendanceStatus === 'Early Out' ? 'bg-warning text-dark' : 'bg-secondary')) }}">
                                {{ $att->AttendanceStatus }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">
                            {{ $isHrHead ? 'No attendance logs found.' : 'No attendance logs recorded for your department today.' }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- 3. Leave Applications (HR Head DPT01 Only) -->
    @if($isHrHead)
    <div class="panel p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="panel-title mb-0">Leave Applications (All Departments)</h2>

            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2">
                <select name="lv_dept" class="form-select form-select-sm" style="width: 180px;">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->DeptCode }}" {{ $lvDeptFilter === $d->DeptCode ? 'selected' : '' }}>{{ $d->DeptName }}</option>
                    @endforeach
                </select>
                <select name="lv_status" class="form-select form-select-sm" style="width: 160px;">
                    <option value="">All Statuses</option>
                    <option value="Pending" {{ $lvStatusFilter === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Approved" {{ $lvStatusFilter === 'Approved' ? 'selected' : '' }}>Approved</option>
                    <option value="Rejected" {{ $lvStatusFilter === 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if($lvDeptFilter || $lvStatusFilter)
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Dates</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaves as $lv)
                    <tr>
                        <td>{{ $lv->LeaveCode }}</td>
                        <td>{{ $lv->employee->FirstName ?? '' }} {{ $lv->employee->LastName ?? $lv->EmployeeID }}</td>
                        <td>{{ $lv->employee->department->DeptName ?? '-' }}</td>
                        <td>{{ $lv->leaveType->LeaveName ?? $lv->LeaveTypeCode }}</td>
                        <td>{{ $lv->StartDate }} to {{ $lv->EndDate }}</td>
                        <td>{{ $lv->Reason }}</td>
                        <td>
                            <span class="badge {{ $lv->ApprovalStatus === 'Approved' ? 'bg-success' : ($lv->ApprovalStatus === 'Rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                {{ $lv->ApprovalStatus }}
                            </span>
                        </td>
                        <td>
                            @if($lv->ApprovalStatus === 'Pending')
                            <form method="POST" action="{{ route('admin.leave.status', $lv->LeaveCode) }}" class="d-inline" onsubmit="return confirm('Update the status of leave {{ $lv->LeaveCode }}?')">
                                @csrf
                                <button name="status" value="Approved" class="btn btn-success btn-sm py-0 px-2">Approve</button>
                                <button name="status" value="Rejected" class="btn btn-danger btn-sm py-0 px-2">Reject</button>
                            </form>
                            @else
                            <span class="text-muted small">Processed</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">No leave applications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel p-3 mb-4">
        <h3 class="panel-title mb-1">Leave Pay Treatment</h3>
        <p class="small text-muted">Approved leave marked unpaid reduces prorated salary. Leave types default to paid until you change them here.</p>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead>
                    <tr>
                        <th>Leave Type</th>
                        <th>Pay Treatment</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($leaveTypes as $leaveType)
                    <tr>
                        <td>{{ $leaveType->LeaveName }} ({{ $leaveType->LeaveTypeCode }})</td>
                        <td>
                            <form method="POST" action="{{ route('admin.leave-type.pay-status', $leaveType->LeaveTypeCode) }}" class="d-flex align-items-center gap-2">
                                @csrf
                                <select name="IsPaid" class="form-select form-select-sm" style="max-width: 150px;">
                                    <option value="1" {{ $leaveType->IsPaid ? 'selected' : '' }}>Paid</option>
                                    <option value="0" {{ !$leaveType->IsPaid ? 'selected' : '' }}>Unpaid</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                            </form>
                        </td>
                        <td class="text-muted small">Applied to approved leave in future recalculations</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- 4. Finance Head Section -->
    @if(session('user.permissions.view_payroll'))
    <div class="panel p-3 mb-4">
        <!-- Basic Salaries -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="panel-title mb-0">Basic Salaries (All Departments)</h2>
            @if($isFinanceHead)
            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2">
                <select name="sal_dept" class="form-select form-select-sm" style="width: 190px;">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->DeptCode }}" {{ $salDeptFilter === $d->DeptCode ? 'selected' : '' }}>{{ $d->DeptName }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if($salDeptFilter)
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
            @endif
        </div>

        @if($isFinanceHead)
        <form method="POST" action="{{ route('admin.salary.store') }}" class="row g-2 mb-3 bg-light p-2 rounded border" onsubmit="return confirm('Save this basic salary record?')">
            @csrf
            <div class="col-md-4">
                <label class="form-label small mb-1">Employee</label>
                <select name="EmployeeID" class="form-select form-select-sm" required>
                    <option value="">-- Select Employee --</option>
                    @foreach($allEmployees as $emp)
                        <option value="{{ $emp->EmployeeID }}">{{ $emp->EmployeeID }} - {{ $emp->FirstName }} {{ $emp->LastName }} ({{ $emp->department->DeptName ?? $emp->DeptCode }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Basic Salary (₱)</label>
                <input type="number" step="0.01" name="BasicSalary" class="form-control form-control-sm" placeholder="0.00" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Effective Date</label>
                <input type="date" name="EffectiveDate" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-success btn-sm w-100">+ Add Basic Salary</button>
            </div>
        </form>
        @endif

        <div class="table-responsive mb-4">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead>
                    <tr>
                        <th>Salary ID</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Basic Salary</th>
                        <th>Effective Date</th>
                        <th>End Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salaries as $sal)
                    <tr>
                        <td>{{ $sal->SalaryID }}</td>
                        <td>{{ $sal->FirstName }} {{ $sal->LastName }} ({{ $sal->EmployeedID }})</td>
                        <td>{{ $sal->DeptName }}</td>
                        <td><strong>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $sal->BasicSalary), 2) }}</strong></td>
                        <td>{{ $sal->EffectiveDate }}</td>
                        <td>{{ $sal->EndDate ?? 'Current' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-2">No salary records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <hr class="my-4">

        <!-- ORDER 1: Encode New Payroll Record -->
        @if($isFinanceHead)
        <h2 class="panel-title mb-2">New Payroll Record</h2>
        <p class="text-muted small mb-2">
            Use 1st-15th and 16th-month-end records for twice-monthly payroll. Monthly statutory deductions are split across the two periods.
        </p>
        <form method="POST" action="{{ route('admin.payroll.store') }}" class="row g-2 mb-4 bg-light p-3 rounded border" onsubmit="return confirm('Create this new payroll record?')">
            @csrf
            <div class="col-md-3">
                <label class="form-label small mb-1">Employee</label>
                <select name="EmployeeID" class="form-select form-select-sm" required>
                    <option value="">-- Select Employee --</option>
                    @foreach($allEmployees as $emp)
                        <option value="{{ $emp->EmployeeID }}">{{ $emp->EmployeeID }} - {{ $emp->FirstName }} {{ $emp->LastName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Pay Period Start</label>
                <input type="date" name="PayPeriodStart" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Pay Period End</label>
                <input type="date" name="PayPeriodEnd" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Scheduled Payment Date</label>
                <input type="date" name="PaymentDate" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Payroll Status</label>
                <select name="PayrollStatus" class="form-select form-select-sm" required>
                    <option value="Pending">Pending</option>
                    <option value="Processed">Processed</option>
                    <option value="Released">Released</option>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm w-100">Save</button>
            </div>
        </form>
        @endif

        <!-- ORDER 2: Company-Wide Payroll Records (Baba ng Encode, Taas ng Earnings & Deductions) -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="panel-title mb-0">Company-Wide Payroll Records (All Departments)</h2>
            @if($isFinanceHead)
            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2">
                <select name="pay_status" class="form-select form-select-sm" style="width: 170px;">
                    <option value="">All Statuses</option>
                    <option value="Pending" {{ $payStatusFilter === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Processed" {{ $payStatusFilter === 'Processed' ? 'selected' : '' }}>Processed</option>
                    <option value="Released" {{ $payStatusFilter === 'Released' ? 'selected' : '' }}>Released</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if($payStatusFilter)
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
            @endif
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Payroll ID</th>
                        <th>Employee Name</th>
                        <th>Department</th>
                        <th>Pay Period Start</th>
                        <th>Pay Period End</th>
                        <th>Gross Pay</th>
                        <th>Deductions</th>
                        <th>Net Pay</th>
                        <th>Payment Date</th>
                        <th>Payroll Status</th>
                        @if($isFinanceHead)
                        <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($payrolls as $pay)
                    <tr>
                        <td>#{{ $pay->PayrollID }}</td>
                        <td>{{ $pay->employee->FirstName ?? '' }} {{ $pay->employee->LastName ?? $pay->EmployeeID }}</td>
                        <td>{{ $pay->employee->department->DeptName ?? '-' }}</td>
                        <td>{{ $pay->PayPeriodStart }}</td>
                        <td>{{ $pay->PayPeriodEnd }}</td>
                        <td>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $pay->GrossPay), 2) }}</td>
                        <td>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $pay->TotalDeductions), 2) }}</td>
                        <td><strong>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $pay->NetPay), 2) }}</strong></td>
                        <td>{{ $pay->PaymentDate }}</td>
                        <td>
                            <span class="badge {{ $pay->PayrollStatus === 'Released' ? 'bg-success' : ($pay->PayrollStatus === 'Processed' ? 'bg-primary' : 'bg-warning text-dark') }}">
                                {{ $pay->PayrollStatus }}
                            </span>
                        </td>
                        @if($isFinanceHead)
                        <td>
                            <button class="btn btn-warning btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#editPayrollModal{{ $pay->PayrollID }}">Edit</button>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="{{ $isFinanceHead ? 11 : 10 }}" class="text-center text-muted py-3">No payroll records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Finance Head Modals: Edit Actual Payment Date & Payroll Status Only -->
        @if($isFinanceHead)
            @foreach($payrolls as $pay)
            <div class="modal fade" id="editPayrollModal{{ $pay->PayrollID }}" tabindex="-1">
                <div class="modal-dialog modal-sm">
                    <form method="POST" action="{{ route('admin.payroll.update', $pay->PayrollID) }}" class="modal-content" onsubmit="return confirm('Update payment date and status for Payroll #{{ $pay->PayrollID }}?')">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title fs-6 fw-bold">Edit Payroll #{{ $pay->PayrollID }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-2">
                                Employee: <strong>{{ $pay->employee->FirstName ?? '' }} {{ $pay->employee->LastName ?? $pay->EmployeeID }}</strong>
                            </p>
                            <div class="mb-2">
                                <label class="form-label small mb-1">Actual Payment Date</label>
                                <input type="date" name="PaymentDate" value="{{ $pay->PaymentDate ?? date('Y-m-d') }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-1">
                                <label class="form-label small mb-1">Payroll Status</label>
                                <select name="PayrollStatus" class="form-select form-select-sm" required>
                                    <option value="Pending" {{ $pay->PayrollStatus === 'Pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="Processed" {{ $pay->PayrollStatus === 'Processed' ? 'selected' : '' }}>Processed</option>
                                    <option value="Released" {{ $pay->PayrollStatus === 'Released' ? 'selected' : '' }}>Released</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Update Payroll</button>
                        </div>
                    </form>
                </div>
            </div>
            @endforeach
        @endif

        <hr class="my-4">

        <!-- ORDER 3: Earnings & Deductions Breakdown (By Employee Accordion) -->
        <div>
            <h2 class="panel-title mb-2">Earnings & Deductions Breakdown (By Employee)</h2>

            @if($isFinanceHead)
            <form method="POST" action="{{ route('admin.payroll.item.store') }}" class="row g-2 mb-3 bg-light p-2 rounded border" onsubmit="return confirm('Add this component amount to the selected payroll record?')">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small mb-1">Payroll Record</label>
                    <select name="PayrollID" class="form-select form-select-sm" required>
                        <option value="">-- Select Payroll ID --</option>
                        @foreach($payrolls as $pay)
                            <option value="{{ $pay->PayrollID }}">
                                #{{ $pay->PayrollID }} - {{ $pay->employee->FirstName ?? '' }} {{ $pay->employee->LastName ?? $pay->EmployeeID }} ({{ $pay->PayPeriodStart }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Component</label>
                    <select name="ComponentID" class="form-select form-select-sm" required>
                        <option value="">-- Select Component --</option>
                        @foreach($payrollComponents as $comp)
                            <option value="{{ $comp->ComponentID }}">
                                {{ $comp->ComponentName }} ({{ $comp->ComponentType }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Amount (₱)</label>
                    <input type="number" step="0.01" name="Amount" class="form-control form-control-sm" placeholder="0.00" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100">+ Add Amount</button>
                </div>
            </form>
            @endif

            @php
                $groupedPayrollItems = $payrollItems->groupBy('EmployeeID');
            @endphp

            @if($groupedPayrollItems->isEmpty())
                <div class="border rounded text-center text-muted small py-3 bg-light">
                    No itemized earnings or deductions recorded yet.
                </div>
            @else
                <div class="accordion" id="employeeComponentsAccordion">
                    @foreach($groupedPayrollItems as $empId => $items)
                        @php
                            $firstItem = $items->first();
                            $totalEarnings = $items->filter(fn($i) => strtolower($i->ComponentType) !== 'deduction')
                                ->sum(fn($i) => (float) preg_replace('/[^0-9.-]/', '', $i->Amount));
                            $totalDeductions = $items->filter(fn($i) => strtolower($i->ComponentType) === 'deduction')
                                ->sum(fn($i) => (float) preg_replace('/[^0-9.-]/', '', $i->Amount));
                        @endphp
                        <div class="accordion-item border rounded mb-2">
                            <h2 class="accordion-header" id="headingEmpComp{{ $empId }}">
                                <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }} py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEmpComp{{ $empId }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="collapseEmpComp{{ $empId }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center w-100 me-3 gap-2">
                                        <div>
                                            <strong>{{ $firstItem->FirstName }} {{ $firstItem->LastName }}</strong>
                                            <span class="text-muted small ms-1">({{ $empId }} &middot; {{ $firstItem->DeptName }})</span>
                                        </div>
                                        <div class="d-flex gap-2 small">
                                            <span class="badge bg-success">Earnings: ₱{{ number_format($totalEarnings, 2) }}</span>
                                            <span class="badge bg-danger">Deductions: ₱{{ number_format($totalDeductions, 2) }}</span>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapseEmpComp{{ $empId }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="headingEmpComp{{ $empId }}" data-bs-parent="#employeeComponentsAccordion">
                                <div class="accordion-body p-2">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Payroll ID</th>
                                                    <th>Component</th>
                                                    <th>Type</th>
                                                    <th>Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($items as $item)
                                                <tr>
                                                    <td>#{{ $item->PayrollID }}</td>
                                                    <td>{{ $item->ComponentName }}</td>
                                                    <td>
                                                        <span class="badge {{ strtolower($item->ComponentType) === 'deduction' ? 'bg-danger' : 'bg-success' }}">
                                                            {{ $item->ComponentType }}
                                                        </span>
                                                    </td>
                                                    <td>₱{{ number_format((float) preg_replace('/[^0-9.-]/', '', $item->Amount), 2) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    @endif

    <!-- 5. IT Head: Configure Departments -->
    @if(session('user.permissions.manage_departments'))
    <div class="panel p-3 mb-4">
        <h2 class="panel-title mb-2">Configure Departments</h2>
        <form method="POST" action="{{ route('admin.dept.store') }}" class="row g-2 mb-3" onsubmit="return confirm('Add this new department?')">
            @csrf
            <div class="col-md-3"><input type="text" name="DeptCode" class="form-control form-control-sm" placeholder="Code (e.g. DPT06)" required></div>
            <div class="col-md-6"><input type="text" name="DeptName" class="form-control form-control-sm" placeholder="Department Name" required></div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary btn-sm w-100">Add Department</button></div>
        </form>
        <div class="small text-muted">
            Existing: @foreach($departments as $d) <span class="badge bg-secondary">{{ $d->DeptCode }}: {{ $d->DeptName }}</span> @endforeach
        </div>
    </div>
    @endif

    <!-- 6. IT Head: Granular Permission Control -->
    @if(session('user.permissions.manage_permissions'))
    <div class="panel p-3 mb-4">
        <h2 class="panel-title mb-1">Granular Permission Control</h2>
        <p class="small text-muted mb-2">Configure module access for other department heads. IT Head (DPT02) retains full access.</p>
        <form method="POST" action="{{ route('admin.perms.update') }}" onsubmit="return confirm('Save updated department permissions?')">
            @csrf
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-2">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th class="text-center">Manage Depts</th>
                            <th class="text-center">Manage Perms</th>
                            <th class="text-center">View Attendance</th>
                            <th class="text-center">Approve Leave</th>
                            <th class="text-center">View Payroll</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($permissions as $dept => $flags)
                            @if($dept !== 'DPT02')
                            <tr>
                                <td><strong>{{ $dept }}</strong></td>
                                @foreach($flags as $key => $enabled)
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input" name="perms[{{ $dept }}][{{ $key }}]" {{ $enabled ? 'checked' : '' }}>
                                </td>
                                @endforeach
                            </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Save Permissions</button>
        </form>
    </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>