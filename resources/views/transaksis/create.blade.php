@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-cash-register me-2"></i>Tambah Transaksi (Pembayaran)</h5>
            <a href="{{ route('transaksis.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($pesanansBelumBayar->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                    <h5 class="text-muted">Tidak ada pesanan yang perlu dibayar</h5>
                    <p class="text-muted">Semua pesanan sudah lunas.</p>
                    <a href="{{ route('pesanans.index') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-arrow-left me-1"></i>Kembali ke Pesanan
                    </a>
                </div>
            @else
                <!-- Info Card -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Pilih pesanan</strong> yang akan dibayar dengan mencentang checkbox pada tabel di bawah.
                </div>

                <form action="{{ route('transaksis.store') }}" method="POST" id="formTransaksi">
                    @csrf

                    <!-- Tabel Pesanan -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Pesanan Belum Bayar</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%" class="text-center">
                                                <input type="checkbox" id="checkAll" class="form-check-input">
                                            </th>
                                            <th width="5%">No</th>
                                            <th width="15%">Pelanggan</th>
                                            <th width="35%">Detail Pesanan</th>
                                            <th width="15%">Total</th>
                                            <th width="10%">Petugas</th>
                                            <th width="15%">Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php 
                                            $no = 1;
                                        @endphp
                                        
                                        @foreach($pesanansBelumBayar as $groupKey => $grupPesanan)
                                            @php
                                                $firstPesanan = $grupPesanan->first();
                                                $pelanggan = $firstPesanan->pelanggan;
                                                $totalBayar = 0;
                                                
                                                foreach($grupPesanan as $p) {
                                                    $totalBayar += $p->jumlah * $p->menu->harga;
                                                }
                                                
                                                // Buat key unik untuk grup (idpelanggan-iduser-timestamp)
                                                $groupUniqueKey = $firstPesanan->idpelanggan . '-' . 
                                                                 $firstPesanan->iduser . '-' . 
                                                                 $firstPesanan->created_at->format('Y-m-d H:i');
                                            @endphp
                                            <tr class="pesanan-group" data-group-key="{{ $groupUniqueKey }}" data-total="{{ $totalBayar }}">
                                                <td class="text-center align-middle">
                                                    <input type="checkbox" 
                                                           class="form-check-input group-checkbox" 
                                                           data-group-key="{{ $groupUniqueKey }}"
                                                           data-total="{{ $totalBayar }}">
                                                </td>
                                                <td class="align-middle">{{ $no++ }}</td>
                                                <td class="align-middle">
                                                    <strong>{{ $pelanggan->namapelanggan }}</strong><br>
                                                    <small class="text-muted">{{ $pelanggan->nohp ?? '-' }}</small>
                                                </td>
                                                <td>
                                                    @foreach($grupPesanan as $pesanan)
                                                        <div class="mb-1">
                                                            <span class="badge bg-secondary">{{ $pesanan->jumlah }}x</span>
                                                            {{ $pesanan->menu->namamenu }}
                                                            <small class="text-muted">@ Rp {{ number_format($pesanan->menu->harga, 0, ',', '.') }}</small>
                                                            <input type="hidden" 
                                                                   class="pesanan-item" 
                                                                   data-group-key="{{ $groupUniqueKey }}"
                                                                   name="selected_pesanan_temp[{{ $groupUniqueKey }}][]" 
                                                                   value="{{ $pesanan->idpesanan }}"
                                                                   disabled>
                                                        </div>
                                                    @endforeach
                                                </td>
                                                <td class="align-middle">
                                                    <strong class="text-primary">Rp {{ number_format($totalBayar, 0, ',', '.') }}</strong>
                                                </td>
                                                <td class="align-middle">
                                                    <small>{{ $firstPesanan->user->namauser ?? $firstPesanan->user->name ?? 'Admin' }}</small>
                                                </td>
                                                <td class="align-middle">
                                                    <small>{{ $firstPesanan->created_at->format('d/m/Y') }}</small><br>
                                                    <small class="text-muted">{{ $firstPesanan->created_at->format('H:i') }}</small>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Form Pembayaran -->
                    <div class="card border-primary" id="form-pembayaran" style="display: none;">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Form Pembayaran</h6>
                        </div>
                        <div class="card-body">
                            <!-- Summary -->
                            <div class="alert alert-light border">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Jumlah Pesanan Dipilih:</strong>
                                        <p class="mb-0 text-primary fs-5" id="jumlah-dipilih">0 grup pesanan</p>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Total yang Harus Dibayar:</strong>
                                        <p class="mb-0 text-success fs-4 fw-bold" id="total-display">Rp 0</p>
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" name="total" id="input-total" value="0">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="bayar" class="form-label fw-bold">Jumlah Bayar <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" 
                                               name="bayar" 
                                               id="bayar" 
                                               class="form-control form-control-lg" 
                                               min="0" 
                                               placeholder="0" 
                                               required>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Kembalian</label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" 
                                               id="kembalian" 
                                               class="form-control form-control-lg" 
                                               readonly 
                                               value="0"
                                               style="background-color: #e9ecef;">
                                    </div>
                                    <small id="kembalian-warning" class="text-danger" style="display:none;">
                                        <i class="fas fa-exclamation-triangle"></i> Jumlah bayar kurang dari total
                                    </small>
                                </div>
                            </div>

                            <!-- Tombol Shortcut Nominal -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Shortcut Nominal:</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="10000">Rp 10.000</button>
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="20000">Rp 20.000</button>
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="50000">Rp 50.000</button>
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-value="100000">Rp 100.000</button>
                                    <button type="button" class="btn btn-outline-primary btn-nominal" id="btn-pas">Uang Pas</button>
                                </div>
                            </div>

                            <hr>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-lg" id="btn-submit" disabled>
                                    <i class="fas fa-check-circle me-1"></i>Proses Pembayaran
                                </button>
                                <button type="button" class="btn btn-secondary btn-lg" onclick="window.location.reload()">
                                    <i class="fas fa-redo me-1"></i>Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkAll = document.getElementById('checkAll');
    const groupCheckboxes = document.querySelectorAll('.group-checkbox');
    const formPembayaran = document.getElementById('form-pembayaran');
    const bayarInput = document.getElementById('bayar');
    const kembalianInput = document.getElementById('kembalian');
    const totalInput = document.getElementById('input-total');
    const totalDisplay = document.getElementById('total-display');
    const jumlahDipilih = document.getElementById('jumlah-dipilih');
    const kembalianWarning = document.getElementById('kembalian-warning');
    const btnSubmit = document.getElementById('btn-submit');

    // Check All
    checkAll.addEventListener('change', function() {
        groupCheckboxes.forEach(cb => {
            cb.checked = this.checked;
            togglePesananItems(cb);
        });
        updateTotal();
    });

    // Individual checkbox
    groupCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            togglePesananItems(this);
            updateTotal();
            
            // Update checkAll status
            const allChecked = Array.from(groupCheckboxes).every(cb => cb.checked);
            checkAll.checked = allChecked;
        });
    });

    // Toggle enable/disable hidden inputs
    function togglePesananItems(checkbox) {
        const groupKey = checkbox.dataset.groupKey;
        const pesananItems = document.querySelectorAll(`.pesanan-item[data-group-key="${groupKey}"]`);
        
        pesananItems.forEach(item => {
            if (checkbox.checked) {
                item.disabled = false;
                item.name = item.name.replace('_temp', '');
            } else {
                item.disabled = true;
                item.name = item.name.replace('selected_pesanan', 'selected_pesanan_temp');
            }
        });
    }

    // Update total
    function updateTotal() {
        const checkedBoxes = document.querySelectorAll('.group-checkbox:checked');
        let total = 0;
        
        checkedBoxes.forEach(cb => {
            total += parseFloat(cb.dataset.total);
        });

        totalInput.value = total;
        totalDisplay.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
        jumlahDipilih.textContent = checkedBoxes.length + ' grup pesanan';

        // Show/hide form pembayaran
        if (checkedBoxes.length > 0) {
            formPembayaran.style.display = 'block';
            formPembayaran.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            formPembayaran.style.display = 'none';
        }

        // Reset bayar dan kembalian
        bayarInput.value = '';
        kembalianInput.value = '0';
        updateKembalian();
    }

    // Update kembalian
    function updateKembalian() {
        const total = parseFloat(totalInput.value) || 0;
        const bayar = parseFloat(bayarInput.value) || 0;
        const kembalian = bayar - total;

        if (bayar > 0 && kembalian < 0) {
            kembalianInput.value = '0';
            kembalianWarning.style.display = 'block';
            btnSubmit.disabled = true;
        } else if (bayar > 0) {
            kembalianInput.value = new Intl.NumberFormat('id-ID').format(kembalian);
            kembalianWarning.style.display = 'none';
            btnSubmit.disabled = false;
        } else {
            kembalianInput.value = '0';
            kembalianWarning.style.display = 'none';
            btnSubmit.disabled = true;
        }
    }

    bayarInput.addEventListener('input', updateKembalian);

    // Shortcut nominal
    document.querySelectorAll('.btn-nominal').forEach(btn => {
        btn.addEventListener('click', function() {
            const value = this.dataset.value;
            if (value) {
                bayarInput.value = value;
            } else if (this.id === 'btn-pas') {
                bayarInput.value = totalInput.value;
            }
            updateKembalian();
        });
    });

    // Validasi form sebelum submit
    document.getElementById('formTransaksi').addEventListener('submit', function(e) {
        const checkedBoxes = document.querySelectorAll('.group-checkbox:checked');
        
        if (checkedBoxes.length === 0) {
            e.preventDefault();
            alert('Pilih minimal satu pesanan untuk dibayar!');
            return false;
        }

        const total = parseFloat(totalInput.value) || 0;
        const bayar = parseFloat(bayarInput.value) || 0;

        if (bayar < total) {
            e.preventDefault();
            alert('Jumlah bayar tidak boleh kurang dari total!');
            return false;
        }

        // Confirm
        const konfirmasi = confirm(`Proses pembayaran untuk ${checkedBoxes.length} grup pesanan dengan total Rp ${new Intl.NumberFormat('id-ID').format(total)}?`);
        if (!konfirmasi) {
            e.preventDefault();
            return false;
        }
    });
});
</script>

<style>
.btn-nominal {
    min-width: 100px;
}

.table td, .table th {
    vertical-align: middle;
}

.pesanan-group {
    transition: background-color 0.2s;
}

.pesanan-group:hover {
    background-color: #f8f9fa;
}

.group-checkbox {
    cursor: pointer;
    width: 18px;
    height: 18px;
}

#form-pembayaran {
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
@endsection