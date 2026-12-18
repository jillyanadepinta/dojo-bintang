@extends('layouts.app')

@section('title', 'Buat Tagihan SPP')

@section('content')
    <h2 class="page-title mb-0">Buat Tagihan Periode</h2>
    <div class="accent"></div>

    <div class="card-soft p-4" style="max-width:760px">
        <div class="alert alert-info">
            Tagihan dibuat untuk <strong>{{ $jumlahAktif }} siswa aktif</strong> yang belum punya tagihan pada periode ini.
            Siswa nonaktif tidak ditagih. Menjalankannya lagi pada periode yang sama hanya menambah siswa yang belum punya tagihan.
        </div>

        <form method="POST" action="{{ route('spp.tagihan.store') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="periode" class="form-label">Periode <span class="text-danger">*</span></label>
                <input type="month" id="periode" name="periode" value="{{ old('periode', $periodeDefault) }}"
                       @class(['form-control', 'is-invalid' => $errors->has('periode')])>
                @error('periode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="nominal" class="form-label">Nominal SPP (Rp) <span class="text-danger">*</span></label>
                <input type="number" id="nominal" name="nominal" min="1" step="1" value="{{ old('nominal') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('nominal')])>
                @error('nominal')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="jatuh_tempo" class="form-label">Jatuh Tempo <span class="text-danger">*</span></label>
                <input type="date" id="jatuh_tempo" name="jatuh_tempo" value="{{ old('jatuh_tempo') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('jatuh_tempo')])>
                @error('jatuh_tempo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dojo"><i class="bi bi-check-lg"></i> Buat Tagihan</button>
                <a href="{{ route('spp.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection