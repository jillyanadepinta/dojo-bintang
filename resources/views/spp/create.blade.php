@extends('layouts.app')

@section('title', 'Catat Pembayaran SPP')

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $kelas = ['LUNAS' => 'bg-success', 'TERLAMBAT' => 'bg-danger', 'BELUM_LUNAS' => 'bg-warning text-dark'];
    @endphp

    <h2 class="page-title mb-0">Catat Pembayaran SPP</h2>
    <div class="accent"></div>

    <div class="card-soft p-4 mb-3" style="max-width:760px">
        <div class="text-muted">Siswa</div>
        <div class="fw-bold fs-5 mb-3">{{ $siswa->nama }} <small class="text-muted">({{ $siswa->nomor_anggota }})</small></div>

        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr><th>Periode</th><th class="text-end">Nominal</th><th>Jatuh Tempo</th><th>Status Saat Ini</th></tr>
            </thead>
            <tbody>
                @foreach ($tagihan as $t)
                    @php $st = $t->tentukanStatus(); @endphp
                    <tr>
                        <td>{{ $t->periode_label }}</td>
                        <td class="text-end">{{ $rp($t->nominal) }}</td>
                        <td>{{ $t->jatuh_tempo->translatedFormat('d M Y') }}</td>
                        <td><span class="badge {{ $kelas[$st->value] }}">{{ $st->label() }}</span></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td>Total</td>
                    <td class="text-end">{{ $rp($total) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
        <div class="form-text mt-2">Nominal mengikuti tagihan. Pembayaran sebagian (cicil) tidak tersedia.</div>
    </div>

    <div class="card-soft p-4" style="max-width:760px">
        <form method="POST" action="{{ route('spp.store') }}" novalidate>
            @csrf
            @foreach ($tagihan as $t)
                <input type="hidden" name="tagihan[]" value="{{ $t->id }}">
            @endforeach

            @error('tagihan')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            <div class="mb-3">
                <label for="tanggal_bayar" class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                <input type="date" id="tanggal_bayar" name="tanggal_bayar" max="{{ now()->toDateString() }}"
                       value="{{ old('tanggal_bayar', now()->toDateString()) }}"
                       @class(['form-control', 'is-invalid' => $errors->has('tanggal_bayar')])>
                @error('tanggal_bayar')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="metode" class="form-label">Metode <span class="text-danger">*</span></label>
                <select id="metode" name="metode" @class(['form-select', 'is-invalid' => $errors->has('metode')])>
                    @foreach ($metodeList as $m)
                        <option value="{{ $m->value }}" @selected(old('metode', 'TUNAI') === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
                @error('metode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3 d-none" id="boxReferensi">
                <label for="referensi_transfer" class="form-label">Referensi Transfer</label>
                <input type="text" id="referensi_transfer" name="referensi_transfer" value="{{ old('referensi_transfer') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('referensi_transfer')])>
                @error('referensi_transfer')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="catatan" class="form-label">Catatan</label>
                <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}"
                       @class(['form-control', 'is-invalid' => $errors->has('catatan')])>
                @error('catatan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-dojo"><i class="bi bi-check-lg"></i> Simpan Pembayaran</button>
                <a href="{{ route('spp.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            const metode = document.getElementById('metode');
            const kotak = document.getElementById('boxReferensi');
            const atur = () => kotak.classList.toggle('d-none', metode.value !== 'TRANSFER');
            metode.addEventListener('change', atur);
            atur();
        </script>
    @endpush
@endsection