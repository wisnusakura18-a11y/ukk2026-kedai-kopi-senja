<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Pelanggan - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
</head>
<body>
    <div class="layout-wrapper">
        
        <!-- SIDEBAR -->
    <div class="layout-wrapper">
        
        <!-- ==================== SIDEBAR KIRI ==================== -->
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

        <!-- KONTEN UTAMA -->
        <main class="main-content">
            <header class="page-header">
                <h1>RESET PASSWORD PELANGGAN</h1>
                <p>Atur password sementara bagi pelanggan yang lupa kata sandi</p>
            </header>

            @if (session('success'))
                <div style="background: #D3F9D8; color: #2B8A3E; padding: 12px 16px; border-radius: 8px; margin-top: 16px; font-size: 13px;">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div style="background: #FFE3E3; color: #C92A2A; padding: 12px 16px; border-radius: 8px; margin-top: 16px; font-size: 13px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Pencarian Pelanggan -->
            <div class="filter-toolbar">
                <div class="search-box">
                    <input type="text" id="searchCustomerInput" placeholder="Cari nama atau nomor HP pelanggan...">
                </div>
            </div>

            <!-- Grid Kartu Pelanggan -->
            <section class="orders-grid" id="customersGrid">
                @forelse ($customers as $customer)
                    <div class="order-card customer-card" data-search="{{ strtolower($customer->name) }} {{ $customer->phone }}">
                        <div>
                            <div class="order-card-top">
                                <div>
                                    <h3 class="table-title">{{ $customer->name }}</h3>
                                    <p style="font-size: 12.5px; color: #7D7065; margin-top: 2px;">HP: {{ $customer->phone }}</p>
                                </div>

                                @if ($customer->must_change_password)
                                    <span class="status-badge badge-diproses">Password Sementara</span>
                                @else
                                    <span class="status-badge badge-selesai">Aktif</span>
                                @endif
                            </div>

                            <form action="{{ route('kasir.reset-password.update', $customer->id) }}" method="POST" style="margin-top: 16px;">
                                @csrf
                                @method('PUT')
                                <div style="margin-bottom: 8px;">
                                    <input type="password" name="new_password" placeholder="Password Sementara (min. 8 karakter)" required minlength="8"
                                           style="width: 100%; padding: 8px 10px; border: 1px solid #CCC; border-radius: 6px; font-size: 12px;">
                                </div>
                                <div style="margin-bottom: 12px;">
                                    <input type="password" name="new_password_confirmation" placeholder="Ulangi Password Sementara" required minlength="8"
                                           style="width: 100%; padding: 8px 10px; border: 1px solid #CCC; border-radius: 6px; font-size: 12px;">
                                </div>
                                <button type="submit" class="btn-action btn-process" style="width: 100%; padding: 9px;">
                                    RESET PASSWORD SEMENTARA
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p style="color: #7D7065;">Belum ada pelanggan yang mendaftar.</p>
                @endforelse
            </section>
        </main>
    </div>

    <script>
        document.getElementById('searchCustomerInput').addEventListener('input', function () {
            const keyword = this.value.toLowerCase();
            document.querySelectorAll('.customer-card').forEach(card => {
                const text = card.getAttribute('data-search');
                card.style.display = text.includes(keyword) ? 'flex' : 'none';
            });
        });
    </script>
</body>
</html>