<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pesanan {{ $order->order_code }} - Kedai Kopi Senja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f2ed;
            color: #2b2118;
            margin: 0;
            padding: 24px;
            display: flex;
            justify-content: center;
        }
        .receipt-card {
            width: 100%;
            max-width: 380px;
            background: #ffffff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 1px dashed #d6cfc7;
            padding-bottom: 14px;
            margin-bottom: 14px;
        }
        .receipt-header h1 {
            font-size: 1.15rem;
            margin: 0 0 4px;
        }
        .receipt-meta {
            font-size: 0.8rem;
            color: #6e6259;
            margin-bottom: 14px;
            border-bottom: 1px dashed #d6cfc7;
            padding-bottom: 12px;
        }
        .receipt-meta div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }
        .item-note {
            font-size: 0.75rem;
            color: #7d7065;
            display: block;
        }
        .summary-box {
            border-top: 1px dashed #d6cfc7;
            padding-top: 12px;
            margin-top: 12px;
            font-size: 0.85rem;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .summary-total {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 1rem;
            border-top: 1px solid #2b2118;
            padding-top: 8px;
            margin-top: 8px;
        }
        .receipt-actions {
            margin-top: 18px;
            display: flex;
            gap: 8px;
        }
        .btn {
            flex: 1;
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-print {
            background: #3b2616;
            color: #ffffff;
        }
        .btn-back {
            background: #ece6df;
            color: #2b2118;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .receipt-card {
                box-shadow: none;
                max-width: 100%;
            }
            .receipt-actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-card">
        <div class="receipt-header">
            <h1>KEDAI KOPI SENJA</h1>
            <div style="font-size: 0.78rem; color: #6e6259;">Struk Pembayaran Resmi</div>
        </div>

        <div class="receipt-meta">
            <div><span>Kode Pesanan</span><strong>{{ $order->order_code }}</strong></div>
            <div><span>Pelanggan</span><span>{{ $order->customer_name }}</span></div>
            <div><span>Meja</span><span>Meja {{ $order->table_number }}</span></div>
            <div><span>Pembayaran</span><span>{{ strtoupper($order->payment_method) }}</span></div>
            <div><span>Status</span><span>{{ strtoupper($order->status) }}</span></div>
            <div><span>Tanggal</span><span>{{ $order->created_at?->format('d/m/Y H:i') }}</span></div>
        </div>

        <div>
            @foreach ($order->details as $detail)
                @php
                    $unitPrice = (float) $detail->price;
                    $lineTotal = $unitPrice * (int) $detail->quantity;
                @endphp
                <div class="item-row">
                    <div>
                        <strong>{{ $detail->quantity }}x {{ $detail->menu->name ?? 'Menu' }}</strong>
                        <span style="font-size: 0.78rem; color: #6e6259;">@ Rp {{ number_format($unitPrice, 0, ',', '.') }}</span>
                        @if ($detail->note)
                            <span class="item-note">Catatan: {{ $detail->note }}</span>
                        @endif
                    </div>
                    <span>Rp {{ number_format($lineTotal, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        <div class="summary-box">
            <div class="summary-row">
                <span>Subtotal</span>
                <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Biaya Service (5%)</span>
                <span>Rp {{ number_format($order->service_fee, 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Pajak (10%)</span>
                <span>Rp {{ number_format($order->tax, 0, ',', '.') }}</span>
            </div>
            <div class="summary-total">
                <span>Total Pembayaran</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="receipt-actions">
            <button type="button" class="btn btn-print" onclick="window.print()">Cetak Struk</button>
            <a href="{{ route('kasir.pesanan') }}" class="btn btn-back">Kembali</a>
        </div>
    </div>
</body>
</html>