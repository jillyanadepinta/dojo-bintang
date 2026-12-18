<?php

namespace App\Http\Controllers;

use App\Enums\StatusSiswa;
use App\Http\Requests\SiswaRequest;
use App\Models\Siswa;
use App\Services\SiswaService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    public function __construct(private readonly SiswaService $service)
    {
    }

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:AKTIF,NONAKTIF'],
        ]);

        return view('siswa.index', [
            'daftar' => $this->service->daftar($filter['cari'] ?? null, $filter['status'] ?? null),
            'statusList' => StatusSiswa::cases(),
        ]);
    }

    public function create(): View
    {
        return view('siswa.form', [
            'siswa' => new Siswa(),
            'nomorBerikutnya' => $this->service->nomorBerikutnya(),
        ]);
    }

    public function store(SiswaRequest $request): RedirectResponse
    {
        $siswa = $this->service->tambah($request->validated());

        return redirect()
            ->route('siswa.show', $siswa)
            ->with('sukses', "Siswa berhasil ditambahkan dengan nomor anggota {$siswa->nomor_anggota}. Tabungan otomatis dibuat dengan saldo Rp 0.");
    }

    public function show(Siswa $siswa): View
    {
        return view('siswa.show', [
            'siswa' => $siswa,
            'ringkasan' => $this->service->ringkasan($siswa),
        ]);
    }

    public function edit(Siswa $siswa): View
    {
        return view('siswa.form', ['siswa' => $siswa]);
    }

    public function update(SiswaRequest $request, Siswa $siswa): RedirectResponse
    {
        $this->service->ubah($siswa, $request->validated());

        return redirect()->route('siswa.show', $siswa)->with('sukses', 'Data siswa berhasil diperbarui.');
    }

    public function nonaktifkan(Siswa $siswa): RedirectResponse
    {
        $this->service->nonaktifkan($siswa);

        return back()->with('sukses', "Siswa {$siswa->nama} dinonaktifkan. Riwayat, saldo, dan tunggakan tetap tersimpan.");
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        try {
            $this->service->hapus($siswa);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('siswa.index')->with('sukses', 'Data siswa berhasil dihapus.');
    }
}