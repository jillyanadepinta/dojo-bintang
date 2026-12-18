@extends('layouts.app')

@section('title', 'Status Pembayaran')

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $kelas = ['LUNAS' => 'bg-success', 'TERLAMBAT' => 'bg-danger', 'BELUM_LUNAS' => 'bg-warning text-dark'];
    @endphp

    <style>
        .nav-pills .nav-link { color: var(--navy); }
        .nav-pills .nav-link.active { background: var(--red); color: #fff; }
    </style>

    <div>
        <h2 class="page-title mb-0">Status Pembayaran</h2>
        <div class="text-muted">Pantau siapa yang sudah dan belum membayar</div>
        <div class="accent"></div>
    </div>

    <ul class="nav nav-pills mb-3">
        @foreach (['spp' => 'SPP', 'pertandingan' => 'Pertandingan', 'ujian' => 'Ujian'] as $kode => $label)
            <li class="nav-item">
                <a @class(['nav-link', 'active' => $jenis === $kode]) href="{{ route('status.index', ['jenis' => $kode]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    @if ($jenis === 'spp')
        {{-- ===================== SPP ===================== --}}
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="card-soft stat" style="--c:#198754">
                    <div class="ikon"><i class="bi bi-check-lg"></i></div>
                    <div><div class="text-muted">Lunas</div><div class="angka">{{ $ringkasan['lunas'] }}</div></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card-soft stat" style="--c:#e9a21f">
                    <div class="ikon"><i class="bi bi-clock-fill"></i></div>
                    <div><div class="text-muted">Belum Lunas</div><div class="angka">{{ $ringkasan['belum_lunas'] }}</div></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card-soft stat" style="--c:#c4262d">
                    <div class="ikon"><i class="bi bi-exclamation-lg"></i></div>
                    <div><div class="text-muted">Terlambat</div><div class="angka">{{ $ringkasan['terlambat'] }}</div></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card-soft stat" style="--c:#16294f">
                    <div class="ikon"><i class="bi bi-cash-stack"></i></div>
                    <div>
                        <div class="text-muted">Total Tunggakan</div>
                        <div class="fw-bold fs-5">{{ $rp($ringkasan['tunggakan']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-soft p-3 mb-3">
            <form method="GET" action="{{ route('status.index') }}" class="row g-2">
                <input type="hidden" name="jenis" value="spp">
                <div class="col-md-3">
                    <input type="month" name="periode" value="{{ $periode }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statusList as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama atau nomor anggota">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-dark" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route('status.index').'?jenis=spp&periode=' }}" class="btn btn-outline-secondary" title="Tampilkan semua periode">Semua Periode</a>
                </div>
            </form>
            <div class="small text-muted mt-2">
                Menampilkan: <strong>{{ $periode ? \Carbon\Carbon::createFromFormat('!Y-m', $periode)->translatedFormat('F Y') : 'semua periode' }}</strong>.
                Pilih <em>Terlambat</em> dengan <em>Semua Periode</em> untuk melihat seluruh tunggakan.
            </div>
        </div>

        <div class="card-soft p-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Anggota</th>
                            <th>Siswa</th>
                            <th>Periode</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-end">Dibayar</th>
                            <th class="text-end">Sisa</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $t)
                            @php
                                $st = $t->tentukanStatus();
                                $sisa = max(0, (float) $t->nominal - (float) $t->totalDibayar());
                            @endphp
                            <tr>
                                <td>{{ $t->siswa->nomor_anggota }}</td>
                                <td class="fw-semibold">
                                    {{ $t->siswa->nama }}
                                    @if (! $t->siswa->isAktif())
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td>{{ $t->periode_label }}</td>
                                <td class="text-end">{{ $rp($t->nominal) }}</td>
                                <td class="text-end">{{ $rp($t->totalDibayar()) }}</td>
                                <td class="text-end">{{ $rp($sisa) }}</td>
                                <td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td>
                                <td><span class="badge {{ $kelas[$st->value] }}">{{ $st->label() }}</span></td>
                                <td class="text-end">
                                    @if ($st !== \App\Enums\StatusPembayaran::LUNAS)
                                        <a href="{{ route('spp.create', ['tagihan' => [$t->id]]) }}" class="btn btn-sm btn-dojo">Bayar</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada tagihan yang sesuai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $daftar->links() }}</div>
        </div>
    @else
        {{-- ===================== PERTANDINGAN / UJIAN ===================== --}}
        @if (! $kegiatan)
            <div class="card-soft p-4">
                <p class="mb-2">Belum ada kegiatan {{ strtolower($jenisLabel) }}.</p>
                <a href="{{ route($jenis.'.kegiatan.create') }}" class="btn btn-dojo">Tambah Kegiatan {{ $jenisLabel }}</a>
            </div>
        @else
            <div class="card-soft p-3 mb-3">
                <form method="GET" action="{{ route('status.index') }}" class="row g-2">
                    <input type="hidden" name="jenis" value="{{ $jenis }}">
                    <div class="col-md-4">
                        <select name="kegiatan" class="form-select">
                            @foreach ($daftarKegiatan as $k)
                                <option value="{{ $k->id }}" @selected($kegiatan->id === $k->id)>{{ $k->nama }} ({{ $k->periode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">Semua</option>
                            <option value="LUNAS" @selected(request('status') === 'LUNAS')>Lunas</option>
                            <option value="BELUM_LUNAS" @selected(request('status') === 'BELUM_LUNAS')>Belum Tercatat</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama atau nomor anggota">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button class="btn btn-dark" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                        <a href="{{ route('status.index', ['jenis' => $jenis]) }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6 col-xl-3">
                    <div class="card-soft stat" style="--c:#198754">
                        <div class="ikon"><i class="bi bi-check-lg"></i></div>
                        <div><div class="text-muted">Sudah Membayar</div><div class="angka">{{ $ringkasan['sudah'] }}</div></div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-soft stat" style="--c:#e9a21f">
                        <div class="ikon"><i class="bi bi-hourglass-split"></i></div>
                        <div><div class="text-muted">Belum Tercatat</div><div class="angka">{{ $ringkasan['belum'] }}</div></div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-soft stat" style="--c:#16294f">
                        <div class="ikon"><i class="bi bi-cash-stack"></i></div>
                        <div>
                            <div class="text-muted">Total Terkumpul</div>
                            <div class="fw-bold fs-5">{{ $rp($ringkasan['total']) }}</div>
                            <small class="text-muted">Biaya per siswa {{ $rp($kegiatan->biaya) }}</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-soft stat" style="--c:#c4262d">
                        <div class="ikon"><i class="bi bi-wallet2"></i></div>
                        <div>
                            <div class="text-muted">Metode</div>
                            <div class="fw-bold">Transfer {{ $ringkasan['transfer'] }} &middot; Tabungan {{ $ringkasan['tabungan'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($jenis === 'pertandingan')
                <div class="alert alert-info small">
                    Sistem tidak menyimpan daftar peserta, jadi "Belum Tercatat" berarti siswa aktif yang belum tercatat membayar.
                    Tidak semua siswa wajib mengikuti pertandingan.
                </div>
            @endif

            <div class="card-soft p-3">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Anggota</th>
                                <th>Siswa</th>
                                <th>Status</th>
                                <th>Tanggal Bayar</th>
                                <th>Metode</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $s)
                                <tr>
                                    <td>{{ $s->nomor_anggota }}</td>
                                    <td class="fw-semibold">
                                        {{ $s->nama }}
                                        @if (! $s->isAktif())
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($s->pembayaran_id)
                                            <span class="badge bg-success">Lunas</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Belum Tercatat</span>
                                        @endif
                                    </td>
                                    <td>{{ $s->tgl_bayar ? \Carbon\Carbon::parse($s->tgl_bayar)->translatedFormat('d M Y') : '-' }}</td>
                                    <td>{{ $s->metode_bayar ? \App\Enums\MetodePembayaran::from($s->metode_bayar)->label() : '-' }}</td>
                                    <td class="text-end">{{ $s->nominal_bayar ? $rp($s->nominal_bayar) : '-' }}</td>
                                    <td class="text-end">
                                        @unless ($s->pembayaran_id)
                                            <a href="{{ route($jenis.'.create', ['kegiatan' => $kegiatan->id]) }}" class="btn btn-sm btn-dojo">Catat</a>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data yang sesuai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $daftar->links() }}</div>
            </div>
        @endif
    @endif
@endsection