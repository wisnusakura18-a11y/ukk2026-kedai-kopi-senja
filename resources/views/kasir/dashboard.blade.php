<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Kasir - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kasir.css') }}">
</head>
<body>
    <div class="pos-layout">
        
        @include('kasir.partials.sidebar')

        <!-- ==================== 2. KONTEN TENGAH (DAFTAR MENU) ==================== -->
        <main class="main-content">
            <header class="top-bar">
                <div class="search-box">
                    <input type="text" placeholder="Cari menu..." id="searchInput">
                </div>

                <div class="category-filters">
                    <div class="radio-tile">
                        <input type="radio" id="cat-semua" name="category" value="semua" checked>
                        <label for="cat-semua" class="filter-btn">Semua</label>
                    </div>

                    <div class="radio-tile">
                        <input type="radio" id="cat-minuman" name="category" value="minuman">
                        <label for="cat-minuman" class="filter-btn">Minuman</label>
                    </div>

                    <div class="radio-tile">
                        <input type="radio" id="cat-snack" name="category" value="snack">
                        <label for="cat-snack" class="filter-btn">Snack</label>
                    </div>
                </div>
            </header>

            <!-- Grid Kartu Produk Dinamis -->
            <section class="menu-grid" id="menuGrid">
                @foreach ($menus as $menu)
                    @php
                        $hasRecipe = ($menu->recipes_count ?? 0) > 0;
                        $isSoldOut = (bool) ($menu->is_sold_out ?? false);
                    @endphp
                    <div class="menu-card" data-name="{{ strtolower($menu->name) }}" data-category="{{ strtolower($menu->category) }}">
                        <div class="menu-card-info">
                            <h3 class="menu-title">{{ $menu->name }}</h3>
                            <p class="menu-desc">{{ $menu->description ?? '-' }}</p>
                            @unless ($hasRecipe)
                                <p style="font-size: 0.75rem; color: #b91c1c; margin-top: 4px;">Resep belum diatur</p>
                            @else
                                @if ($isSoldOut)
                                    <p style="font-size: 0.75rem; color: #b91c1c; margin-top: 4px;">
                                        {{ $menu->has_unsupported_unit
                                            ? 'Satuan bahan tidak didukung'
                                            : 'Stok bahan tidak cukup untuk 1 porsi' }}
                                    </p>
                                @endif
                            @endunless
                        </div>
                        <div class="menu-card-bottom">
                            <span class="menu-price">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                            @if (! $hasRecipe)
                                <button type="button" class="btn-order" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    TANPA RESEP
                                </button>
                            @elseif ($isSoldOut)
                                <button type="button" class="btn-order" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    HABIS
                                </button>
                            @else
                                <button type="button"
                                        class="btn-order"
                                        data-add-to-cart
                                        data-menu-id="{{ $menu->id }}"
                                        data-menu-name="{{ $menu->name }}"
                                        data-menu-price="{{ $menu->price }}">
                                    PESAN
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        </main>

        <!-- ==================== 3. PANEL KANAN (KERANJANG PESANAN) ==================== -->
        <div class="cart-panel" data-order-url="{{ route('kasir.pesanan.store') }}">
            <div class="cart-header">
                <h2>KERANJANG PESANAN</h2>
            </div>

            <div class="order-meta">
                <div class="order-number">
                    <span>Pesanan</span>
                    <strong id="orderCodeDisplay">{{ $orderCode }}</strong>
                </div>

                <div class="table-grid">
                    @foreach (range(1, 15) as $meja)
                        <div class="radio-tile">
                            <input 
                                type="radio" 
                                id="meja-{{ $meja }}" 
                                name="table_number" 
                                value="{{ $meja }}" 
                                {{ $meja == 1 ? 'checked' : '' }}
                            >
                            <label for="meja-{{ $meja }}" class="table-btn">{{ $meja }}</label>
                        </div>
                    @endforeach
                </div>

                <div class="customer-input-group">
                    <label for="customer_name">Nama Pelanggan</label>
                    <input type="text" id="customer_name" placeholder="Masukkan Nama Pelanggan">
                </div>
            </div>

            <hr class="cart-divider">

            <!-- Daftar Item di Keranjang (Diisi via JS) -->
            <div class="cart-items" id="cartItemsContainer">
                <p style="text-align: center; opacity: 0.6; font-size: 0.85rem;">Keranjang masih kosong</p>
            </div>

            <hr class="cart-divider">

            <!-- Ringkasan Biaya -->
            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span id="subtotalDisplay">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Biaya Service (5%)</span>
                    <span id="serviceDisplay">Rp 0</span>
                </div>
                <div class="summary-row">
                    <span>Pajak (10%)</span>
                    <span id="taxDisplay">Rp 0</span>
                </div>
                <div class="summary-total">
                    <span>Total Pembayaran</span>
                    <span id="totalDisplay">Rp 0</span>
                </div>
            </div>

            <!-- Metode Pembayaran & Tombol Submit -->
            <span class="payment-label">Metode Pembayaran</span>
            <div class="payment-methods">
                <div class="radio-tile">
                    <input type="radio" id="pay-tunai" name="payment_method" value="tunai" checked>
                    <label for="pay-tunai" class="pay-btn">TUNAI</label>
                </div>
                
                <div class="radio-tile">
                    <input type="radio" id="pay-qris" name="payment_method" value="qris">
                    <label for="pay-qris" class="pay-btn">QRIS</label>
                </div>

                <button type="button" class="btn-submit-order" id="btnSubmitOrder">BUAT PESANAN</button>
            </div>
        </div>

    </div>

    <script src="{{ asset('js/kasir.js') }}" defer></script>
</body>
</html>