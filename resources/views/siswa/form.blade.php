@extends('layouts.app')

@section('title', $siswa->exists ? 'Ubah Siswa' : 'Tambah Siswa')

@section('content')
    <h2 class="page-title mb-0">{{ $siswa->exists ? 'Ubah Data Siswa' : 'Tambah Siswa' }}</h2>
    <div class="accent"></div>

    <div class="card-soft p-4" style="max-width:760px">
        <form method="POST"
              action="{{ $siswa->exists ? route('siswa.update', $siswa) : route('siswa.store') }}"
              novalidate>
            @csrf
            @if ($siswa->exists)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label for="nomor_anggota" class="form-label">Nomor Anggota</label>
                <input type="text" id="nomor_anggota" class="form-control"
                       value="{{ $siswa->exists ? $siswa->nomor_anggota : $nomorBerikutnya }}" disabled>
            </div>

            @php
                $kolom = [
                    ['nama', 'Nama', 'text', true],
                    ['nama_orang_tua', 'Nama Orang Tua', 'text', true],
                    ['no_telepon', 'No. Telepon', 'text', false],
                ];
            @endphp

            @foreach ($kolom as [$nama, $label, $tipe, $wajib])
                <div class="mb-3">
                    <label for="{{ $nama }}" class="form-label">
                        {{ $label }} @if ($wajib)<span class="text-danger">*</span>@endif
                    </label>
                    <input type="{{ $tipe }}" id="{{ $nama }}" name="{{ $nama }}"
                           value="{{ old($nama, $siswa->{$nama}) }}"
                           @class(['form-control', 'is-invalid' => $errors->has($nama)])>
                    @error($nama)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach

            <div class="mb-3">
                <label for="tanggal_bergabung" class="form-label">Tanggal Bergabung <span class="text-danger">*</span></label>
                <input type="date" id="tanggal_bergabung" name="tanggal_bergabung"
                       value="{{ old('tanggal_bergabung', $siswa->tanggal_bergabung?->format('Y-m-d') ?? now()->toDateString()) }}"
                       @class(['form-control', 'is-invalid' => $errors->has('tanggal_bergabung')])>
                @error('tanggal_bergabung')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3"
                          @class(['form-control', 'is-invalid' => $errors->has('alamat')])>{{ old('alamat', $siswa->alamat) }}</textarea>
                @error('alamat')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dojo"><i class="bi bi-check-lg"></i> Simpan</button>
                <a href="{{ $siswa->exists ? route('siswa.show', $siswa) : route('siswa.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection