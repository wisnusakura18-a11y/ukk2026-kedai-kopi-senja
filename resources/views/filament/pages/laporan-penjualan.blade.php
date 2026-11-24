<x-filament-panels::page>
    <style>
        .ks-wrap {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .ks-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            padding: 1.25rem 1.5rem;
            overflow-x: auto;
        }
        .ks-title {
            font-size: 1rem;
            font-weight: 600;
            margin: 0 0 0.25rem 0;
        }
        .ks-desc {
            font-size: 0.85rem;
            opacity: 0.75;
            margin: 0 0 1rem 0;
        }
        .ks-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .ks-table th,
        .ks-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            white-space: nowrap;
        }
        .ks-table th {
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            opacity: 0.7;
            background: rgba(255, 255, 255, 0.02);
        }
        .ks-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        .ks-num {
            text-align: right !important;
            font-variant-numeric: tabular-nums;
        }
        .ks-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
        }
        .ks-neg {
            color: #f87171;
            font-weight: 600;
        }
        .ks-pos {
            color: #4ade80;
            font-weight: 600;
        }
        .ks-empty {
            text-align: center !important;
            padding: 1.5rem !important;
            opacity: 0.7;
        }
        .ks-filter-row {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 1rem;
        }
        .ks-filter-field {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            min-width: 12rem;
        }
        .ks-filter-field input {
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 0.5rem;
            padding: 0.55rem 0.75rem;
            color: inherit;
            background: rgba(255, 255, 255, 0.04);
        }
        .ks-filter-button {
            border: 0;
            border-radius: 0.5rem;
            padding: 0.6rem 1rem;
            color: #fff;
            background: #b45309;
            font-weight: 600;
            cursor: pointer;
        }
    </style>

    <div class="ks-wrap">
        <div class="ks-card">
            <form wire:submit="applyDateFilter">
                <div class="ks-filter-row">
                    <label class="ks-filter-field">
                        <span>Dari tanggal</span>
                        <input type="date" wire:model="startDate" required>
                        @error('startDate')
                            <span role="alert">{{ $message }}</span>
                        @enderror
                    </label>
                    <label class="ks-filter-field">
                        <span>Sampai tanggal</span>
                        <input type="date" wire:model="endDate" required>
                        @error('endDate')
                            <span role="alert">{{ $message }}</span>
                        @enderror
                    </label>
                    <button class="ks-filter-button" type="submit">Terapkan Periode</button>
                </div>
            </form>
        </div>

        <div class="ks-card">
            <h2 class="ks-title">Laporan Penjualan per Menu</h2>
            <p class="ks-desc">Periode {{ $this->appliedStartDate }} sampai {{ $this->appliedEndDate }}. Pesanan yang dibatalkan tidak dihitung.</p>

            <table class="ks-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th class="ks-num">Terjual</th>
                        <th class="ks-num">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->getLaporanMenus() as $row)
                        <tr>
                            <td style="font-weight: 600;">{{ $row['name'] }}</td>
                            <td><span class="ks-badge">{{ ucfirst($row['category']) }}</span></td>
                            <td class="ks-num">{{ $row['qty_sold'] }}</td>
                            <td class="ks-num">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="ks-empty">Belum ada data menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ks-card">
            <h2 class="ks-title">Riwayat Pesanan</h2>
            <p class="ks-desc">Daftar pesanan pada periode terpilih, termasuk pesanan yang dibatalkan.</p>
            @php($orders = $this->getRiwayatPesanan())

            <table class="ks-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan / Meja</th>
                        <th>Menu</th>
                        <th>Kasir</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th class="ks-num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @php($statusLabels = ['pending' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'])
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td style="font-weight: 600;">{{ $order->order_code }}</td>
                            <td>{{ $order->customer_name }} / Meja {{ $order->table_number }}</td>
                            <td>
                                @forelse ($order->details as $detail)
                                    <div>{{ $detail->menu?->name ?? 'Menu dihapus' }} × {{ $detail->quantity }}</div>
                                @empty
                                    -
                                @endforelse
                            </td>
                            <td>{{ $order->user?->username ?? '-' }}</td>
                            <td>{{ strtoupper($order->payment_method) }}</td>
                            <td>{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</td>
                            <td class="ks-num">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="ks-empty">Belum ada riwayat pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top: 1rem;">
                {{ $orders->links() }}
            </div>
        </div>

        <div class="ks-card">
            <h2 class="ks-title">Bahan Menipis (Low Stock)</h2>
            <p class="ks-desc">Bahan baku dengan stok dalam satuan dasar sama dengan atau di bawah batas minimum.</p>

            <table class="ks-table">
                <thead>
                    <tr>
                        <th>Nama Bahan</th>
                        <th class="ks-num">Stok Saat Ini (satuan dasar)</th>
                        <th class="ks-num">Batas Minimum (satuan dasar)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->getLowStockIngredients() as $ing)
                        <tr>
                            <td style="font-weight: 600;">{{ $ing->name }}</td>
                            <td class="ks-num ks-neg">{{ number_format($ing->stock_in_base_unit, 3, ',', '.') }} {{ $ing->base_unit }}</td>
                            <td class="ks-num">{{ number_format($ing->minimum_stock, 3, ',', '.') }} {{ $ing->base_unit }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="ks-empty">Tidak ada bahan yang menipis.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ks-card">
            <h2 class="ks-title">HPP &amp; Margin Menu</h2>
            <p class="ks-desc">HPP dihitung dari resep dan harga bahan terakhir yang tersimpan.</p>

            <table class="ks-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th class="ks-num">Harga Jual</th>
                        <th class="ks-num">HPP / Porsi</th>
                        <th class="ks-num">Margin / Porsi</th>
                        <th class="ks-num">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->getHppMarginMenus() as $row)
                        <tr>
                            <td style="font-weight: 600;">{{ $row['name'] }}</td>
                            <td><span class="ks-badge">{{ ucfirst($row['category']) }}</span></td>
                            <td class="ks-num">Rp {{ number_format($row['price'], 0, ',', '.') }}</td>
                            <td class="ks-num">Rp {{ number_format($row['hpp'], 0, ',', '.') }}</td>
                            <td class="ks-num {{ $row['margin'] < 0 ? 'ks-neg' : 'ks-pos' }}">
                                Rp {{ number_format($row['margin'], 0, ',', '.') }}
                            </td>
                            <td class="ks-num {{ $row['margin_percent'] < 0 ? 'ks-neg' : 'ks-pos' }}">
                                {{ number_format($row['margin_percent'], 2, ',', '.') }}%
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ks-empty">Belum ada data menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>