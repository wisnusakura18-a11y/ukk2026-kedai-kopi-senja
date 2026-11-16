<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kasir.css') }}">
</head>
<body>
    <div class="pos-layout">
        
        <!-- ==================== 1. SIDEBAR KIRI ==================== -->
        <aside class="sidebar">
            <div class="sidebar-top">
                <!-- Logo Brand -->
                <div class="brand-header">
                    <img src="{{ asset('kedaikopisenja.png') }}" alt="Logo Kedai" class="brand-logo">
                </div>

                <!-- Kartu Profil Kasir (Mengambil data dari App\Models\User) -->
                <div class="cashier-card">
                    <div class="cashier-name">{{ Auth::user()->name ?? 'Sri Singsih' }}</div>
                    <div class="cashier-role">Cassier of Kedai Kopi Senja</div>
                </div>

                <!-- Menu Navigasi -->
                <nav class="sidebar-nav">
                    <a href="#" class="nav-item active">Daftar Menu Kafe</a>
                    <a href="#" class="nav-item">Daftar Pesanan</a>
                    <a href="#" class="nav-item">Reset Password Pelanggan</a>
                </nav>
            </div>

            <!-- Tombol Logout -->
            <div class="sidebar-footer">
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
        </aside>

        <!-- ==================== 2. KONTEN TENGAH (DAFTAR MENU) ==================== -->
        <main class="main-content">
            <!-- Bar Pencarian & Filter Kategori -->
            <header class="top-bar">
                <div class="search-box">
                    <input type="text" placeholder="Hinted search text" id="searchInput">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>

                <div class="category-filters">
                    <button type="button" class="filter-btn active">Semua</button>
                    <button type="button" class="filter-btn">Minuman</button>
                    <button type="button" class="filter-btn">Snack</button>
                </div>
            </header>

            <!-- Grid Kartu Produk -->
            <section class="menu-grid">
                <!-- Card 1 -->
                <div class="menu-card">
                    <div class="menu-card-info">
                        <h3 class="menu-title">Kopi Jawa</h3>
                        <p class="menu-desc">Text Body</p>
                    </div>
                    <div class="menu-card-bottom">
                        <span class="menu-price">$40</span>
                        <button type="button" class="btn-order">PESAN</button>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="menu-card">
                    <div class="menu-card-info">
                        <h3 class="menu-title">Kopi Sunda</h3>
                        <p class="menu-desc">Text Body</p>
                    </div>
                    <div class="menu-card-bottom">
                        <span class="menu-price">$60</span>
                        <button type="button" class="btn-order">PESAN</button>
                    </div>
                </div>

                <!-- Card 3 -->
                <div class="menu-card">
                    <div class="menu-card-info">
                        <h3 class="menu-title">Kopi Batak</h3>
                        <p class="menu-desc">Text Body</p>
                    </div>
                    <div class="menu-card-bottom">
                        <span class="menu-price">$20</span>
                        <button type="button" class="btn-order">PESAN</button>
                    </div>
                </div>

                <!-- Card 4 -->
                <div class="menu-card">
                    <div class="menu-card-info">
                        <h3 class="menu-title">Kopi Bali</h3>
                        <p class="menu-desc">Text Body</p>
                    </div>
                    <div class="menu-card-bottom">
                        <span class="menu-price">$90</span>
                        <button type="button" class="btn-order">PESAN</button>
                    </div>
                </div>

                <!-- Card 5 -->
                <div class="menu-card">
                    <div class="menu-card-info">
                        <h3 class="menu-title">Mie Sumatra</h3>
                        <p class="menu-desc">Text Body</p>
                    </div>
                    <div class="menu-card-bottom">
                        <span class="menu-price">$25</span>
                        <button type="button" class="btn-order">PESAN</button>
                    </div>
                </div>

                <!-- Card 6 -->
                <div class="menu-card">
                    <div class="menu-card-info">
                        <h3 class="menu-title">Cilung Papua</h3>
                        <p class="menu-desc">Text Body</p>
                    </div>
                    <div class="menu-card-bottom">
                        <span class="menu-price">$10</span>
                        <button type="button" class="btn-order">PESAN</button>
                    </div>
                </div>
            </section>
        </main>

        <!-- ==================== 3. PANEL KANAN (KERANJANG PESANAN) ==================== -->
        <aside class="cart-panel">
            <!-- Header Keranjang -->
            <div class="cart-header">
                <h2>KERANJANG PESANAN</h2>
            </div>

            <!-- Nomor Pesanan & Pilihan Meja -->
            <div class="order-meta">
                <div class="order-number">
                    <span>Pesanan</span>
                    <strong>#RSJ-093-BYU</strong>
                </div>

                <div class="table-grid">
                    <button type="button" class="table-btn">1</button>
                    <button type="button" class="table-btn">2</button>
                    <button type="button" class="table-btn">3</button>
                    <button type="button" class="table-btn">4</button>
                    <button type="button" class="table-btn">5</button>
                    <button type="button" class="table-btn">6</button>
                    <button type="button" class="table-btn">7</button>
                    <button type="button" class="table-btn active">8</button>
                    <button type="button" class="table-btn">9</button>
                    <button type="button" class="table-btn">10</button>
                    <button type="button" class="table-btn">10</button>
                    <button type="button" class="table-btn">11</button>
                    <button type="button" class="table-btn">12</button>
                    <button type="button" class="table-btn">13</button>
                    <button type="button" class="table-btn">15</button>
                </div>

                <div class="customer-input-group">
                    <label for="customer_name">Nama Pelanggan</label>
                    <input type="text" id="customer_name" value="Bayu Kecelup" placeholder="Nama Pelanggan">
                </div>
            </div>

            <hr class="cart-divider">

            <!-- Daftar Item di Keranjang -->
            <div class="cart-items">
                <div class="cart-item">
                    <div class="item-details">
                        <span class="item-name">KOPI JAWA</span>
                        <span class="item-qty">1 × $40</span>
                    </div>
                    <span class="item-total">$40</span>
                </div>

                <div class="cart-item">
                    <div class="item-details">
                        <span class="item-name">KOPI SUNDA</span>
                        <span class="item-qty">2 × $40</span>
                        <span class="item-note">Catatan: Kopi Jawa Less Sugar</span>
                    </div>
                    <span class="item-total">$120</span>
                </div>
            </div>

            <hr class="cart-divider">

            <!-- Ringkasan Biaya -->
            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>$160</span>
                </div>
                <div class="summary-row">
                    <span>Biaya Service (15%)</span>
                    <span>$5</span>
                </div>
                <div class="summary-row">
                    <span>Pajak (10%)</span>
                    <span>$10</span>
                </div>
                <div class="summary-total">
                    <span>Total Pembayaran</span>
                    <span>$175</span>
                </div>
            </div>

            <!-- Metode Pembayaran & Tombol Submit -->
            <div class="cart-footer">
                <span class="payment-label">Metode Pembayaran</span>
                <div class="payment-methods">
                    <button type="button" class="pay-btn active">TUNAI</button>
                    <button type="button" class="pay-btn">QRIS</button>
                </div>

                <button type="button" class="btn-submit-order">BUAT PESANAN</button>
            </div>
        </aside>

    </div>

    <!-- Script ringan untuk interaksi tombol pilih meja, kategori, dan metode pembayaran -->
    <script>
        document.querySelectorAll('.table-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.table-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });

        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });

        document.querySelectorAll('.pay-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.pay-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>
</body>
</html>