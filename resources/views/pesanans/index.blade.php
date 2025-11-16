@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Data Pesanan</h5>
            <a href="{{ route('pesanans.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Tambah Pesanan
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

            @if($pesanans->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada data pesanan</h5>
                    <p class="text-muted">Klik tombol "Tambah Pesanan" untuk menambah pesanan pertama.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">No</th>
                                <th width="15%">Pelanggan</th>
                                <th width="35%">Detail Pesanan</th>
                                <th width="12%">Total Bayar</th>
                                <th width="10%">Status</th>
                                <th width="10%">Petugas</th>
                                <th width="13%">Tanggal</th>
                                <th width="10%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no = 1; @endphp
                            @foreach($pesanans as $groupKey => $groupPesanan)
                                @php
                                    $firstPesanan = $groupPesanan->first();
                                    $totalBayar = 0;
                                    $allPaid = true;
                                    
                                    foreach($groupPesanan as $p) {
                                        $totalBayar += $p->jumlah * $p->menu->harga;
                                        if($p->transaksis->count() == 0) {
                                            $allPaid = false;
                                        }
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $no++ }}</td>
                                    <td>
                                        <strong>{{ $firstPesanan->pelanggan->namapelanggan }}</strong><br>
                                        <small class="text-muted">{{ $firstPesanan->pelanggan->nohp }}</small>
                                    </td>
                                    <td>
                                        @foreach($groupPesanan as $pesanan)
                                            <div class="mb-1">
                                                <span class="badge bg-secondary">{{ $pesanan->jumlah }}x</span>
                                                {{ $pesanan->menu->namamenu }}
                                                <small class="text-muted">
                                                    @ Rp {{ number_format($pesanan->menu->harga, 0, ',', '.') }}
                                                </small>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td>
                                        <strong class="text-primary">
                                            Rp {{ number_format($totalBayar, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                    <td>
                                        @if($allPaid)
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>Lunas
                                            </span>
                                        @else
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-clock me-1"></i>Belum Bayar
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <small>{{ $firstPesanan->user->namauser ?? $firstPesanan->user->name }}</small>
                                    </td>
                                    <td>
                                        <small>{{ $firstPesanan->created_at->format('d/m/Y') }}</small><br>
                                        <small class="text-muted">{{ $firstPesanan->created_at->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('pesanans.show', $firstPesanan) }}" 
                                               class="btn btn-info btn-sm" 
                                               title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('pesanans.edit', $firstPesanan) }}" 
                                               class="btn btn-warning btn-sm"
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('pesanans.destroy', $firstPesanan) }}" 
                                                  method="POST" 
                                                  class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus semua pesanan ini ({{ $groupPesanan->count() }} item)?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="btn btn-danger btn-sm"
                                                        title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Total: <strong>{{ $pesanans->count() }}</strong> grup pesanan
                    </small>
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
@endsection