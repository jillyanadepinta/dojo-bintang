@extends('layouts.app')

@section('title', 'Catat Pembayaran '.$jenis->label())

@section('content')
    <h2 class="page-title mb-0">Catat Pembayaran {{ $jenis->label() }}</h2>
    <div class="accent"></div>

    <div class="card-soft p-4" style="max-width:760px">
        <form method="POST" action="{{ route($slug.'.store') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="siswa_id" class="form-label">Siswa <span class="text-danger">*</span></label>
                <select id="siswa_id" name="siswa_id" @class(['form-select', 'is-invalid' => $errors->has('siswa_id')])>
                    <option value="">Pilih siswa</option>
                    @foreach ($siswaList as $s)
                        <option value="{{ $s->id }}" data-saldo="{{ $s->saldo }}" @selected((string) old('siswa_id') === (string) $s->id)>
                            {{ $s->nomor_anggota }} - {{ $s->nama }}
                        </option>
                    @endforeach
                </select>
                @error('siswa_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Saldo tabungan: <strong id="infoSaldo">-</strong></div>
            </div>

            <div class="mb-3">
                <label for="kegiatan_id" class="form-label">Kegiatan <span class="text-danger">*</span></label>
                <select id="kegiatan_id" name="kegiatan_id" @class(['form-select', 'is-invalid' => $errors->has('kegiatan_id')])>
                    <option value="">Pilih kegiatan</option>
                    @foreach ($kegiatanList as $k)
                        <option value="{{ $k->id }}" data-biaya="{{ $k->biaya }}"
                                @selected((string) old('kegiatan_id', $terpilih ?: '') === (string) $k->id)>
                            {{ $k->nama }} ({{ $k->periode }})
                        </option>
                    @endforeach
                </select>
                @error('kegiatan_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Biaya: <strong id="infoBiaya">-</strong> (nominal mengikuti biaya kegiatan, tidak bisa dicicil)</div>
            </div>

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
                <label class="form-label d-block">Metode <span class="text-danger">*</span></label>
                @foreach ($metodeList as $m)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="metode" id="metode_{{ $m->value }}"
                               value="{{ $m->value }}" @checked(old('metode', 'TRANSFER') === $m->value)>
                        <label class="form-check-label" for="metode_{{ $m->value }}">{{ $m->label() }}</label>
                    </div>
                @endforeach
                @error('metode')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
                <div class="form-text">Satu pembayaran memakai satu metode. Saldo tabungan hanya berkurang bila Tabungan dipilih.</div>
            </div>

            <div class="alert alert-danger d-none" id="peringatanSaldo">
                Saldo tabungan siswa tidak cukup untuk biaya kegiatan ini. Pilih Transfer, atau catat setoran tabungan lebih dulu.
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
                <a href="{{ route($slug.'.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
            const siswa = document.getElementById('siswa_id');
            const kegiatan = document.getElementById('kegiatan_id');
            const kotakReferensi = document.getElementById('boxReferensi');
            const peringatan = document.getElementById('peringatanSaldo');

            function perbarui() {
                const s = siswa.selectedOptions[0];
                const k = kegiatan.selectedOptions[0];
                const saldo = s && s.dataset.saldo !== undefined ? parseFloat(s.dataset.saldo) : null;
                const biaya = k && k.dataset.biaya !== undefined ? parseFloat(k.dataset.biaya) : null;
                const metode = document.querySelector('input[name=metode]:checked')?.value;

                document.getElementById('infoSaldo').textContent = saldo === null ? '-' : rp(saldo);
                document.getElementById('infoBiaya').textContent = biaya === null ? '-' : rp(biaya);
                kotakReferensi.classList.toggle('d-none', metode !== 'TRANSFER');
                peringatan.classList.toggle('d-none', !(metode === 'TABUNGAN' && saldo !== null && biaya !== null && saldo < biaya));
            }

            siswa.addEventListener('change', perbarui);
            kegiatan.addEventListener('change', perbarui);
            document.querySelectorAll('input[name=metode]').forEach((el) => el.addEventListener('change', perbarui));
            perbarui();
        </script>
    @endpush
@endsection