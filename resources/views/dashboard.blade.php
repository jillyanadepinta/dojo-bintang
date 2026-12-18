@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">Dashboard</h2>
            <div class="text-muted">Selamat datang, {{ auth()->user()->nama_lengkap }}!</div>
            <div class="accent"></div>
        </div>
        <span class="badge rounded-pill text-bg-light border px-3 py-2">
            <i class="bi bi-calendar3"></i> Periode Aktif: {{ $ringkasan['periode_label'] }}
        </span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-soft stat" style="--c:#16294f">
                <div class="ikon"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="text-muted">Total Siswa</div>
                    <div class="angka">{{ $ringkasan['total_siswa'] }}</div>
                    <small class="text-muted">siswa aktif</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-soft stat" style="--c:#198754">
                <div class="ikon"><i class="bi bi-check-lg"></i></div>
                <div>
                    <div class="text-muted">SPP Lunas</div>
                    <div class="angka">{{ $ringkasan['spp_lunas'] }}</div>
                    <small class="text-muted">
                        {{ $ringkasan['spp_total'] > 0 ? $ringkasan['persen_lunas'].'% dari total' : 'belum ada tagihan periode ini' }}
                    </small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-soft stat" style="--c:#e9a21f">
                <div class="ikon"><i class="bi bi-clock-fill"></i></div>
                <div>
                    <div class="text-muted">SPP Belum Lunas</div>
                    <div class="angka">{{ $ringkasan['spp_belum_lunas'] }}</div>
                    <small class="text-muted">
                        {{ $ringkasan['spp_total'] > 0 ? $ringkasan['persen_belum'].'% dari total' : 'belum ada tagihan periode ini' }}
                        @if ($ringkasan['spp_terlambat'] > 0)
                            &middot; {{ $ringkasan['spp_terlambat'] }} terlambat
                        @endif
                    </small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-soft stat" style="--c:#c4262d">
                <div class="ikon"><i class="bi bi-piggy-bank-fill"></i></div>
                <div>
                    <div class="text-muted">Total Tabungan</div>
                    <div class="fw-bold fs-4">{{ $rp($ringkasan['total_tabungan']) }}</div>
                    <small class="text-muted">saldo seluruh siswa</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card-soft p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill"></i> Ringkasan Pembayaran</h5>
                <canvas id="grafikPembayaran" height="170"></canvas>
                <div class="small text-muted mt-2">Total pembayaran tercatat per bulan (pembayaran yang dibatalkan tidak dihitung).</div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-soft p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history"></i> Pembayaran Terbaru</h5>
                    <a href="{{ route('status.index') }}" class="btn btn-sm btn-dark">Lihat Status <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Nama Siswa</th><th>Jenis</th><th>Tanggal</th><th class="text-end">Nominal</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($ringkasan['terbaru'] as $b)
                                <tr>
                                    <td class="fw-semibold">{{ $b['siswa'] }}</td>
                                    <td>{{ $b['jenis'] }}</td>
                                    <td>{{ $b['tanggal']->translatedFormat('d M Y') }}</td>
                                    <td class="text-end">{{ $rp($b['nominal']) }}</td>
                                    <td><span class="badge {{ $b['kelas'] }}">{{ $b['status'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran tercatat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            const g = @json($ringkasan['grafik']);
            const rupiah = (v) => 'Rp ' + Number(v).toLocaleString('id-ID');

            new Chart(document.getElementById('grafikPembayaran'), {
                type: 'bar',
                data: {
                    labels: g.labels,
                    datasets: [
                        { label: 'SPP', data: g.spp, backgroundColor: '#16294f' },
                        { label: 'Pertandingan', data: g.pertandingan, backgroundColor: '#e9a21f' },
                        { label: 'Ujian', data: g.ujian, backgroundColor: '#c4262d' },
                    ],
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { callbacks: { label: (c) => c.dataset.label + ': ' + rupiah(c.parsed.y) } },
                    },
                    scales: { y: { beginAtZero: true, ticks: { callback: rupiah } } },
                },
            });
        </script>
    @endpush
@endsection