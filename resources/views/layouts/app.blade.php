
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title') - Inventory IconPlus</title>

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    {{-- Custom CSS --}}
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ asset('css/theme.css') }}?v={{ @filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
</head>

<body>

    {{-- SIDEBAR --}}
    <aside id="sidebar" class="sidebar">

        {{-- LOGO --}}
        <div class="sidebar-brand d-flex align-items-center gap-2">
    <img src="{{ asset('images/logo-pln-iconplus.png') }}"
         alt="Logo PLN Icon Plus"
         style="height: 80px; width: auto; object-fit: contain;">

    <span>IconPlus</span>
</div>

        <ul class="sidebar-menu">

            <li class="menu-title">Menu Utama</li>

            <li>
                <a href="{{ route('dashboard') }}"
                   class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>

            {{-- DATA MASTER KHUSUS ADMIN --}}
            @if (auth()->user()->isAdmin())

                <li class="menu-title">Data Master</li>

                <li>
                    <a href="{{ route('items.index') }}"
                       class="{{ request()->routeIs('items.*') ? 'active' : '' }}">
                        <i class="bi bi-box"></i> Barang
                    </a>
                </li>

                <li>
                    <a href="{{ route('categories.index') }}"
                       class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">
                        <i class="bi bi-tags"></i> Kategori
                    </a>
                </li>

                <li>
                    <a href="{{ route('units.index') }}"
                       class="{{ request()->routeIs('units.*') ? 'active' : '' }}">
                        <i class="bi bi-rulers"></i> Satuan
                    </a>
                </li>

                <li>
                    <a href="{{ route('suppliers.index') }}"
                       class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                        <i class="bi bi-truck"></i> Supplier
                    </a>
                </li>

                <li>
                    <a href="{{ route('locations.index') }}"
                       class="{{ request()->routeIs('locations.*') ? 'active' : '' }}">
                        <i class="bi bi-geo-alt"></i> Lokasi
                    </a>
                </li>

            @endif

            {{-- TRANSAKSI --}}
            <li class="menu-title">Transaksi</li>

            <li>
                <a href="{{ route('stock-ins.index') }}"
                   class="{{ request()->routeIs('stock-ins.*') ? 'active' : '' }}">
                    <i class="bi bi-box-arrow-in-down"></i> Stok Masuk
                </a>
            </li>

            <li>
                <a href="{{ route('stock-outs.index') }}"
                   class="{{ request()->routeIs('stock-outs.*') ? 'active' : '' }}">
                    <i class="bi bi-box-arrow-up"></i> Stok Keluar
                </a>
            </li>

            <li>
                <a href="{{ route('stock-transfers.index') }}"
                   class="{{ request()->routeIs('stock-transfers.*') ? 'active' : '' }}">
                    <i class="bi bi-arrow-left-right"></i> Pindah Barang
                </a>
            </li>

            <li>
                <a href="{{ route('stock-opnames.index') }}"
                   class="{{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check"></i> Stok Opname
                </a>
            </li>

            {{-- LAPORAN --}}
            <li class="menu-title">Laporan</li>

            <li>
                <a href="{{ route('reports.index') }}"
                   class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text"></i> Laporan
                </a>
            </li>

            {{-- PENGATURAN KHUSUS ADMIN --}}
            @if (auth()->user()->isAdmin())

                <li class="menu-title">Pengaturan</li>

                <li>
                    <a href="{{ route('users.index') }}"
                       class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i class="bi bi-people"></i> Pengguna
                    </a>
                </li>

                <li>
                    <a href="{{ route('activity-logs.index') }}"
                       class="{{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                        <i class="bi bi-activity"></i> Log Aktivitas
                    </a>
                </li>

            @endif

        </ul>
    </aside>

    <div class="overlay" id="overlay"></div>

    {{-- BAGIAN KANAN: NAVBAR + ISI --}}
    <div class="main">

        <nav class="topbar">

            {{-- Tombol Sidebar Mobile --}}
            <button class="btn btn-light d-lg-none" id="btnToggle">
                <i class="bi bi-list fs-5"></i>
            </button>

            {{-- Judul Halaman --}}
            <h5 class="mb-0 ms-2 ms-lg-0">
                @yield('title')
            </h5>

            {{-- INFORMASI ADMIN + TOMBOL LOGOUT --}}
            <div class="ms-auto d-flex align-items-center gap-3">

                {{-- Informasi Pengguna --}}
                <div class="d-flex align-items-center">

                    <i class="bi bi-person-circle fs-4 me-2"></i>

                    <span class="d-none d-sm-inline">
                        {{ auth()->user()->name }}

                        <span class="badge bg-primary">
                            {{ auth()->user()->role }}
                        </span>
                    </span>

                </div>

                {{-- Tombol Logout --}}
                <form method="POST"
                      action="{{ route('logout') }}"
                      class="m-0"
                      onsubmit="return confirm('Apakah Anda yakin ingin keluar dari aplikasi?')">

                    @csrf

                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        Keluar
                    </button>

                </form>

            </div>

        </nav>

        {{-- NOTIFIKASI SUCCESS --}}
        @if (session('success'))

            <div class="alert alert-success alert-dismissible fade show">

                {{ session('success') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        @endif

        {{-- NOTIFIKASI ERROR --}}
        @if (session('error'))

            <div class="alert alert-danger alert-dismissible fade show">

                {{ session('error') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        @endif

        {{-- KONTEN HALAMAN --}}
        <div class="content">
            @yield('content')
        </div>

    </div>

    {{-- BOOTSTRAP JAVASCRIPT --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- SIDEBAR JAVASCRIPT --}}
    <script>

        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        document.getElementById('btnToggle').addEventListener('click', function () {

            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');

        });

        overlay.addEventListener('click', function () {

            sidebar.classList.remove('show');
            overlay.classList.remove('show');

        });

    </script>

</body>
</html>
