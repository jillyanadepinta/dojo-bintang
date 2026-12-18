<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - Dojo Bintang Kediri</title>
    @include('partials.head')
</head>
<body>
@php
    // [label, ikon, nama route (null = belum tersedia), pola route aktif]
    $menu = [
        ['Dashboard', 'bi-house-door-fill', 'dashboard', 'dashboard'],
        ['Data Siswa', 'bi-people-fill', 'siswa.index', 'siswa.*'],
        ['Pembayaran SPP', 'bi-credit-card-fill', 'spp.index', 'spp.*'],
        ['Tabungan', 'bi-piggy-bank-fill', 'tabungan.index', 'tabungan.*'],
        ['Pembayaran Pertandingan', 'bi-trophy-fill', 'pertandingan.index', 'pertandingan.*'],
        ['Pembayaran Ujian', 'bi-award-fill', 'ujian.index', 'ujian.*'],
        ['Status Pembayaran', 'bi-clipboard-check-fill', 'status.index', 'status.*'],
        ['Laporan', 'bi-bar-chart-fill', null, null],
    ];
@endphp

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div class="brand-logo"><i class="bi bi-star-fill"></i></div>
        <h6>DOJO BINTANG</h6>
        <small>KEDIRI</small>
    </div>

    <ul class="menu">
        @foreach ($menu as [$label, $ikon, $route, $pola])
            <li>
                <a href="{{ $route ? route($route) : '#' }}"
                   @class(['active' => $pola && request()->routeIs($pola), 'disabled' => ! $route])
                   @if (! $route) title="Belum tersedia" @endif>
                    <i class="bi {{ $ikon }}"></i> {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="menu-bottom">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
        </form>
    </div>
</aside>

<div class="main">
    <header class="topbar">
        <button class="btn btn-light d-lg-none" type="button" id="btnMenu"><i class="bi bi-list fs-5"></i></button>
        <div class="judul">
            <div class="fw-semibold">Sistem Informasi Administrasi Siswa dan Pembayaran</div>
            <small>Dojo Bintang Kediri</small>
        </div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="avatar">{{ strtoupper(substr(auth()->user()->nama_lengkap, 0, 1)) }}</span>
            <span class="fw-semibold d-none d-sm-inline">{{ auth()->user()->nama_lengkap }}</span>
        </div>
    </header>

    <main class="content">
        @if (session('sukses'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('sukses') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <span>&copy; {{ date('Y') }} Dojo Bintang Kediri. Sistem Informasi Administrasi Siswa dan Pembayaran.</span>
        <em class="d-none d-md-inline">Disiplin &bull; Semangat &bull; Berprestasi</em>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('btnMenu')?.addEventListener('click', () => {
        document.getElementById('sidebar').classList.toggle('open');
    });
</script>
@stack('scripts')
</body>
</html>