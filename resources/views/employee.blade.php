<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Portal — Emplify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7fb; color: #1e293b; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .topbar { background-color: #244c7c; border-bottom: 1px solid #1b3a60; }
        .panel { background: #ffffff; border: 1px solid #dce5f2; border-radius: 8px; }
        .panel-title { color: #244c7c; font-size: 1rem; font-weight: 600; }
        .table thead th { background-color: #eef3fa; color: #244c7c; font-weight: 600; font-size: 0.85rem; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark topbar px-4 py-2">
    <span class="navbar-brand fs-6 fw-semibold">
        Emplify Employee Portal &middot; {{ session('user.name') }} ({{ session('user.id') }})
    </span>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-sm btn-outline-light">Logout</button>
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

    <div class="row g-3">
        <!-- Attendance Check-In / Check-Out -->
        <div class="col-md-5">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h2 class="panel-title mb-0">Today's Attendance</h2>
                    <span class="text-muted small">{{ now('Asia/Manila')->format('M d, Y') }}</span>
                </div>
                <p class="text-muted small mb-3">
                    Department: <strong>{{ session('user.dept_name') }}</strong> &middot; Shift: 8:00 AM – 5:00 PM
                </p>

                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('attendance.in') }}">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm px-3" {{ !$canTimeIn ? 'disabled' : '' }}>
                            Time In
                        </button>
                    </form>
                    <form method="POST" action="{{ route('attendance.out') }}" onsubmit="return confirm('Clocking out before 5:00 PM will mark your attendance as Early Out. Proceed?')">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-sm px-3" {{ !$canTimeOut ? 'disabled' : '' }}>
                            Time Out
                        </button>
                    </form>
                </div>

                @if($isBeforeEight && !$todayAttendance)
                    <div class="text-muted small mt-3 pt-2 border-top">
                        Time-In is closed between 12:00 AM and 7:59 AM. Check-in opens at <strong>8:00 AM</strong>.
                    </div>
                @elseif($isAfterFive)
                    <div class="text-muted small mt-3 pt-2 border-top">
                        Working hours have ended. Automatic Time-Out applies at <strong>5:00 PM</strong>.
                    </div>
                @endif

                @if($todayAttendance)
                    <div class="mt-3 pt-2 border-top small">
                        In: <strong>{{ $todayAttendance->TimeIn }}</strong> &middot;
                        Out: <strong>{{ $todayAttendance->TimeOut ?? 'Active' }}</strong> &middot;
                        Status:
                        <span class="badge {{ $todayAttendance->AttendanceStatus === 'Present' ? 'bg-success' : ($todayAttendance->AttendanceStatus === 'Late' ? 'bg-danger' : 'bg-warning text-dark') }}">
                            {{ $todayAttendance->AttendanceStatus }}
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Leave Application Form -->
        <div class="col-md-7">
            <div class="panel p-3 h-100">
                <h2 class="panel-title mb-3">File Leave Application</h2>
                <form method="POST" action="{{ route('leave.store') }}" class="row g-2" onsubmit="return confirm('Submit this leave application?')">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Leave Type</label>
                        <select name="LeaveTypeCode" class="form-select form-select-sm" required>
                            @foreach($leaveTypes as $lt)
                                <option value="{{ $lt->LeaveTypeCode }}">{{ $lt->LeaveName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Start Date</label>
                        <input type="date" name="StartDate" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">End Date</label>
                        <input type="date" name="EndDate" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-9">
                        <label class="form-label small mb-1">Reason</label>
                        <input type="text" name="Reason" class="form-control form-control-sm" placeholder="State your reason" required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Attendance History -->
    <div class="panel p-3 mt-3">
        <h2 class="panel-title mb-2">Attendance Logs</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr><th>Date</th><th>Time In</th><th>Time Out</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                    <tr>
                        <td>{{ $att->AttendanceDate }}</td>
                        <td>{{ $att->TimeIn ?? '-' }}</td>
                        <td>{{ $att->TimeOut ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $att->AttendanceStatus === 'Present' ? 'bg-success' : ($att->AttendanceStatus === 'Late' ? 'bg-danger' : ($att->AttendanceStatus === 'Early Out' ? 'bg-warning text-dark' : 'bg-secondary')) }}">
                                {{ $att->AttendanceStatus }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No attendance records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Leave History -->
    <div class="panel p-3 mt-3">
        <h2 class="panel-title mb-2">Leave Applications</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr><th>Code</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($leaves as $lv)
                    <tr>
                        <td>{{ $lv->LeaveCode }}</td>
                        <td>{{ $lv->leaveType->LeaveName ?? $lv->LeaveTypeCode }}</td>
                        <td>{{ $lv->StartDate }} to {{ $lv->EndDate }}</td>
                        <td>{{ $lv->Reason }}</td>
                        <td>
                            <span class="badge {{ $lv->ApprovalStatus === 'Approved' ? 'bg-success' : ($lv->ApprovalStatus === 'Rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                {{ $lv->ApprovalStatus }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No leave applications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- My Payroll History -->
    <div class="panel p-3 mt-3">
        <h2 class="panel-title mb-3">Payslips</h2>
        @forelse($payrolls as $pay)
            @php
                $periodStart = \Carbon\Carbon::parse($pay->PayPeriodStart);
                $periodEnd = \Carbon\Carbon::parse($pay->PayPeriodEnd);
                $cutoff = $periodStart->day === 1 && $periodEnd->day === 15
                    ? '1st-15th cutoff'
                    : ($periodStart->day === 16 && $periodEnd->day === $periodEnd->daysInMonth
                        ? '16th-month-end cutoff'
                        : 'Pay period');
            @endphp
            <section class="border rounded p-3 mb-3" aria-label="Payslip for payroll {{ $pay->PayrollID }}">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="fw-semibold">Payroll #{{ $pay->PayrollID }} <span class="text-muted fw-normal">&middot; {{ $cutoff }}</span></div>
                        <div class="text-muted small">{{ $periodStart->format('M d, Y') }} - {{ $periodEnd->format('M d, Y') }} &middot; Payment date: {{ $pay->PaymentDate ?? 'Not set' }}</div>
                    </div>
                    <span class="badge {{ $pay->PayrollStatus === 'Released' ? 'bg-success' : ($pay->PayrollStatus === 'Processed' ? 'bg-primary' : 'bg-warning text-dark') }}">
                        {{ $pay->PayrollStatus }}
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="rounded bg-light p-3 h-100">
                            <h3 class="h6 text-success mb-2">Earnings</h3>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span>Basic Pay</span>
                                @if($pay->BasicPay === null)
                                    <span class="text-warning">Salary record unavailable</span>
                                @else
                                    <span>₱{{ number_format((float) $pay->BasicPay, 2) }}</span>
                                @endif
                            </div>
                            @foreach($pay->EarningsItems as $item)
                                @if(strcasecmp(trim($item->ComponentName), 'Basic Salary') !== 0)
                                    <div class="d-flex justify-content-between py-1 border-bottom">
                                        <span>{{ $item->ComponentName }}</span>
                                        <span>₱{{ number_format((float) $item->Amount, 2) }}</span>
                                    </div>
                                @endif
                            @endforeach
                            <div class="d-flex justify-content-between fw-semibold pt-2">
                                <span>Total Earnings</span>
                                <span>₱{{ number_format((float) $pay->GrossPay, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="rounded bg-light p-3 h-100">
                            <h3 class="h6 text-danger mb-2">Deductions</h3>
                            @forelse($pay->DeductionItems as $item)
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span>{{ $item->ComponentName }}</span>
                                    <span>₱{{ number_format((float) $item->Amount, 2) }}</span>
                                </div>
                            @empty
                                <div class="text-muted small py-1">No deductions for this pay period.</div>
                            @endforelse
                            <div class="d-flex justify-content-between fw-semibold pt-2">
                                <span>Total Deductions</span>
                                <span>₱{{ number_format((float) $pay->TotalDeductions, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                    <span class="fw-semibold">Net Pay</span>
                    <span class="fs-5 fw-bold text-primary">₱{{ number_format((float) $pay->NetPay, 2) }}</span>
                </div>
            </section>
        @empty
            <div class="text-center text-muted py-3">No payroll records found.</div>
        @endforelse
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>