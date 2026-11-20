<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pesanan - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
</head>
<body>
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
                    <a href="{{ route('kasir.pesanan') }}" class="nav-item active">Daftar Pesanan</a>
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

        <!-- ==================== KONTEN UTAMA ==================== -->
        <main class="main-content">
            <header class="page-header">
                <h1>DAFTAR PESANAN</h1>
                <p>Pantau pesanan yang masuk dari pelanggan</p>
            </header>

            @if (session('success'))
                <div style="background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div style="background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Toolbar Pencarian & Filter Status -->
            <div class="filter-toolbar">
                <div class="search-box">
                    <input type="text" id="searchOrderInput" placeholder="Hinted search text">
                    <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>

                <div class="status-filters">
                    <button type="button" class="filter-tab active" data-filter="semua">Semua</button>
                    <button type="button" class="filter-tab" data-filter="pending">Baru</button>
                    <button type="button" class="filter-tab" data-filter="diproses">Proses</button>
                    <button type="button" class="filter-tab" data-filter="selesai">Selesai</button>
                </div>
            </div>

            <!-- Grid Kartu Pesanan -->
            <section class="orders-grid" id="ordersGrid">
                @forelse ($orders as $order)
                    <div class="order-card" 
                         data-status="{{ strtolower($order->status) }}" 
                         data-search="meja {{ $order->table_number }} {{ strtolower($order->customer_name) }} {{ strtolower($order->order_code) }}">
                        
                        <div>
                            <div class="order-card-top">
                                <div>
                                    <h3 class="table-title">Meja {{ $order->table_number }}</h3>
                                    <ul class="order-items-list">
                                        @foreach ($order->details as $detail)
                                            <li>
                                                {{ $detail->quantity }}x {{ $detail->menu->name ?? 'Menu' }} 
                                                {{ $detail->note ? $detail->note : '' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <!-- Badge Status -->
                                @if ($order->status === 'pending')
                                    <span class="status-badge badge-pending">Pending</span>
                                @elseif ($order->status === 'diproses')
                                    <span class="status-badge badge-diproses">Diproses</span>
                                @elseif ($order->status === 'selesai')
                                    <span class="status-badge badge-selesai">Selesai</span>
                                @else
                                    <span class="status-badge badge-dibatalkan">Dibatalkan</span>
                                @endif
                            </div>
                        </div>

                        <!-- Harga & Tombol Aksi Sesuai Status -->
                        <div class="order-card-bottom">
                            <span class="order-price">${{ number_format($order->total_amount, 0) }}</span>

                            <div class="action-buttons">
                                @if ($order->status === 'pending')
                                    <!-- Tombol Batalkan -->
                                    <form action="{{ route('kasir.pesanan.batal', $order->id) }}" method="POST" onsubmit="return confirm('Batalkan pesanan Meja {{ $order->table_number }}?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn-action btn-cancel">BATALKAN</button>
                                    </form>

                                    <!-- Tombol Proses -->
                                    <form action="{{ route('kasir.pesanan.status', $order->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="diproses">
                                        <button type="submit" class="btn-action btn-process">PROSES</button>
                                    </form>

                                @elseif ($order->status === 'diproses')
                                    <!-- Tombol Selesai -->
                                    <form action="{{ route('kasir.pesanan.status', $order->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="selesai">
                                        <button type="submit" class="btn-action btn-process">SELESAI</button>
                                    </form>

                                @elseif ($order->status === 'selesai')
                                    <!-- Tombol Struk Pesanan -->
                                    <a href="{{ route('kasir.pesanan.struk', $order->id) }}" target="_blank" class="btn-action btn-receipt">
                                        Struk Pesanan
                                    </a>
                                @endif
                            </div>
                        </div>

                    </div>
                @empty
                    <p style="color: #7D7065;">Belum ada pesanan yang masuk.</p>
                @endforelse
            </section>
        </main>

    </div>

    <!-- Script Filter Status & Pencarian -->
    <script>
        const filterTabs = document.querySelectorAll('.filter-tab');
        const searchInput = document.getElementById('searchOrderInput');
        const orderCards = document.querySelectorAll('.order-card');
        let currentFilter = 'semua';

        function applyFilters() {
            const keyword = searchInput.value.toLowerCase();

            orderCards.forEach(card => {
                const status = card.getAttribute('data-status');
                const searchData = card.getAttribute('data-search');

                const matchesStatus = (currentFilter === 'semua') || (status === currentFilter);
                const matchesSearch = searchData.includes(keyword);

                card.style.display = (matchesStatus && matchesSearch) ? 'flex' : 'none';
            });
        }

        filterTabs.forEach(tab => {
            tab.addEventListener('click', function () {
                filterTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentFilter = this.getAttribute('data-filter');
                applyFilters();
            });
        });

        searchInput.addEventListener('input', applyFilters);
    </script>
</body>
</html>