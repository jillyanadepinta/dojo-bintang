@extends('layouts.app')

@section('title', 'Tabungan '.$siswa->nama)

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $kelasJenis = [
            'SETORAN' => 'bg-success',
            'PENGGUNAAN' => 'bg-danger',
            'PEMBALIK_SETORAN' => 'bg-warning text-dark',
            'PEMBALIK_PENGGUNAAN' => 'bg-info text-dark',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">Tabungan {{ $siswa->nama }}</h2>
            <div class="text-muted">No. Anggota {{ $siswa->nomor_anggota }}</div>
            <div class="accent"></div>
        </div>
        <div class="d-flex gap-2">
            @if ($siswa->isAktif())
                <a href="{{ route('tabungan.setoran.create', $siswa) }}" class="btn btn-dojo"><i class="bi bi-plus-lg"></i> Setoran</a>
            @endif
            <a href="{{ route('tabungan.index') }}" class="btn btn-outline-dark">Kembali</a>
        </div>
    </div>

    @if ($errors->has('alasan'))
        <div class="alert alert-danger">{{ $errors->first('alasan') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card-soft stat" style="--c:#c4262d">
                <div class="ikon"><i class="bi bi-piggy-bank-fill"></i></div>
                <div>
                    <div class="text-muted">Saldo Saat Ini</div>
                    <div class="fw-bold fs-4">{{ $rp($saldo) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-soft stat" style="--c:#16294f">
                <div class="ikon"><i class="bi bi-person-check-fill"></i></div>
                <div>
                    <div class="text-muted">Status Siswa</div>
                    <div class="fw-bold fs-5">{{ $siswa->status->label() }}</div>
                </div>
            </div>
        </div>
    </div>

    @unless ($siswa->isAktif())
        <div class="alert alert-secondary">Siswa ini nonaktif. Setoran baru tidak dapat dicatat, tetapi saldo dan riwayat tetap tersimpan.</div>
    @endunless

    <div class="card-soft p-3">
        <h5 class="fw-bold mb-3">Riwayat Transaksi</h5>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th class="text-end">Nominal</th>
                        <th>Keterangan</th>
                        <th>Dicatat Oleh</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $t)
                        @php $efek = $t->hitungEfekSaldo(); @endphp
                        <tr>
                            <td>{{ $t->tanggal->translatedFormat('d M Y') }}</td>
                            <td><span class="badge {{ $kelasJenis[$t->jenis->value] }}">{{ $t->jenis->label() }}</span></td>
                            <td @class(['text-end fw-semibold', 'text-success' => $efek >= 0, 'text-danger' => $efek < 0])>
                                {{ $efek >= 0 ? '+' : '-' }}{{ $rp(abs($efek)) }}
                            </td>
                            <td class="small text-muted">{{ $t->keterangan ?: '-' }}</td>
                            <td class="small">{{ $t->admin->nama_lengkap }}</td>
                            <td class="text-end">
                                @if ($t->jenis === \App\Enums\JenisTransaksiTabungan::SETORAN)
                                    @if ($t->transaksiPembalik)
                                        <span class="badge bg-secondary">Sudah dikoreksi</span>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#modalKoreksi"
                                                data-url="{{ route('tabungan.koreksi', $t) }}"
                                                data-info="Setoran {{ $rp($t->nominal) }} tanggal {{ $t->tanggal->translatedFormat('d M Y') }}">
                                            Koreksi
                                        </button>
                                    @endif
                                @elseif ($t->jenis === \App\Enums\JenisTransaksiTabungan::PENGGUNAAN)
                                    <span class="small text-muted">via pembatalan pembayaran</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi tabungan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $riwayat->links() }}</div>
    </div>

    <div class="modal fade" id="modalKoreksi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="formKoreksi" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Koreksi Setoran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Transaksi: <strong id="infoKoreksi"></strong></p>
                    <label class="form-label" for="alasan">Alasan koreksi <span class="text-danger">*</span></label>
                    <input type="text" name="alasan" id="alasan" class="form-control" maxlength="200" required>
                    <div class="form-text">
                        Sistem membuat transaksi pembalik, riwayat asli tidak dihapus. Saldo berkurang sebesar nominal setoran
                        dan koreksi ditolak bila saldo menjadi negatif.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Koreksi Setoran</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('modalKoreksi').addEventListener('show.bs.modal', (e) => {
                const tombol = e.relatedTarget;
                document.getElementById('formKoreksi').action = tombol.dataset.url;
                document.getElementById('infoKoreksi').textContent = tombol.dataset.info;
                document.getElementById('alasan').value = '';
            });
        </script>
    @endpush
@endsection