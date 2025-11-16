@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Transaksi #{{ $transaksi->idtransaksi }}</h5>
            <div>
                <a href="{{ route('transaksis.show', $transaksi) }}" class="btn btn-info">
                    <i class="fas fa-eye me-1"></i>Detail
                </a>
                <a href="{{ route('transaksis.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Info Transaksi Saat Ini -->
            <div class="card bg-light mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Transaksi</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Pelanggan:</strong><br>
                            <span class="text-primary">{{ $transaksi->pesanan->pelanggan->namapelanggan }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Kasir:</strong><br>
                            <span class="text-primary">{{ $transaksi->pesanan->user->namauser ?? $transaksi->pesanan->user->name ?? 'Admin' }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Tanggal:</strong><br>
                            <span class="text-primary">{{ $transaksi->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Status:</strong><br>
                            <span class="badge bg-success">{{ strtoupper($transaksi->status ?? 'Lunas') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Menu dalam Transaksi -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Menu dalam Transaksi</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="40%">Menu</th>
                                    <th width="15%" class="text-center">Jumlah</th>
                                    <th width="20%">Harga Satuan</th>
                                    <th width="20%" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no = 1; @endphp
                                @foreach($relatedTransaksis as $t)
                                <tr>
                                    <td>{{ $no++ }}</td>
                                    <td>
                                        <strong>{{ $t->pesanan->menu->namamenu }}</strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">{{ $t->pesanan->jumlah }}x</span>
                                    </td>
                                    <td>Rp {{ number_format($t->pesanan->menu->harga, 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <strong>Rp {{ number_format($t->total, 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end">TOTAL:</th>
                                    <th class="text-end text-primary fs-5">
                                        Rp {{ number_format($totalSemua, 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('transaksis.update', $transaksi) }}" id="formEdit">
                @csrf
                @method('PUT')

                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Form Pembayaran</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Total Harga -->
                            <div class="col-md-6 mb-3">
                                <label for="total" class="form-label fw-bold">
                                    <i class="fas fa-calculator me-1"></i>Total Harga 
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" 
                                           class="form-control form-control-lg @error('total') is-invalid @enderror" 
                                           id="total" 
                                           name="total" 
                                           value="{{ old('total', $totalSemua) }}" 
                                           min="0" 
                                           readonly
                                           style="background-color: #e9ecef;"
                                           required>
                                </div>
                                @error('total')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i> Total dari semua menu dalam transaksi
                                </small>
                            </div>

                            <!-- Jumlah Bayar -->
                            <div class="col-md-6 mb-3">
                                <label for="bayar" class="form-label fw-bold">
                                    <i class="fas fa-money-bill-wave me-1"></i>Jumlah Bayar 
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" 
                                           class="form-control form-control-lg @error('bayar') is-invalid @enderror" 
                                           id="bayar" 
                                           name="bayar" 
                                           value="{{ old('bayar', $bayarSemua) }}" 
                                           min="0" 
                                           required>
                                </div>
                                @error('bayar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">
                                    <i class="fas fa-exclamation-triangle"></i> Jumlah bayar harus ≥ total harga
                                </small>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Kembalian -->
                            <div class="col-md-6 mb-3">
                                <label for="kembalian" class="form-label fw-bold">
                                    <i class="fas fa-hand-holding-usd me-1"></i>Kembalian
                                </label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" 
                                           class="form-control form-control-lg" 
                                           id="kembalian" 
                                           readonly
                                           style="background-color: #e9ecef;">
                                </div>
                                <small id="kembalian-warning" class="text-danger" style="display:none;">
                                    <i class="fas fa-exclamation-triangle"></i> Jumlah bayar kurang dari total!
                                </small>
                                <small id="kembalian-success" class="text-success" style="display:none;">
                                    <i class="fas fa-check-circle"></i> Pembayaran valid
                                </small>
                            </div>
                        </div>

                        <!-- Tombol Shortcut Nominal -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="fas fa-bolt me-1"></i>Shortcut Nominal:
                            </label>
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="10000">
                                    Rp 10.000
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="20000">
                                    Rp 20.000
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="50000">
                                    Rp 50.000
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="100000">
                                    Rp 100.000
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btn-pas">
                                    Uang Pas
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <hr>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between">
                    <button type="button" 
                            class="btn btn-danger" 
                            onclick="confirmDelete('{{ $transaksi->idtransaksi }}', '{{ $transaksi->pesanan->pelanggan->namapelanggan }}')">
                        <i class="fas fa-trash me-1"></i>Hapus Transaksi
                    </button>

                    <div class="d-flex gap-2">
                        <a href="{{ route('transaksis.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i>Batal
                        </a>
                        <button type="submit" class="btn btn-warning btn-lg" id="btn-submit">
                            <i class="fas fa-save me-1"></i>Perbarui Transaksi
                        </button>
                    </div>
                </div>
            </form>

            <!-- Hidden form for deletion -->
            <form id="delete-form" method="POST" 
                  action="{{ route('transaksis.destroy', $transaksi) }}" 
                  style="display: none;">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const totalInput = document.getElementById('total');
    const bayarInput = document.getElementById('bayar');
    const kembalianInput = document.getElementById('kembalian');
    const kembalianWarning = document.getElementById('kembalian-warning');
    const kembalianSuccess = document.getElementById('kembalian-success');
    const btnSubmit = document.getElementById('btn-submit');

    // Update kembalian
    function updateKembalian() {
        const total = parseFloat(totalInput.value) || 0;
        const bayar = parseFloat(bayarInput.value) || 0;
        const kembalian = bayar - total;

        if (bayar > 0) {
            kembalianInput.value = new Intl.NumberFormat('id-ID').format(Math.max(0, kembalian));
            
            if (kembalian < 0) {
                kembalianWarning.style.display = 'block';
                kembalianSuccess.style.display = 'none';
                kembalianInput.classList.add('text-danger');
                kembalianInput.classList.remove('text-success');
                btnSubmit.disabled = true;
            } else {
                kembalianWarning.style.display = 'none';
                kembalianSuccess.style.display = 'block';
                kembalianInput.classList.remove('text-danger');
                kembalianInput.classList.add('text-success');
                btnSubmit.disabled = false;
            }
        } else {
            kembalianInput.value = '0';
            kembalianWarning.style.display = 'none';
            kembalianSuccess.style.display = 'none';
            kembalianInput.classList.remove('text-danger', 'text-success');
            btnSubmit.disabled = true;
        }
    }

    // Calculate initial value
    updateKembalian();

    bayarInput.addEventListener('input', updateKembalian);

    // Shortcut nominal
    document.querySelectorAll('.btn-nominal').forEach(btn => {
        btn.addEventListener('click', function() {
            bayarInput.value = this.dataset.value;
            updateKembalian();
        });
    });

    document.getElementById('btn-pas').addEventListener('click', function() {
        bayarInput.value = totalInput.value;
        updateKembalian();
    });

    // Form validation
    document.getElementById('formEdit').addEventListener('submit', function(e) {
        const total = parseFloat(totalInput.value) || 0;
        const bayar = parseFloat(bayarInput.value) || 0;

        if (bayar < total) {
            e.preventDefault();
            alert('Jumlah bayar tidak boleh kurang dari total!');
            return false;
        }
    });
});

function confirmDelete(transaksiId, pelangganName) {
    if (confirm(`Apakah Anda yakin ingin menghapus transaksi ${transaksiId} untuk ${pelangganName}?\n\nTindakan ini akan menghapus seluruh grup transaksi terkait.\n\nTindakan ini tidak dapat dibatalkan.`)) {
        document.getElementById('delete-form').submit();
    }
}
</script>

<style>
.btn-nominal {
    min-width: 100px;
}

#kembalian.text-success {
    font-weight: bold;
    color: #198754 !important;
}

#kembalian.text-danger {
    font-weight: bold;
    color: #dc3545 !important;
}
</style>
@endsection
