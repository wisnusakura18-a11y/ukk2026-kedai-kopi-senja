<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ganti Password Kasir - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kasir.css') }}">
</head>
<body>
    <div class="pos-layout">

        <!-- ==================== 1. SIDEBAR KIRI ==================== -->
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
                    <a href="{{ route('kasir.reset-password') }}" class="nav-item">Reset Password Pelanggan</a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <a href="{{ route('kasir.password.edit') }}" class="change-pass">
                    Ganti Password
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        LOGOUT
                    </button>
                </form>
            </div>
        </div>

        <!-- ==================== 2. KONTEN GANTI PASSWORD ==================== -->
        <main class="main-content" style="flex: 1; padding: 32px;">
            <div style="max-width: 480px; background: #fff; padding: 24px; border-radius: 12px;">
                <h2 style="margin-top: 0; margin-bottom: 16px;">Ganti Password Akun</h2>

                @if (session('success'))
                    <div style="padding: 12px; margin-bottom: 16px; background: #dcfce7; color: #166534; border-radius: 8px; font-size: 0.9rem;">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div style="padding: 12px; margin-bottom: 16px; background: #fee2e2; color: #991b1b; border-radius: 8px; font-size: 0.9rem;">
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('kasir.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div style="margin-bottom: 14px;">
                        <label for="current_password" style="display: block; margin-bottom: 6px; font-weight: 500;">Password Saat Ini</label>
                        <input type="password" id="current_password" name="current_password" required style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                    </div>

                    <div style="margin-bottom: 14px;">
                        <label for="password" style="display: block; margin-bottom: 6px; font-weight: 500;">Password Baru</label>
                        <input type="password" id="password" name="password" required style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label for="password_confirmation" style="display: block; margin-bottom: 6px; font-weight: 500;">Konfirmasi Password Baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                    </div>

                    <div style="display: flex; gap: 10px; align-items: center;">
                        <button type="submit" class="btn-order" style="padding: 10px 18px; cursor: pointer;">Simpan Password</button>
                        <a href="{{ route('kasir.dashboard') }}" style="text-decoration: none; font-size: 0.9rem;">Kembali</a>
                    </div>
                </form>
            </div>
        </main>

    </div>
</body>
</html>