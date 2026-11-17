<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Pelanggan - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kasir.css') }}">
</head>
<body>
    <div class="pos-layout">
        <div class="sidebar">
            <div class="sidebar-top">
                <div class="brand-header">
                    <img src="{{ asset('kedaikopisenja.png') }}" alt="Logo Kedai" class="brand-logo">
                </div>
                <div class="cashier-card">
                    <div class="cashier-name">{{ Auth::user()->username}}</div>
                    <div class="cashier-role">Cassier of Kedai Kopi Senja</div>
                </div>
                <nav class="sidebar-nav">
                    <a href="{{ route('kasir.dashboard') }}" class="nav-item">Daftar Menu Kafe</a>
                    <a href="{{ route('kasir.pesanan') }}" class="nav-item">Daftar Pesanan</a>
                    <a href="{{ route('kasir.reset-password') }}" class="nav-item active">Reset Password Pelanggan</a>
                </nav>
            </div>
            <div class="sidebar-footer">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">LOGOUT</button>
                </form>
            </div>
        </div>

        <main class="main-content" style="grid-column: span 2;">
            <h2>Reset Password Pelanggan</h2>
            @if(session('success')) <p style="color: green;">{{ session('success') }}</p> @endif

            <div class="menu-grid">
                @foreach ($customers as $customer)
                    <div class="menu-card">
                        <div class="menu-card-info">
                            <h3 class="menu-title">{{ $customer->username }}</h3>
                            <p class="menu-desc">{{ $customer->email }}</p>
                        </div>
                        <form action="{{ route('kasir.reset-password.update', $customer->id) }}" method="POST" class="customer-input-group">
                            @csrf @method('PUT')
                            <input type="password" name="new_password" placeholder="Password Baru" required>
                            <input type="password" name="new_password_confirmation" placeholder="Konfirmasi Password" required style="margin-top: 6px;">
                            <button type="submit" class="btn-order" style="margin-top: 8px; width: 100%;">RESET PASSWORD</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </main>
    </div>
</body>
</html>