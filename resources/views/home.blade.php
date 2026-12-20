<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emplify | Employee Database Management System</title>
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
        .home-card {
            background: #ffffff;
            border: none;
            border-radius: 18px;
            padding: 45px 40px;
            max-width: 520px;
            width: 100%;
            box-shadow: 0 12px 40px rgba(30, 55, 90, 0.10);
        }
        .brand {
            color: #244c7c;
            font-size: 30px;
            font-weight: 750;
            letter-spacing: -1px;
        }
        .brand-icon {
            background: #eaf1fb;
            color: #315f96;
            width: 62px;
            height: 62px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 15px;
        }
        .portal-btn {
            padding: 14px 20px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            transition: 0.2s;
        }
        .btn-employee {
            background: #315f96;
            color: #fff;
            border: none;
        }
        .btn-employee:hover {
            background: #244c7c;
            color: #fff;
            transform: translateY(-2px);
        }
        .btn-admin {
            background: #eaf1fb;
            color: #244c7c;
            border: 1px solid #c9daf3;
        }
        .btn-admin:hover {
            background: #dce8f8;
            color: #1b3a60;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
<div class="home-card text-center">
    <div class="brand-icon">
        <i class="bi bi-buildings"></i>
    </div>
    <div class="brand">EMPLIFY</div>
    <p class="text-muted mb-4">Employee Database Management System</p>

    <div class="d-grid gap-3">
        <a href="{{ route('login', ['type' => 'employee']) }}" class="btn portal-btn btn-employee">
            <i class="bi bi-person-badge me-2"></i> Employee Service Portal
        </a>
        <a href="{{ route('login', ['type' => 'admin']) }}" class="btn portal-btn btn-admin">
            <i class="bi bi-shield-lock me-2"></i> Admin Portal
        </a>
    </div>

    <div class="text-muted small mt-4">
        © {{ date('Y') }} Emplify. All rights reserved.
    </div>
</div>
</body>
</html>