@extends('layouts.app')

@section('title', ($kegiatan->exists ? 'Ubah' : 'Tambah').' Kegiatan '.$jenis->label())

@section('content')
    <h2 class="page-title mb-0">{{ $kegiatan->exists ? 'Ubah' : 'Tambah' }} Kegiatan {{ $jenis->label() }}</h2>
    <div class="accent"></div>

    <div class="card-soft p-4" style="max-width:760px">
        <form method="POST"
              action="{{ $kegiatan->exists ? route($slug.'.kegiatan.update', $kegiatan) : route($slug.'.kegiatan.store') }}"
              novalidate>
            @csrf
            @if ($kegiatan->exists)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label for="nama" class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $kegiatan->nama) }}"
                       @class(['form-control', 'is-invalid' => $errors->has('nama')])>
                @error('nama')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="periode" class="form-label">Periode <span class="text-danger">*</span></label>
                <input type="text" id="periode" name="periode" value="{{ old('periode', $kegiatan->periode) }}"
                       placeholder="Contoh: 2026 Ganjil"
                       @class(['form-control', 'is-invalid' => $errors->has('periode')])>
                @error('periode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Hanya label teks untuk membedakan kegiatan. Bukan jadwal.</div>
            </div>

            <div class="mb-4">
                <label for="biaya" class="form-label">Biaya (Rp) <span class="text-danger">*</span></label>
                <input type="number" id="biaya" name="biaya" min="1" step="1"
                       value="{{ old('biaya', $kegiatan->exists ? (int) $kegiatan->biaya : '') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('biaya')])>
                @error('biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($kegiatan->exists)
                    <div class="form-text">Pembayaran yang sudah tercatat menyimpan biaya lamanya dan tidak ikut berubah.</div>
                @endif
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dojo"><i class="bi bi-check-lg"></i> Simpan</button>
                <a href="{{ route($slug.'.index', ['tab' => 'kegiatan']) }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection