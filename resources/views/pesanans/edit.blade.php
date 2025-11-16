@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Pesanan</h5>
        </div>
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="{{ route('pesanans.update', $pesanan) }}" method="POST" id="formPesanan">
                @csrf
                @method('PUT')
                
                <div class="mb-3">
                    <label for="idpelanggan" class="form-label">Pelanggan</label>
                    <select name="idpelanggan" id="idpelanggan" class="form-select @error('idpelanggan') is-invalid @enderror" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach($pelanggans as $pelanggan)
                            <option value="{{ $pelanggan->idpelanggan }}" 
                                {{ old('idpelanggan', $pesanan->idpelanggan) == $pelanggan->idpelanggan ? 'selected' : '' }}>
                                {{ $pelanggan->namapelanggan }} - {{ $pelanggan->nohp }}
                            </option>
                        @endforeach
                    </select>
                    @error('idpelanggan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <hr>
                <h6 class="mb-3">Daftar Menu Pesanan</h6>

                <div id="pesanan-container">
                    @foreach($relatedPesanans as $index => $relatedPesanan)
                    <div class="pesanan-item mb-3 border p-3 rounded">
                        <input type="hidden" name="pesanan[{{ $index }}][idpesanan]" value="{{ $relatedPesanan->idpesanan }}">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Menu</label>
                                <select name="pesanan[{{ $index }}][idmenu]" class="form-select menu-select" required>
                                    <option value="">-- Pilih Menu --</option>
                                    @foreach($menus as $menu)
                                        <option value="{{ $menu->idmenu }}" 
                                                data-harga="{{ $menu->harga }}"
                                                {{ $relatedPesanan->idmenu == $menu->idmenu ? 'selected' : '' }}>
                                            {{ $menu->namamenu }} - Rp {{ number_format($menu->harga, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Jumlah</label>
                                <input type="number" name="pesanan[{{ $index }}][jumlah]" 
                                       class="form-control jumlah-input" 
                                       min="1" value="{{ $relatedPesanan->jumlah }}" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="button" class="btn btn-danger btn-remove w-100" 
                                        {{ $relatedPesanans->count() <= 1 ? 'style=display:none;' : '' }}>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <small class="text-muted">Subtotal: <span class="subtotal fw-bold">Rp 0</span></small>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <button type="button" class="btn btn-success mb-3" id="btnTambahMenu">
                    <i class="fas fa-plus me-1"></i>Tambah Menu Lain
                </button>

                <div class="alert alert-info">
                    <strong>Total Keseluruhan: <span id="total-keseluruhan" class="fs-5 text-primary">Rp 0</span></strong>
                </div>

                <hr>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Pesanan
                    </button>
                    <a href="{{ route('pesanans.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let pesananIndex = {{ $relatedPesanans->count() }};

    document.getElementById('btnTambahMenu').addEventListener('click', function() {
        const container = document.getElementById('pesanan-container');
        const newItem = document.createElement('div');
        newItem.className = 'pesanan-item mb-3 border p-3 rounded';
        newItem.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Menu</label>
                    <select name="pesanan[${pesananIndex}][idmenu]" class="form-select menu-select" required>
                        <option value="">-- Pilih Menu --</option>
                        @foreach($menus as $menu)
                            <option value="{{ $menu->idmenu }}" data-harga="{{ $menu->harga }}">
                                {{ $menu->namamenu }} - Rp {{ number_format($menu->harga, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jumlah</label>
                    <input type="number" name="pesanan[${pesananIndex}][jumlah]" 
                           class="form-control jumlah-input" min="1" value="1" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger btn-remove w-100">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-12">
                    <small class="text-muted">Subtotal: <span class="subtotal fw-bold">Rp 0</span></small>
                </div>
            </div>
        `;
        container.appendChild(newItem);
        pesananIndex++;
        updateRemoveButtons();
        attachCalculationListeners(newItem);
        calculateAllTotals();
    });

    document.getElementById('pesanan-container').addEventListener('click', function(e) {
        if (e.target.closest('.btn-remove')) {
            e.target.closest('.pesanan-item').remove();
            updateRemoveButtons();
            calculateAllTotals();
        }
    });

    function updateRemoveButtons() {
        const items = document.querySelectorAll('.pesanan-item');
        items.forEach((item) => {
            const removeBtn = item.querySelector('.btn-remove');
            if (items.length > 1) {
                removeBtn.style.display = 'block';
            } else {
                removeBtn.style.display = 'none';
            }
        });
    }

    function calculateSubtotal(item) {
        const select = item.querySelector('.menu-select');
        const input = item.querySelector('.jumlah-input');
        const subtotalElement = item.querySelector('.subtotal');
        
        if (select.value && input.value) {
            const harga = parseInt(select.selectedOptions[0].getAttribute('data-harga'));
            const jumlah = parseInt(input.value);
            const subtotal = harga * jumlah;
            subtotalElement.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            return subtotal;
        }
        subtotalElement.textContent = 'Rp 0';
        return 0;
    }

    function calculateAllTotals() {
        let total = 0;
        document.querySelectorAll('.pesanan-item').forEach(item => {
            total += calculateSubtotal(item);
        });
        document.getElementById('total-keseluruhan').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    function attachCalculationListeners(item) {
        const select = item.querySelector('.menu-select');
        const input = item.querySelector('.jumlah-input');
        
        select.addEventListener('change', calculateAllTotals);
        input.addEventListener('input', calculateAllTotals);
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.pesanan-item').forEach(item => {
            attachCalculationListeners(item);
        });
        calculateAllTotals();
    });
</script>
@endsection