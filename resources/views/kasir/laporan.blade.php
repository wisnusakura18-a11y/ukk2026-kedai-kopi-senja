<!-- <!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
</head>
<body>
    <div class="layout-wrapper">
        @include('kasir.partials.sidebar')

        <main class="main-content">
            <header class="page-header">
                <h1>LAPORAN PENJUALAN</h1>
                <p>Ringkasan jumlah terjual, pendapatan, HPP, dan margin setiap menu.</p>
            </header>

            <section class="report-grid">
                <div class="order-card">
                    <div class="report-table-container">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th>Kategori</th>
                                    <th>Terjual</th>
                                    <th>Pendapatan</th>
                                    <th>HPP / Porsi</th>
                                    <th>Margin / Porsi</th>
                                    <th>Total Margin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td>{{ $row['name'] }}</td>
                                        <td>{{ ucfirst($row['category']) }}</td>
                                        <td>{{ $row['quantity_sold'] }}</td>
                                        <td>Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($row['hpp_per_portion'], 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($row['margin_per_portion'], 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($row['total_margin'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">Belum ada data penjualan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html> -->
