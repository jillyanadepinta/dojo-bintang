@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="page-title mb-0">Data Siswa</h2>
            <div class="accent"></div>
        </div>
        <a href="{{ route('siswa.create') }}" class="btn btn-dojo"><i class="bi bi-plus-lg"></i> Tambah Siswa</a>
    </div>

    <div class="card-soft p-3 mb-3">
        <form method="GET" action="{{ route('siswa.index') }}" class="row g-2">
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
                <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card-soft p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Anggota</th>
                        <th>Nama</th>
                        <th>Orang Tua</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $s)
                        <tr>
                            <td>{{ $daftar->firstItem() + $loop->index }}</td>
                            <td>{{ $s->nomor_anggota }}</td>
                            <td class="fw-semibold">{{ $s->nama }}</td>
                            <td>{{ $s->nama_orang_tua }}</td>
                            <td>
                                <span @class(['badge', 'bg-success' => $s->isAktif(), 'bg-secondary' => ! $s->isAktif()])>
                                    {{ $s->status->label() }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('siswa.show', $s) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                <a href="{{ route('siswa.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>

                                @if ($s->isAktif())
                                    <form method="POST" action="{{ route('siswa.nonaktifkan', $s) }}" class="d-inline"
                                          onsubmit="return confirm('Nonaktifkan siswa ini? Riwayat, saldo, dan tunggakan tetap tersimpan.')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-warning" type="submit">Nonaktifkan</button>
                                    </form>
                                @endif

                                @if ($s->bisaDihapus())
                                    <form method="POST" action="{{ route('siswa.destroy', $s) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus permanen data siswa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Data siswa tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $daftar->links() }}</div>
    </div>
@endsection