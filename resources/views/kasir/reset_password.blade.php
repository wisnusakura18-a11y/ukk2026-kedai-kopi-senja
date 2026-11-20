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
        
        @include('kasir.partials.sidebar')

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

    <script src="{{ asset('js/reset-password.js') }}" defer></script>
</body>
</html>