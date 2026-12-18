<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — NCD Labs WhatsApp CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh; background: linear-gradient(135deg, #f2f5fa 0%, #e4ebf5 100%);">
<div class="card border-0 shadow-sm p-4" style="width: 100%; max-width: 400px; border-top: 4px solid #06357A !important;">
    <div class="text-center mb-4">
        <img src="{{ asset('images/logo.jpg') }}" alt="NCD Laboratories" class="mb-2" style="width:72px;height:72px;object-fit:contain;">
        <h5 class="fw-bold mt-1 mb-0" style="color:#06357A;">NCD Laboratories</h5>
        <small class="text-muted">WhatsApp CRM Admin Login</small>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('login.post') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
            <label class="form-check-label small" for="rememberMe">Remember me</label>
        </div>
        <button type="submit" class="btn w-100 fw-semibold text-white" style="background:#06357A;">Sign In</button>
    </form>
</div>
</body>
</html>
