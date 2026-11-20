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
                    <a href="{{ route('kasir.dashboard') }}" class="nav-item active">Daftar Menu Kafe</a>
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
                                    <p style="font-size: 0.75rem; color: #b91c1c; margin-top: 4px;">Stok bahan tidak cukup untuk 1 porsi</p>
                                @endif
                            @endunless
                        </div>
                        <div class="menu-card-bottom">
                            <span class="menu-price">${{ number_format($menu->price, 0) }}</span>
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
                                        onclick="addToCart({{ $menu->id }}, '{{ addslashes($menu->name) }}', {{ $menu->price }})">
                                    PESAN
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        </main>

        <!-- ==================== 3. PANEL KANAN (KERANJANG PESANAN) ==================== -->
        <div class="cart-panel">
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
                    <span id="subtotalDisplay">$0</span>
                </div>
                <div class="summary-row">
                    <span>Biaya Service (15%)</span>
                    <span id="serviceDisplay">$0</span>
                </div>
                <div class="summary-row">
                    <span>Pajak (10%)</span>
                    <span id="taxDisplay">$0</span>
                </div>
                <div class="summary-total">
                    <span>Total Pembayaran</span>
                    <span id="totalDisplay">$0</span>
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

    <script>
        let cart = [];

        // Tambah item ke keranjang
        function addToCart(id, name, price) {
            const existing = cart.find(item => item.id === id);
            if (existing) {
                existing.qty += 1;
            } else {
                const note = prompt(`Catatan untuk ${name} (kosongkan jika tidak ada):`, "");
                cart.push({ id, name, price, qty: 1, note: note || '' });
            }
            renderCart();
        }

        // Render ulang keranjang & kalkulasi biaya
        function renderCart() {
            const container = document.getElementById('cartItemsContainer');
            if (cart.length === 0) {
                container.innerHTML = '<p style="text-align: center; opacity: 0.6; font-size: 0.85rem;">Keranjang masih kosong</p>';
                updateSummary(0);
                return;
            }

            let html = '';
            let subtotal = 0;

            cart.forEach((item, index) => {
                const itemTotal = item.price * item.qty;
                subtotal += itemTotal;
                html += `
                    <div class="cart-item">
                        <div class="item-details">
                            <span class="item-name">${item.name.toUpperCase()}</span>
                            <span class="item-qty">${item.qty} × $${item.price}</span>
                            ${item.note ? `<span class="item-note">Catatan: ${item.note}</span>` : ''}
                        </div>
                        <span class="item-total" style="cursor:pointer;" title="Klik untuk kurangi" onclick="decreaseQty(${index})">$${itemTotal}</span>
                    </div>
                `;
            });

            container.innerHTML = html;
            updateSummary(subtotal);
        }

        function decreaseQty(index) {
            if (cart[index].qty > 1) {
                cart[index].qty -= 1;
            } else {
                cart.splice(index, 1);
            }
            renderCart();
        }

        function updateSummary(subtotal) {
            const service = Math.round(subtotal * 0.15);
            const tax = Math.round(subtotal * 0.10);
            const total = subtotal + service + tax;

            document.getElementById('subtotalDisplay').innerText = `$${subtotal}`;
            document.getElementById('serviceDisplay').innerText = `$${service}`;
            document.getElementById('taxDisplay').innerText = `$${tax}`;
            document.getElementById('totalDisplay').innerText = `$${total}`;
        }

        // Filter Pencarian & Kategori
        const searchInput = document.getElementById('searchInput');
        const categoryRadios = document.querySelectorAll('input[name="category"]');

        function filterMenus() {
            const keyword = searchInput.value.toLowerCase();
            const selectedCat = document.querySelector('input[name="category"]:checked').value;

            document.querySelectorAll('.menu-card').forEach(card => {
                const name = card.getAttribute('data-name');
                const cat = card.getAttribute('data-category');
                const matchSearch = name.includes(keyword);
                const matchCat = selectedCat === 'semua' || cat === selectedCat;

                card.style.display = (matchSearch && matchCat) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterMenus);
        categoryRadios.forEach(radio => radio.addEventListener('change', filterMenus));

        // Submit Pesanan ke Backend Laravel
        document.getElementById('btnSubmitOrder').addEventListener('click', function () {
            const customerName = document.getElementById('customer_name').value.trim();
            const tableNumber = document.querySelector('input[name="table_number"]:checked')?.value;
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
            const orderCode = document.getElementById('orderCodeDisplay').innerText;

            if (!customerName) return alert('Nama pelanggan wajib diisi!');
            if (cart.length === 0) return alert('Keranjang pesanan masih kosong!');

            fetch("{{ route('kasir.pesanan.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    order_code: orderCode,
                    table_number: tableNumber,
                    customer_name: customerName,
                    payment_method: paymentMethod,
                    items: cart
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => alert('Terjadi kesalahan sistem.'));
        });
    </script>
</body>
</html>