@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Detail Pesanan</h5>
            <div>
                @php
                    $allPaid = true;
                    foreach($relatedPesanans as $p) {
                        if($p->transaksis->count() == 0) {
                            $allPaid = false;
                            break;
                        }
                    }
                @endphp
                
                @if(!$allPaid && (auth()->user()->role == 'kasir' || auth()->user()->role == 'admin'))
                    <a href="{{ route('transaksis.create', ['pesanan_id' => $pesanan->idpesanan]) }}" class="btn btn-success btn-sm me-2">
                        <i class="fas fa-cash-register me-1"></i> Proses Pembayaran
                    </a>
                @endif
                <a href="{{ route('pesanans.edit', $pesanan) }}" class="btn btn-warning btn-sm me-2">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <a href="{{ route('pesanans.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            <!-- Informasi Pelanggan -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-user me-2"></i>Informasi Pelanggan</h6>
                </div>
                <div class="col-md-6">
                    <div class="row mb-3">
                        <div class="col-sm-5"><strong>Nama Pelanggan:</strong></div>
                        <div class="col-sm-7">{{ $pesanan->pelanggan->namapelanggan }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-5"><strong>No. HP:</strong></div>
                        <div class="col-sm-7">{{ $pesanan->pelanggan->nohp }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="row mb-3">
                        <div class="col-sm-5"><strong>Petugas:</strong></div>
                        <div class="col-sm-7">{{ $pesanan->user->namauser ?? $pesanan->user->name }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-5"><strong>Tanggal:</strong></div>
                        <div class="col-sm-7">{{ $pesanan->created_at->format('d F Y, H:i') }}</div>
                    </div>
                </div>
            </div>

            <!-- Detail Pesanan -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-utensils me-2"></i>Detail Pesanan</h6>
                </div>
                <div class="col-md-12">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="40%">Menu</th>
                                    <th width="20%" class="text-center">Harga Satuan</th>
                                    <th width="15%" class="text-center">Jumlah</th>
                                    <th width="20%" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalKeseluruhan = 0; @endphp
                                @foreach($relatedPesanans as $index => $item)
                                    @php
                                        $subtotal = $item->jumlah * $item->menu->harga;
                                        $totalKeseluruhan += $subtotal;
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <strong>{{ $item->menu->namamenu }}</strong>
                                            @if($item->menu->kategori)
                                                <br><small class="text-muted">{{ $item->menu->kategori }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">Rp {{ number_format($item->menu->harga, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $item->jumlah }}</span>
                                        </td>
                                        <td class="text-end">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <td colspan="4" class="text-end"><strong>Total Keseluruhan:</strong></td>
                                    <td class="text-end">
                                        <strong class="text-primary fs-5">
                                            Rp {{ number_format($totalKeseluruhan, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Status Pembayaran -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-money-bill-wave me-2"></i>Status Pembayaran</h6>
                </div>
                <div class="col-md-12">
                    @if($allPaid)
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Status: LUNAS</strong>
                        </div>
                    @else
                        <div class="alert alert-warning">
                            <i class="fas fa-clock me-2"></i>
                            <strong>Status: BELUM DIBAYAR</strong>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Data Transaksi (jika sudah ada) -->
            @php
                $transaksis = collect();
                foreach($relatedPesanans as $p) {
                    $transaksis = $transaksis->merge($p->transaksis);
                }
                $transaksis = $transaksis->unique('idtransaksi');
            @endphp

            @if($transaksis->count() > 0)
                <div class="row">
                    <div class="col-md-12">
                        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-file-invoice-dollar me-2"></i>Riwayat Transaksi</h6>
                    </div>
                    <div class="col-md-12">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID Transaksi</th>
                                        <th>Total</th>
                                        <th>Bayar</th>
                                        <th>Kembalian</th>
                                        <th>Kasir</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transaksis as $transaksi)
                                    <tr>
                                        <td><strong>{{ $transaksi->idtransaksi }}</strong></td>
                                        <td>Rp {{ number_format($transaksi->total, 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($transaksi->bayar, 0, ',', '.') }}</td>
                                        <td class="text-success">
                                            <strong>Rp {{ number_format($transaksi->bayar - $transaksi->total, 0, ',', '.') }}</strong>
                                        </td>
                                        <td>{{ $transaksi->user->namauser ?? $transaksi->user->name }}</td>
                                        <td>{{ $transaksi->created_at->format('d/m/Y H:i') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="card-footer bg-light">
            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Dibuat: {{ $pesanan->created_at->format('d F Y, H:i:s') }}
                    </small>
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        <i class="fas fa-edit me-1"></i>
                        Terakhir diubah: {{ $pesanan->updated_at->format('d F Y, H:i:s') }}
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection