@extends('layouts.app')

@section('title', 'Detail Siswa')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">{{ $siswa->nama }}</h2>
            <div class="text-muted">No. Anggota {{ $siswa->nomor_anggota }}</div>
            <div class="accent"></div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('siswa.edit', $siswa) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
            <a href="{{ route('siswa.index') }}" class="btn btn-outline-dark">Kembali</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card-soft stat" style="--c:#16294f">
                <div class="ikon"><i class="bi bi-person-check-fill"></i></div>
                <div>
                    <div class="text-muted">Status</div>
                    <div class="fw-bold fs-5">{{ $siswa->status->label() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-soft stat" style="--c:#c4262d">
                <div class="ikon"><i class="bi bi-piggy-bank-fill"></i></div>
                <div>
                    <div class="text-muted">Saldo Tabungan</div>
                    <div class="fw-bold fs-5">Rp {{ number_format((float) $ringkasan['saldo'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-soft stat" style="--c:#e9a21f">
                <div class="ikon"><i class="bi bi-exclamation-lg"></i></div>
                <div>
                    <div class="text-muted">Tunggakan SPP</div>
                    <div class="fw-bold fs-5">Rp {{ number_format((float) $ringkasan['tunggakan'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-soft p-4 mb-3">
        <h5 class="fw-bold mb-3">Data Siswa</h5>
        <dl class="row mb-0">
            <dt class="col-sm-3">Nama Orang Tua</dt><dd class="col-sm-9">{{ $siswa->nama_orang_tua }}</dd>
            <dt class="col-sm-3">No. Telepon</dt><dd class="col-sm-9">{{ $siswa->no_telepon ?: '-' }}</dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $siswa->alamat ?: '-' }}</dd>
            <dt class="col-sm-3">Tanggal Bergabung</dt><dd class="col-sm-9">{{ $siswa->tanggal_bergabung->translatedFormat('d F Y') }}</dd>
        </dl>
    </div>

    @if ($siswa->isAktif())
        <form method="POST" action="{{ route('siswa.nonaktifkan', $siswa) }}"
              onsubmit="return confirm('Nonaktifkan siswa ini? Riwayat, saldo, dan tunggakan tetap tersimpan.')">
            @csrf
            @method('PATCH')
            <button class="btn btn-outline-warning" type="submit"><i class="bi bi-person-dash"></i> Nonaktifkan Siswa</button>
        </form>
    @else
        <div class="alert alert-secondary mb-0">Siswa ini nonaktif. Setoran tabungan dan tagihan baru tidak dapat dibuat, tetapi riwayat dan tunggakan lama tetap tersimpan.</div>
    @endif
@endsection