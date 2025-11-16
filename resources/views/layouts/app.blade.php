<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }} - Sistem Kasir Restoran</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
   <style>
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f4f6f9;
    }

    /* Sidebar */
    .sidebar {
        min-height: 100vh;
        background-color: #212529;
        padding-top: 20px;
        box-shadow: 2px 0 6px rgba(0,0,0,0.1);
    }

    .sidebar .nav-link {
        color: #e9ecef;
        padding: 10px 18px;
        margin: 4px 10px;
        border-radius: 6px;
        font-weight: 500;
        transition: 0.2s;
    }

    .sidebar .nav-link:hover {
        background-color: #343a40;
        color: #fff;
    }

    .sidebar .nav-link.active {
        background-color: #0d6efd;
        color: #fff;
        box-shadow: 0 2px 6px rgba(13, 110, 253, 0.3);
    }

    /* Navbar */
    .navbar {
        background-color: #212529 !important;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .navbar-brand {
        font-weight: 600;
        font-size: 20px;
        color: #fff !important;
    }

    .navbar-nav .nav-link {
        color: #fff !important;
        font-weight: 500;
    }

    /* Main content */
    .main-content {
        padding: 25px;
    }

    /* Card Style */
    .card {
        border: 1px solid #e1e1e1;
        border-radius: 8px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    }

    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e1e1e1;
        font-weight: 600;
    }

    /* Input focus */
    .form-control:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.25);
    }

    /* Table header */
    .table thead th {
        background-color: #f1f3f5;
        border-bottom: 2px solid #dee2e6;
    }
</style>


</head>
<body>
    <div id="app">
        @if(Auth::check())          
        <nav class="navbar navbar-expand-lg navbar-dark">
            <div class="container-fluid">
                <a class="navbar-brand" href="{{ route('dashboard') }}">
                    Restaurant
                </a>
                
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            {{ Auth::user()->namauser }} ({{ ucfirst(Auth::user()->role) }})
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                Keluar</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container-fluid">
            <div class="row">
                <!-- Sidebar -->
                <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('dashboard')) ? 'active' : '' }}" href="{{ route('dashboard') }}">
                                Dashboard
                            </a>
                        </li>
                        
                        @if(in_array(Auth::user()->role, ['admin']))
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('mejas.*')) ? 'active' : '' }}" href="{{ route('mejas.index') }}">
                                Meja
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('menus.*')) ? 'active' : '' }}" href="{{ route('menus.index') }}">
                                Menu
                            </a>
                        </li>
                        @endif
                        
                        @if(in_array(Auth::user()->role, ['waiter']))
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('menus.*')) ? 'active' : '' }}" href="{{ route('menus.index') }}">
                                Menu
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('pelanggans.*')) ? 'active' : '' }}" href="{{ route('pelanggans.index') }}">
                                Pelanggan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('pesanans.*')) ? 'active' : '' }}" href="{{ route('pesanans.index') }}">
                                Pesanan
                            </a>
                        </li>
                        @endif
                        
                        @if(Auth::user()->role == 'kasir')
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('transaksis.*')) ? 'active' : '' }}" href="{{ route('transaksis.index') }}">
                                Transaksi
                            </a>
                        </li>
                        @endif
                        
                        @if(in_array(Auth::user()->role, ['waiter', 'kasir', 'owner']))
                        <li class="nav-item">
                            <a class="nav-link {{ (request()->routeIs('laporan.*')) ? 'active' : '' }}" href="{{ route('laporan.index') }}">
                                Laporan
                            </a>
                        </li>
                        @endif
                    </ul>
                </nav>

                <!-- Konten Utama -->
                <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                    @yield('content')
                </main>
            </div>
        </div>
        @else
            @yield('content')
        @endif
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
        @csrf
    </form>
</body>
</html>
