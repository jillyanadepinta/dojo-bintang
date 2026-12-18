@extends('layouts.app')

@section('title', 'Pembayaran '.$jenis->label())

@section('content')
    @php $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">Pembayaran {{ $jenis->label() }}</h2>
            <div class="text-muted">Dibayar lewat transfer atau memakai dana tabungan, dicatat oleh admin</div>
            <div class="accent"></div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route($slug.'.kegiatan.create') }}" class="btn btn-outline-dark"><i class="bi bi-plus-lg"></i> Tambah Kegiatan</a>
            <a href="{{ route($slug.'.create') }}" class="btn btn-dojo"><i class="bi bi-cash-coin"></i> Catat Pembayaran</a>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a @class(['nav-link', 'active' => $tab === 'pembayaran']) href="{{ route($slug.'.index', ['tab' => 'pembayaran']) }}">Pembayaran</a>
        </li>
        <li class="nav-item">
            <a @class(['nav-link', 'active' => $tab === 'kegiatan']) href="{{ route($slug.'.index', ['tab' => 'kegiatan']) }}">Kegiatan (Biaya)</a>
        </li>
    </ul>

    @if ($tab === 'pembayaran')
        @if ($errors->has('alasan'))
            <div class="alert alert-danger">{{ $errors->first('alasan') }}</div>
        @endif

        <div class="card-soft p-3 mb-3">
            <form method="GET" action="{{ route($slug.'.index') }}" class="row g-2">
                <input type="hidden" name="tab" value="pembayaran">
                <div class="col-md-4">
                    <select name="kegiatan" class="form-select">
                        <option value="">Semua kegiatan</option>
                        @foreach ($daftarKegiatan as $k)
                            <option value="{{ $k->id }}" @selected((string) request('kegiatan') === (string) $k->id)>{{ $k->nama }} ({{ $k->periode }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama atau nomor anggota">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-dark" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route($slug.'.index', ['tab' => 'pembayaran']) }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-soft p-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Siswa</th>
                            <th>Kegiatan</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pembayaran as $p)
                            <tr>
                                <td>{{ $p->tanggal_bayar->translatedFormat('d M Y') }}</td>
                                <td class="fw-semibold">{{ $p->siswa->nama }}</td>
                                <td>{{ $p->kegiatan->nama }} <span class="text-muted small">({{ $p->kegiatan->periode }})</span></td>
                                <td class="text-end">{{ $rp($p->nominal) }}</td>
                                <td>
                                    <span @class(['badge', 'bg-info text-dark' => $p->metode->value === 'TRANSFER', 'bg-warning text-dark' => $p->metode->value === 'TABUNGAN'])>
                                        {{ $p->metode->label() }}
                                    </span>
                                </td>
                                <td>
                                    <span @class(['badge', 'bg-success' => ! $p->isDibatalkan(), 'bg-secondary' => $p->isDibatalkan()])>
                                        {{ $p->status_pencatatan->label() }}
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    @if ($p->isDibatalkan())
                                        Dibatalkan: {{ $p->alasan_pembatalan }}
                                    @else
                                        {{ $p->referensi_transfer ? 'Ref: '.$p->referensi_transfer : ($p->catatan ?: '-') }}
                                    @endif
                                </td>
                                <td class="text-end">
                                    @unless ($p->isDibatalkan())
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#modalBatal"
                                                data-url="{{ route($slug.'.batal', $p) }}"
                                                data-tabungan="{{ $p->metode->value === 'TABUNGAN' ? '1' : '0' }}"
                                                data-info="{{ $p->siswa->nama }} - {{ $p->kegiatan->nama }}">
                                            Batalkan
                                        </button>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pembayaran {{ strtolower($jenis->label()) }} tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $pembayaran->links() }}</div>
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
                        <div class="form-text">Riwayat tidak dihapus.</div>
                        <div class="alert alert-warning mt-3 mb-0 d-none" id="infoTabungan">
                            Pembayaran ini memakai tabungan. Saldo akan dikembalikan lewat transaksi pembalik.
                        </div>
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
                    document.getElementById('infoTabungan').classList.toggle('d-none', tombol.dataset.tabungan !== '1');
                    document.getElementById('alasan').value = '';
                });
            </script>
        @endpush
    @else
        <div class="card-soft p-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Periode</th>
                            <th class="text-end">Biaya</th>
                            <th class="text-center">Pembayaran Aktif</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarKegiatan as $k)
                            <tr>
                                <td class="fw-semibold">{{ $k->nama }}</td>
                                <td>{{ $k->periode }}</td>
                                <td class="text-end">{{ $rp($k->biaya) }}</td>
                                <td class="text-center">{{ $k->jumlah_aktif }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route($slug.'.create', ['kegiatan' => $k->id]) }}" class="btn btn-sm btn-dojo">Catat Pembayaran</a>
                                    <a href="{{ route($slug.'.kegiatan.edit', $k) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                                    @if ($k->pembayaran_count === 0)
                                        <form method="POST" action="{{ route($slug.'.kegiatan.destroy', $k) }}" class="d-inline"
                                              onsubmit="return confirm('Hapus kegiatan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada kegiatan. Klik <strong>Tambah Kegiatan</strong> untuk menentukan nama, periode, dan biaya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection