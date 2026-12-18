<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - Dojo Bintang Kediri</title>
    @include('partials.head')
</head>
<body>
<div class="login-wrap">
    <div class="login-brand">
        <div class="brand-logo"><i class="bi bi-star-fill"></i></div>
        <h1>DOJO BINTANG</h1>
        <div class="kediri">KEDIRI</div>
        <p class="motto">Disiplin &bull; Semangat &bull; Berprestasi</p>
        <div class="sys">Sistem Informasi Administrasi Siswa<br>dan Pembayaran Dojo Bintang Kediri</div>
    </div>

    <div class="login-panel">
        <div class="login-card">
            <h2 class="text-center fw-bold" style="color:var(--navy)">Login Admin</h2>
            <p class="text-center text-muted mb-4">Masuk untuk mengakses sistem</p>

            <form method="POST" action="{{ route('login.proses') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" value="{{ old('username') }}" autofocus
                               @class(['form-control', 'is-invalid' => $errors->has('username')])
                               placeholder="Username" autocomplete="username">
                    </div>
                    @error('username')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password"
                               @class(['form-control', 'is-invalid' => $errors->has('password')])
                               placeholder="Password" autocomplete="current-password">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" tabindex="-1">
                            <i class="bi bi-eye" id="ikonMata"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="ingat" id="ingat" value="1">
                    <label class="form-check-label" for="ingat">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-dojo w-100 py-2 fw-semibold">Login</button>
            </form>

            <hr class="my-4">
            <div class="text-center text-muted small">&copy; {{ date('Y') }} Dojo Bintang Kediri</div>
        </div>
    </div>
</div>

<script>
    document.getElementById('togglePassword').addEventListener('click', () => {
        const input = document.getElementById('password');
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        document.getElementById('ikonMata').className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
</script>
</body>
</html>