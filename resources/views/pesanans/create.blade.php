@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Tambah Pesanan</h5>
        </div>
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form action="{{ route('pesanans.store') }}" method="POST" id="formPesanan">
                @csrf
                
                <div class="mb-3">
                    <label for="idpelanggan" class="form-label">Pelanggan</label>
                    <select name="idpelanggan" id="idpelanggan" class="form-select @error('idpelanggan') is-invalid @enderror" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach($pelanggans as $pelanggan)
                            <option value="{{ $pelanggan->idpelanggan }}" {{ old('idpelanggan') == $pelanggan->idpelanggan ? 'selected' : '' }}>
                                {{ $pelanggan->namapelanggan }}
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
                    <div class="pesanan-item mb-3 border p-3 rounded">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Menu</label>
                                <select name="pesanan[0][idmenu]" class="form-select @error('pesanan.0.idmenu') is-invalid @enderror" required>
                                    <option value="">-- Pilih Menu --</option>
                                    @foreach($menus as $menu)
                                        <option value="{{ $menu->idmenu }}">{{ $menu->namamenu }} - Rp {{ number_format($menu->harga, 0, ',', '.') }}</option>
                                    @endforeach
                                </select>
                                @error('pesanan.0.idmenu')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Jumlah</label>
                                <input type="number" name="pesanan[0][jumlah]" class="form-control @error('pesanan.0.jumlah') is-invalid @enderror" min="1" value="1" required>
                                @error('pesanan.0.jumlah')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="button" class="btn btn-danger btn-remove w-100" style="display:none;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="btn btn-success mb-3" id="btnTambahMenu">
                    <i class="fas fa-plus me-1"></i>Tambah Menu Lain
                </button>

                <hr>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Simpan Pesanan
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
    let pesananIndex = 1;

    document.getElementById('btnTambahMenu').addEventListener('click', function() {
        const container = document.getElementById('pesanan-container');
        const newItem = document.createElement('div');
        newItem.className = 'pesanan-item mb-3 border p-3 rounded';
        newItem.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Menu</label>
                    <select name="pesanan[${pesananIndex}][idmenu]" class="form-select" required>
                        <option value="">-- Pilih Menu --</option>
                        @foreach($menus as $menu)
                            <option value="{{ $menu->idmenu }}">{{ $menu->namamenu }} - Rp {{ number_format($menu->harga, 0, ',', '.') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jumlah</label>
                    <input type="number" name="pesanan[${pesananIndex}][jumlah]" class="form-control" min="1" value="1" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger btn-remove w-100">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(newItem);
        pesananIndex++;
        updateRemoveButtons();
    });

    document.getElementById('pesanan-container').addEventListener('click', function(e) {
        if (e.target.closest('.btn-remove')) {
            e.target.closest('.pesanan-item').remove();
            updateRemoveButtons();
        }
    });

    function updateRemoveButtons() {
        const items = document.querySelectorAll('.pesanan-item');
        items.forEach((item, index) => {
            const removeBtn = item.querySelector('.btn-remove');
            if (items.length > 1) {
                removeBtn.style.display = 'block';
            } else {
                removeBtn.style.display = 'none';
            }
        });
    }
</script>
@endsection