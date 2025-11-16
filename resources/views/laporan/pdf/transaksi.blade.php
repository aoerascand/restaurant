<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #333; padding: 5px; text-align: left; }
        th { background-color: #c8e6c9; font-weight: bold; }
        h2 { text-align: center; margin-bottom: 0; }
        .detail-menu { font-size: 9px; margin: 2px 0; }
    </style>
</head>
<body>
    <h2>Laporan Transaksi</h2>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="12%">Tanggal</th>
                <th width="18%">Pelanggan</th>
                <th width="40%">Detail Menu</th>
                <th width="15%">Total</th>
                <th width="10%">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksis as $trx)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <strong>{{ $trx->pelanggan->namapelanggan ?? '-' }}</strong><br>
                        <small>{{ $trx->user->namauser ?? $trx->user->name ?? 'Admin' }}</small>
                    </td>
                    <td>
                        @foreach($trx->items as $item)
                            <div class="detail-menu">
                                {{ $item['jumlah'] }}x {{ $item['menu'] }} 
                                @ Rp {{ number_format($item['harga'], 0, ',', '.') }}
                            </div>
                        @endforeach
                    </td>
                    <td><strong>Rp {{ number_format($trx->total, 0, ',', '.') }}</strong></td>
                    <td>{{ ucfirst($trx->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 15px;"><strong>Total:</strong> Rp {{ number_format($total, 0, ',', '.') }}</p>
</body>
</html>
