@extends('layouts.app')

@section('title', 'Setoran Tabungan')

@section('content')
    @php $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

    <h2 class="page-title mb-0">Setoran Tabungan</h2>
    <div class="accent"></div>

    <div class="card-soft p-4 mb-3" style="max-width:760px">
        <div class="text-muted">Siswa</div>
        <div class="fw-bold fs-5">{{ $siswa->nama }} <small class="text-muted">({{ $siswa->nomor_anggota }})</small></div>
        <div class="mt-2 text-muted">Saldo saat ini</div>
        <div class="fw-bold fs-4">{{ $rp($saldo) }}</div>
    </div>

    <div class="card-soft p-4" style="max-width:760px">
        <form method="POST" action="{{ route('tabungan.setoran.store', $siswa) }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="tanggal" class="form-label">Tanggal Setoran <span class="text-danger">*</span></label>
                <input type="date" id="tanggal" name="tanggal" max="{{ now()->toDateString() }}"
                       value="{{ old('tanggal', now()->toDateString()) }}"
                       @class(['form-control', 'is-invalid' => $errors->has('tanggal')])>
                @error('tanggal')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="nominal" class="form-label">Nominal Setoran (Rp) <span class="text-danger">*</span></label>
                <input type="number" id="nominal" name="nominal" min="1" step="1" value="{{ old('nominal') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('nominal')])>
                @error('nominal')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Setoran dilakukan langsung ke dojo (tunai), bukan transfer online.</div>
            </div>

            <div class="mb-4">
                <label for="keterangan" class="form-label">Keterangan</label>
                <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('keterangan')])>
                @error('keterangan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dojo"><i class="bi bi-check-lg"></i> Simpan Setoran</button>
                <a href="{{ route('tabungan.show', $siswa) }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection