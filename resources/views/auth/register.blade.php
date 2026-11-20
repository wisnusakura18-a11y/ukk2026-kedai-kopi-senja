<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <title>Register | Kedai kopi Senja</title>
</head>
<body>
    <main class="auth-container">
        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Kopi Dapat Membuatmu Lebih Fokus Jadi Ayo Minum Kopi</h1>
            </div>

                @if ($errors->any())
                    <div class="alert-error">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $errors }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

            <form method="POST" action="{{ ($role ?? 'kasir') === 'manager' ? route('register.manager.post') : route('register.post') }}" class="auth-form">
                @csrf

                <div class ="auth-form-group">
                    <label for="username" class="auth-form-label">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukan Username" required class="auth-form-input">
                </div>

                <div class ="auth-form-group">
                    <label for="email" class="auth-form-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Masukan Email" required class="auth-form-input">
                </div>

                <div class ="auth-form-group">
                    <label for="password" class="auth-form-label">Password</label>
                    <input type="password" id="password" name="password" value="{{ old('password') }}" placeholder="Masukan Password Anda" required class="auth-form-input">
                </div>
                
                <div class ="auth-form-group">
                    <label for="password_confirmation" class="auth-form-label">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" value="{{ old('password') }}" placeholder="Masukan Password Anda" required class="auth-form-input">
                </div>  

                <div class="auth-form-actions">
                    <button type="submit" class="auth-form-btn">REGISTER</button>
                    <p class="auth-form-footer-text">sudah punya akun? <a class="auth-form-link" href="{{ route('login') }}">Login disini</a></p>
                </div>
            </form>
        </div>


        <div class="auth-brand">
            <div class="auth-brand-content">
                <img src="{{ asset('kedaikopisenja.png') }}" alt="logo kedai" class="auth-brand-logo">
                <p class="auth-brand-quote">Kita tidak bisa menyamakan kopi dengan air tebu...</p>
            </div>
        </div>
    </main>
</body>
</html>