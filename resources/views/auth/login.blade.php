<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Masuk - Drive Kenangan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-app: #f4f7fb;
            --bg-surface: #ffffff;
            --border-subtle: #e6ebf2;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --accent: #2563eb;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at top right, #e0ecff, var(--bg-app) 55%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 410px;
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 22px;
            padding: 28px 24px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
        }

        .brand-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 1.35rem;
            margin: 0 auto 12px;
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.25);
        }

        .form-control {
            border-radius: 12px;
            padding: 10px 14px;
            border-color: #dbe2ec;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <div class="brand-icon"><i class="bi bi-images"></i></div>
        <h4 class="fw-bold mb-1">Drive Kenangan</h4>
        <p class="text-muted small mb-0">Masuk untuk mengakses foto &amp; video pribadi</p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger rounded-3 py-2 px-3 small d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success rounded-3 py-2 px-3 small d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger rounded-3 py-2 px-3 small">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('login.submit') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label for="username" class="form-label fw-medium small">Username</label>
            <input type="text"
                   id="username"
                   name="username"
                   class="form-control"
                   value="{{ old('username') }}"
                   placeholder="Masukkan username"
                   autocomplete="username"
                   required
                   autofocus>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label fw-medium small">Password</label>
            <div class="input-group">
                <input type="password"
                       id="password"
                       name="password"
                       class="form-control"
                       placeholder="Masukkan password"
                       autocomplete="current-password"
                       required>
                <button class="btn btn-outline-secondary"
                        type="button"
                        id="togglePassword"
                        aria-label="Tampilkan atau sembunyikan password"
                        style="border-radius: 0 12px 12px 0;">
                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold shadow-sm">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Galeri
        </button>
    </form>
</div>

<script>
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
</script>
</body>
</html>