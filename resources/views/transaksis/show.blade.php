@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Detail Transaksi #{{ $transaksi->idtransaksi }}</h5>
            <div>
                <a href="{{ route('transaksis.receipt', $transaksi) }}" class="btn btn-success" target="_blank">
                    <i class="fas fa-print me-1"></i>Cetak Struk
                </a>
                <a href="{{ route('transaksis.edit', $transaksi) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-1"></i>Edit
                </a>
                <a href="{{ route('transaksis.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            <div class="row">
                <!-- Informasi Transaksi -->
                <div class="col-md-6 mb-4">
                    <div class="card border-primary">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Informasi Transaksi</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="40%"><strong>ID Transaksi:</strong></td>
                                    <td>
                                        <span class="badge bg-primary">{{ $transaksi->idtransaksi }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span class="badge bg-success">{{ strtoupper($transaksi->status ?? 'Lunas') }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal:</strong></td>
                                    <td>{{ $transaksi->created_at->format('d F Y, H:i') }} WIB</td>
                                </tr>
                                <tr>
                                    <td><strong>Total Harga:</strong></td>
                                    <td>
                                        <strong class="text-success fs-5">
                                            Rp {{ number_format($transaksi->total, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Jumlah Bayar:</strong></td>
                                    <td>
                                        <strong class="text-primary fs-5">
                                            Rp {{ number_format($transaksi->bayar, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Kembalian:</strong></td>
                                    <td>
                                        @php $kembalian = $transaksi->bayar - $transaksi->total; @endphp
                                        <strong class="text-info fs-5">
                                            Rp {{ number_format($kembalian, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Informasi Pesanan -->
                <div class="col-md-6 mb-4">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Informasi Pesanan</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td width="40%"><strong>ID Pesanan:</strong></td>
                                    <td>
                                        <span class="badge bg-info">{{ $transaksi->idpesanan }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Menu:</strong></td>
                                    <td>
                                        <strong>{{ $transaksi->pesanan->menu->namamenu }}</strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Jumlah:</strong></td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $transaksi->pesanan->jumlah }}x</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Harga Satuan:</strong></td>
                                    <td>Rp {{ number_format($transaksi->pesanan->menu->harga, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Subtotal:</strong></td>
                                    <td>
                                        <strong>
                                            Rp {{ number_format($transaksi->pesanan->jumlah * $transaksi->pesanan->menu->harga, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Petugas:</strong></td>
                                    <td>
                                        <small>{{ $transaksi->pesanan->user->namauser ?? $transaksi->pesanan->user->name }}</small>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Pelanggan -->
            <div class="card border-secondary mb-4">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="fas fa-user me-2"></i>Detail Pelanggan</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong><i class="fas fa-user-circle me-2"></i>Nama:</strong><br>
                            <p class="ms-4">{{ $transaksi->pesanan->pelanggan->namapelanggan }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong><i class="fas fa-phone me-2"></i>No. HP:</strong><br>
                            <p class="ms-4">{{ $transaksi->pesanan->pelanggan->nohp ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong><i class="fas fa-map-marker-alt me-2"></i>Alamat:</strong><br>
                            <p class="ms-4">{{ $transaksi->pesanan->pelanggan->alamat ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Menu -->
            <div class="card border-warning">
                <div class="card-header bg-warning">
                    <h6 class="mb-0"><i class="fas fa-utensils me-2"></i>Detail Menu</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Nama Menu:</strong><br>
                            <p>{{ $transaksi->pesanan->menu->namamenu }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Jenis Menu:</strong><br>
                            <p>{{ $transaksi->pesanan->menu->jenismenu ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Harga Menu:</strong><br>
                            <p class="text-success fw-bold">
                                Rp {{ number_format($transaksi->pesanan->menu->harga, 0, ',', '.') }} / porsi
                            </p>
                        </div>
                    </div>
                    @if($transaksi->pesanan->menu->deskripsi)
                    <div class="row mt-2">
                        <div class="col-12">
                            <strong>Deskripsi:</strong><br>
                            <p class="text-muted">{{ $transaksi->pesanan->menu->deskripsi }}</p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex justify-content-between mt-4">
                <button type="button" 
                        class="btn btn-danger" 
                        onclick="confirmDelete('{{ $transaksi->idtransaksi }}', '{{ $transaksi->pesanan->pelanggan->namapelanggan }}')">
                    <i class="fas fa-trash me-1"></i>Hapus Transaksi
                </button>

                <form id="delete-form" method="POST" 
                      action="{{ route('transaksis.destroy', $transaksi) }}" 
                      style="display: none;">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(transaksiId, pelangganName) {
    if (confirm(`Apakah Anda yakin ingin menghapus transaksi ${transaksiId} untuk pelanggan ${pelangganName}?\n\nTindakan ini tidak dapat dibatalkan.`)) {
        document.getElementById('delete-form').submit();
    }
}
</script>

<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.table td {
    padding: 0.5rem 0;
}
</style>
@endsection