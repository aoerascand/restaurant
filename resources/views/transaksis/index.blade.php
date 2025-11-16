@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-cash-register me-2"></i>Data Transaksi</h5>
            <a href="{{ route('transaksis.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Tambah Transaksi
            </a>
        </div>

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Filter Section -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <form method="GET" action="{{ route('transaksis.index') }}" class="row g-2">
                        <div class="col-auto">
                            <input type="date" name="tanggal" class="form-control" 
                                   value="{{ request('tanggal') }}" placeholder="Filter tanggal">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="fas fa-search"></i> Filter
                            </button>
                        </div>
                        @if(request('tanggal'))
                        <div class="col-auto">
                            <a href="{{ route('transaksis.index') }}" class="btn btn-outline-danger">
                                <i class="fas fa-times"></i> Reset
                            </a>
                        </div>
                        @endif
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="text-end">
                        @if($transaksis->count() > 0)
                            @php
                                $totalPendapatan = 0;
                                foreach($transaksis as $group) {
                                    foreach($group as $t) {
                                        $totalPendapatan += $t->total;
                                    }
                                }
                            @endphp
                            <span class="badge bg-info me-2">
                                Total {{ $transaksis->count() }} transaksi
                            </span>
                            <span class="badge bg-success">
                                Pendapatan: Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            @if($transaksis->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-receipt fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada data transaksi</h5>
                    <p class="text-muted">Transaksi akan muncul setelah pesanan dibayar.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">No</th>
                                <th width="15%">Pelanggan</th>
                                <th width="30%">Detail Menu</th>
                                <th width="12%">Total</th>
                                <th width="12%">Bayar</th>
                                <th width="10%">Kembalian</th>
                                <th width="12%">Tanggal</th>
                                <th width="10%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no = 1; @endphp
                            @foreach($transaksis as $groupKey => $groupTransaksi)
                                @php
                                    $firstTransaksi = $groupTransaksi->first();
                                    
                                    // Skip jika tidak ada relasi pesanan atau pelanggan
                                    if (!$firstTransaksi || !$firstTransaksi->pesanan || !$firstTransaksi->pesanan->pelanggan) {
                                        continue;
                                    }
                                    
                                    $totalGroup = 0;
                                    
                                    foreach($groupTransaksi as $t) {
                                        $totalGroup += $t->total;
                                    }
                                    
                                    $bayar = $firstTransaksi->bayar;
                                    $kembalian = $bayar - $totalGroup;
                                @endphp
                                <tr>
                                    <td>{{ $no++ }}</td>
                                    <td>
                                        <strong>{{ $firstTransaksi->pesanan->pelanggan->namapelanggan }}</strong><br>
                                        <small class="text-muted">{{ $firstTransaksi->pesanan->pelanggan->nohp }}</small>
                                    </td>
                                    <td>
                                        @foreach($groupTransaksi as $transaksi)
                                            <div class="mb-1">
                                                <span class="badge bg-secondary">{{ $transaksi->pesanan->jumlah }}x</span>
                                                {{ $transaksi->pesanan->menu->namamenu }}
                                                <small class="text-muted">
                                                    @ Rp {{ number_format($transaksi->pesanan->menu->harga, 0, ',', '.') }}
                                                </small>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td>
                                        <strong class="text-success">
                                            Rp {{ number_format($totalGroup, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                    <td>
                                        Rp {{ number_format($bayar, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            Rp {{ number_format($kembalian, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        <small>{{ $firstTransaksi->created_at->format('d/m/Y') }}</small><br>
                                        <small class="text-muted">{{ $firstTransaksi->created_at->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('transaksis.show', $firstTransaksi->idtransaksi) }}" 
                                               class="btn btn-info btn-sm" 
                                               title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('transaksis.receipt', $firstTransaksi->idtransaksi) }}" 
                                               class="btn btn-success btn-sm" 
                                               title="Cetak Struk" 
                                               target="_blank">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <button type="button" 
                                                    class="btn btn-danger btn-sm" 
                                                    title="Hapus"
                                                    onclick="confirmDelete('{{ $firstTransaksi->idtransaksi }}', '{{ $firstTransaksi->pesanan->pelanggan->namapelanggan }}', )">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>

                                        <form id="delete-form-{{ $firstTransaksi->idtransaksi }}" 
                                              method="POST" 
                                              action="{{ route('transaksis.destroy', $firstTransaksi->idtransaksi) }}" 
                                              style="display: none;">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if($transaksis->count() > 0)
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total Keseluruhan:</th>
                                <th>
                                    @php
                                        $grandTotal = 0;
                                        foreach($transaksis as $group) {
                                            foreach($group as $t) {
                                                $grandTotal += $t->total;
                                            }
                                        }
                                    @endphp
                                    <strong class="text-success">
                                        Rp {{ number_format($grandTotal, 0, ',', '.') }}
                                    </strong>
                                </th>
                                <th colspan="4"></th>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
.table-hover tbody tr:hover {
    background-color: #f8f9fa;
}

.btn-group .btn {
    padding: 0.25rem 0.5rem;
}

.badge {
    font-size: 0.75rem;
}
</style>

<script>
function confirmDelete(transaksiId, pelangganName, itemCount) {
    const message = itemCount > 1 
        ? `Apakah Anda yakin ingin menghapus ${itemCount} transaksi untuk pelanggan ${pelangganName}?`
        : `Apakah Anda yakin ingin menghapus transaksi untuk pelanggan ${pelangganName}?`;
    
    if (confirm(message)) {
        document.getElementById('delete-form-' + transaksiId).submit();
    }
}
</script>
@endsection