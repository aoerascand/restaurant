@extends('layouts.app')

@section('content')
<div class="container">
    <h2 class="mb-4 fw-semibold">Dashboard</h2>
    <p class="text-muted">Selamat datang, <span class="fw-bold">{{ Auth::user()->namauser }}</span>!</p>

    @if(session('success'))
        <div class="alert alert-success shadow-sm border-0">
            <strong>Sukses!</strong> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger shadow-sm border-0">
            <strong>Error:</strong> {{ session('error') }}
        </div>
    @endif

    <div class="row">
        @php
            $cards = [
                ['value' => $data['total_menu'], 'label' => 'Total Menu'],
                ['value' => $data['total_pelanggan'], 'label' => 'Total Pelanggan'],
                ['value' => $data['pesanan_hari_ini'], 'label' => 'Pesanan Hari Ini'],
                ['value' => $data['total_transaksi'], 'label' => 'Total Transaksi'],
            ];
        @endphp

        @foreach($cards as $c)
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body text-center">
                    <p class="text-muted mb-1" style="font-size: 14px">{{ $c['label'] }}</p>
                    <h3 class="fw-bold">{{ $c['value'] }}</h3>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    @if($userRole == 'kasir')
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body text-center">
                    <p class="text-muted mb-1">Transaksi Hari Ini</p>
                    <h3 class="fw-bold">{{ $data['transaksi_hari_ini'] ?? 0 }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body text-center">
                    <p class="text-muted mb-1">Pendapatan Hari Ini</p>
                    <h3 class="fw-bold">Rp {{ number_format($data['total_penghasilan_hari'] ?? 0, 0, ',', '.') }}</h3>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body text-center text-muted">
                    <p>Tanggal: <strong>{{ date('d F Y') }}</strong></p>
                    <p>Waktu: <strong>{{ date('H:i') }}</strong></p>
                    <p>Role: <strong>{{ ucfirst(Auth::user()->role) }}</strong></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
