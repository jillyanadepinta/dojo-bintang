@extends('layouts.app')

@section('title', 'Pembayaran SPP')

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $kelas = ['LUNAS' => 'bg-success', 'TERLAMBAT' => 'bg-danger', 'BELUM_LUNAS' => 'bg-warning text-dark'];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">Pembayaran SPP</h2>
            <div class="accent"></div>
        </div>
        <a href="{{ route('spp.tagihan.create') }}" class="btn btn-dojo"><i class="bi bi-plus-lg"></i> Buat Tagihan Periode</a>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a @class(['nav-link', 'active' => $tab === 'tagihan']) href="{{ route('spp.index', ['tab' => 'tagihan']) }}">Tagihan</a>
        </li>
        <li class="nav-item">
            <a @class(['nav-link', 'active' => $tab === 'riwayat']) href="{{ route('spp.index', ['tab' => 'riwayat']) }}">Riwayat Pembayaran</a>
        </li>
    </ul>

    @if ($tab === 'tagihan')
        <div class="card-soft p-3 mb-3">
            <form method="GET" action="{{ route('spp.index') }}" class="row g-2">
                <input type="hidden" name="tab" value="tagihan">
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
                    <a href="{{ route('spp.index', ['tab' => 'tagihan']) }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <form method="GET" action="{{ route('spp.create') }}">
            <div class="card-soft p-3">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th></th>
                                <th>No. Anggota</th>
                                <th>Siswa</th>
                                <th>Periode</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Dibayar</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftarTagihan as $t)
                                @php $st = $t->tentukanStatus(); @endphp
                                <tr>
                                    <td>
                                        <input type="checkbox" class="form-check-input" name="tagihan[]" value="{{ $t->id }}"
                                               @disabled($st === \App\Enums\StatusPembayaran::LUNAS)>
                                    </td>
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
                                    <td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td>
                                    <td><span class="badge {{ $kelas[$st->value] }}">{{ $st->label() }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Belum ada tagihan untuk periode ini. Klik <strong>Buat Tagihan Periode</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($daftarTagihan->count() > 0)
                    <div class="mt-3">
                        <button type="submit" class="btn btn-dojo"><i class="bi bi-cash-coin"></i> Catat Pembayaran Tagihan Terpilih</button>
                        <span class="text-muted small ms-2">Pilih satu atau beberapa periode milik satu siswa.</span>
                    </div>
                @endif

                <div class="mt-3">{{ $daftarTagihan->links() }}</div>
            </div>
        </form>
    @else
        @if ($errors->has('alasan'))
            <div class="alert alert-danger">{{ $errors->first('alasan') }}</div>
        @endif

        <div class="card-soft p-3 mb-3">
            <form method="GET" action="{{ route('spp.index') }}" class="row g-2">
                <input type="hidden" name="tab" value="riwayat">
                <div class="col-md-9">
                    <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama atau nomor anggota">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-dark" type="submit"><i class="bi bi-funnel"></i> Cari</button>
                    <a href="{{ route('spp.index', ['tab' => 'riwayat']) }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-soft p-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal Bayar</th>
                            <th>Siswa</th>
                            <th>Periode</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayat as $p)
                            <tr>
                                <td>{{ $p->tanggal_bayar->translatedFormat('d M Y') }}</td>
                                <td class="fw-semibold">{{ $p->tagihan->siswa->nama }}</td>
                                <td>{{ $p->tagihan->periode_label }}</td>
                                <td class="text-end">{{ $rp($p->nominal) }}</td>
                                <td>{{ $p->metode->label() }}</td>
                                <td>
                                    <span @class(['badge', 'bg-success' => ! $p->isDibatalkan(), 'bg-secondary' => $p->isDibatalkan()])>
                                        {{ $p->status_pencatatan->label() }}
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    @if ($p->isDibatalkan())
                                        Dibatalkan: {{ $p->alasan_pembatalan }}
                                    @else
                                        {{ $p->catatan ?: '-' }}
                                    @endif
                                </td>
                                <td class="text-end">
                                    @unless ($p->isDibatalkan())
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#modalBatal"
                                                data-url="{{ route('spp.batal', $p) }}"
                                                data-info="{{ $p->tagihan->siswa->nama }} - {{ $p->tagihan->periode_label }}">
                                            Batalkan
                                        </button>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pembayaran SPP tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $riwayat->links() }}</div>
        </div>

        <div class="modal fade" id="modalBatal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" id="formBatal" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title">Batalkan Pembayaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Pembayaran: <strong id="infoBatal"></strong></p>
                        <label class="form-label" for="alasan">Alasan pembatalan <span class="text-danger">*</span></label>
                        <input type="text" name="alasan" id="alasan" class="form-control" maxlength="255" required>
                        <div class="form-text">Riwayat tidak dihapus. Setelah dibatalkan, tagihan dapat dibayar ulang.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-danger">Batalkan Pembayaran</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                document.getElementById('modalBatal').addEventListener('show.bs.modal', (e) => {
                    const tombol = e.relatedTarget;
                    document.getElementById('formBatal').action = tombol.dataset.url;
                    document.getElementById('infoBatal').textContent = tombol.dataset.info;
                    document.getElementById('alasan').value = '';
                });
            </script>
        @endpush
    @endif
@endsection