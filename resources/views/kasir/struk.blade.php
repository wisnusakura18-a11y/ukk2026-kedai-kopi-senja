<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Pesanan - {{ $order->order_code }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Courier New', Courier, monospace;
        }
        body {
            background-color: #E7DDD3;
            display: flex;
            justify-content: center;
            padding: 30px 15px;
        }
        .receipt-paper {
            background: #FFFFFF;
            width: 320px;
            padding: 24px 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            color: #222;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #555;
            padding-bottom: 12px;
            margin-bottom: 12px;
        }
        .header h2 {
            font-size: 18px;
            letter-spacing: 1px;
        }
        .header p {
            font-size: 11px;
            color: #555;
            margin-top: 3px;
        }
        .meta {
            font-size: 12px;
            border-bottom: 1px dashed #555;
            padding-bottom: 10px;
            margin-bottom: 10px;
            line-height: 1.6;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
        }
        .items {
            border-bottom: 1px dashed #555;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .item-row {
            font-size: 12px;
            margin-bottom: 8px;
        }
        .item-title {
            font-weight: bold;
        }
        .item-calc {
            display: flex;
            justify-content: space-between;
            color: #444;
        }
        .item-note {
            font-size: 11px;
            font-style: italic;
            color: #666;
        }
        .totals {
            font-size: 12px;
            line-height: 1.7;
            border-bottom: 1px dashed #555;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
        }
        .grand-total {
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
            padding-top: 4px;
            border-top: 1px solid #222;
        }
        .footer {
            text-align: center;
            font-size: 11px;
            color: #555;
            line-height: 1.5;
        }
        .no-print {
            margin-top: 18px;
            display: flex;
            gap: 8px;
        }
        .btn {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: 600;
        }
        .btn-print {
            background: #543316;
            color: #fff;
        }
        .btn-close {
            background: #ddd;
            color: #333;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .receipt-paper {
                box-shadow: none;
                width: 100%;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-paper">
        <div class="header">
            <h2>KEDAI KOPI SENJA</h2>
            <p>Jl. Kenangan Senja No. 12</p>
            <p>Telp: 0812-3456-7890</p>
        </div>

        <div class="meta">
            <div class="meta-row">
                <span>No. Order</span>
                <span>{{ $order->order_code }}</span>
            </div>
            <div class="meta-row">
                <span>Tanggal</span>
                <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="meta-row">
                <span>Pelanggan</span>
                <span>{{ $order->customer_name }} (Meja {{ $order->table_number }})</span>
            </div>
            <div class="meta-row">
                <span>Kasir</span>
                <span>{{ Auth::user()->username }}</span>
            </div>
            <div class="meta-row">
                <span>Metode</span>
                <span>{{ strtoupper($order->payment_method) }}</span>
            </div>
        </div>

        <div class="items">
            @foreach ($order->details as $detail)
                <div class="item-row">
                    <div class="item-title">{{ $detail->menu->name ?? 'Menu' }}</div>
                    <div class="item-calc">
                        <span>{{ $detail->quantity }} x ${{ number_format($detail->price, 0) }}</span>
                        <span>${{ number_format($detail->quantity * $detail->price, 0) }}</span>
                    </div>
                    @if ($detail->note)
                        <div class="item-note">* {{ $detail->note }}</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="totals">
            <div class="total-row">
                <span>Subtotal</span>
                <span>${{ number_format($order->subtotal, 0) }}</span>
            </div>
            <div class="total-row">
                <span>Biaya Service (15%)</span>
                <span>${{ number_format($order->service_fee, 0) }}</span>
            </div>
            <div class="total-row">
                <span>Pajak (10%)</span>
                <span>${{ number_format($order->tax, 0) }}</span>
            </div>
            <div class="total-row grand-total">
                <span>TOTAL BAYAR</span>
                <span>${{ number_format($order->total_amount, 0) }}</span>
            </div>
        </div>

        <div class="footer">
            <p>Terima kasih atas kunjungan Anda!</p>
            <p>Selamat menikmati kopi & hidangan kami.</p>
        </div>

        <div class="no-print">
            <button class="btn btn-print" onclick="window.print()">Cetak Struk</button>
            <button class="btn btn-close" onclick="window.close()">Tutup</button>
        </div>
    </div>
</body>
</html>