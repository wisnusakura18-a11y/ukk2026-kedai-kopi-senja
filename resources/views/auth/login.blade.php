<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <title>Login | Kedai kopi Senja</title>
</head>
<body>
    <main class="auth-container">
        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Kopi Dapat Membuatmu Lebih Fokus Jadi Ayo Minum Kopi</h1>
            </div>

            @if ($errors->any())
            <div>
                {{errors->first()}}
            </div>
            @endif

            <form action="{{ route('login') }}" method="post" class="auth-form">
                @csrf

                <div class ="auth-form-group">
                    <label for="email" class="auth-form-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Masukan Email" required class="auth-form-input">
                </div>

                <div class ="auth-form-group">
                    <label for="password" class="auth-form-label">Password</label>
                    <input type="password" id="password" name="password" value="{{ old('password') }}" placeholder="Masukan Password Anda" required class="auth-form-input">
                </div>

                <div class="auth-form-actions">
                    <button type="submit" class="auth-form-btn">LOGIN</button>
                    <p class="auth-form-footer-text">Belum punya akun? <a class="auth-form-link" href="{{ route('register') }}">Daftar disini</a></p>
                </div>
            </form>
        </div>


        <div class="auth-brand">
            <div class="auth-brand-content">
                <img src="{{ asset('Cokelat Minimalis Kedai Kopi Logo.png') }}" alt="logo kedai" class="auth-brand-logo">
                <p class="auth-brand-quote">Kita tidak bisa menyamakan kopi dengan air tebu...</p>
            </div>
        </div>
    </main>
</body>
</html>