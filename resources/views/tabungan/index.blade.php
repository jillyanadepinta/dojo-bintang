@extends('layouts.app')

@section('title', 'Tabungan')

@section('content')
    @php $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.'); @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">Tabungan</h2>
            <div class="text-muted">Saldo tabungan setiap siswa</div>
            <div class="accent"></div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card-soft stat" style="--c:#c4262d">
                <div class="ikon"><i class="bi bi-piggy-bank-fill"></i></div>
                <div>
                    <div class="text-muted">Total Saldo Seluruh Siswa</div>
                    <div class="fw-bold fs-4">{{ $rp($totalSaldo) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-soft p-3 mb-3">
        <form method="GET" action="{{ route('tabungan.index') }}" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="cari" value="{{ request('cari') }}" class="form-control"
                       placeholder="Cari nama atau nomor anggota">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach ($statusList as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('tabungan.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card-soft p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Anggota</th>
                        <th>Nama</th>
                        <th>Status</th>
                        <th class="text-end">Saldo</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $s)
                        <tr>
                            <td>{{ $s->nomor_anggota }}</td>
                            <td class="fw-semibold">{{ $s->nama }}</td>
                            <td>
                                <span @class(['badge', 'bg-success' => $s->isAktif(), 'bg-secondary' => ! $s->isAktif()])>
                                    {{ $s->status->label() }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold">{{ $rp($s->saldo) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('tabungan.show', $s) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                @if ($s->isAktif())
                                    <a href="{{ route('tabungan.setoran.create', $s) }}" class="btn btn-sm btn-dojo">+ Setoran</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $daftar->links() }}</div>
    </div>
@endsection