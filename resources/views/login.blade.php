<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($roleType) }} Login | Emplify</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        * {
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #edf3fc, #dce8f8);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: #ffffff;
            border: none;
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 12px 40px rgba(30, 55, 90, 0.10);
        }

        .brand {
            color: #244c7c;
            font-size: 27px;
            font-weight: 750;
            letter-spacing: -1px;
        }

        .brand-icon {
            background: #eaf1fb;
            color: #315f96;
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            margin: 0 auto 15px;
        }

        .subtitle {
            color: #8995a5;
            font-size: 14px;
        }

        .role-label {
            display: inline-block;
            background: #edf3fc;
            color: #315f96;
            padding: 7px 15px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #34445a;
            margin-bottom: 8px;
        }

        .form-control {
            padding: 12px 14px;
            border: 1px solid #e0e6ee;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #527eaf;
            box-shadow: none;
        }

        .input-group-text {
            border: 1px solid #e0e6ee;
            border-radius: 9px 0 0 9px;
        }

        .input-group .btn {
            border: 1px solid #e0e6ee;
            border-left: none;
            border-radius: 0 9px 9px 0;
            color: #78889b;
        }

        .login-btn {
            background: #315f96;
            border: none;
            padding: 12px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s;
        }

        .login-btn:hover {
            background: #244c7c;
            transform: translateY(-1px);
        }

        .back-link {
            color: #718096;
            font-size: 13px;
            transition: 0.2s;
        }

        .back-link:hover {
            color: #315f96;
        }

        .footer-text {
            color: #9aa5b3;
            font-size: 11px;
            margin-top: 28px;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="brand-icon">
                <i class="bi bi-buildings"></i>
            </div>
            <div class="brand">Emplify</div>
            <p class="subtitle mb-3">Employee Database Management System</p>

            <span class="role-label">{{ $roleType }} Portal</span>

            <h4 class="fw-bold mt-2 mb-1" style="color: #263b53;">Welcome Back!</h4>
            <p class="subtitle">Please sign in to access your account.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-circle me-1"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <input type="hidden" name="role_type" value="{{ $roleType }}">

            <div class="mb-3">
                <label class="form-label">Employee ID</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-person-badge text-secondary"></i>
                    </span>
                    <input
                        type="text"
                        name="employee_id"
                        class="form-control border-start-0"
                        style="border-radius: 0 9px 9px 0;"
                        placeholder="Enter your Employee ID"
                        value="{{ old('employee_id') }}"
                        required
                    >
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-lock text-secondary"></i>
                    </span>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control border-start-0"
                        style="border-radius: 0;"
                        placeholder="Enter your password"
                        required
                    >
                    <button class="btn btn-outline-secondary bg-white" type="button" onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary login-btn w-100">
                Sign In <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="{{ route('home') }}" class="text-decoration-none back-link">
                <i class="bi bi-arrow-left me-1"></i> Back to Home
            </a>
        </div>
    </div>

    <div class="text-center footer-text">
        © {{ date('Y') }} Emplify. All rights reserved.
    </div>
</div>

<script>
    function togglePassword() {
        const password = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        if (password.type === 'password') {
            password.type = 'text';
            eyeIcon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            password.type = 'password';
            eyeIcon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    }
</script>

</body>
</html>