<div class="sidebar">
    <div class="sidebar-top">
        <div class="brand-header">
            <img src="{{ asset('kedaikopisenja.png') }}" alt="Logo Kedai" class="brand-logo">
        </div>

        <div class="cashier-card">
            <div class="cashier-name">{{ Auth::user()->username }}</div>
            <div class="cashier-role">Cassier of Kedai Kopi Senja</div>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('kasir.dashboard') }}" class="nav-item {{ request()->routeIs('kasir.dashboard') ? 'active' : '' }}">Daftar Menu Kafe</a>
            <a href="{{ route('kasir.pesanan') }}" class="nav-item {{ request()->routeIs('kasir.pesanan') ? 'active' : '' }}">Daftar Pesanan</a>
            <a href="{{ route('kasir.laporan') }}" class="nav-item {{ request()->routeIs('kasir.laporan') ? 'active' : '' }}">Laporan Penjualan</a>
            <a href="{{ route('kasir.reset-password') }}" class="nav-item {{ request()->routeIs('kasir.reset-password') ? 'active' : '' }}">Reset Password Pelanggan</a>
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
