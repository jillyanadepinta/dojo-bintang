<?php

namespace App\Http\Controllers;

use App\Enums\StatusSiswa;
use App\Http\Requests\KoreksiTransaksiRequest;
use App\Http\Requests\SetoranTabunganRequest;
use App\Models\Siswa;
use App\Models\TransaksiTabungan;
use App\Services\TabunganService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TabunganController extends Controller
{
    public function __construct(private readonly TabunganService $service)
    {
    }

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:AKTIF,NONAKTIF'],
        ]);

        return view('tabungan.index', [
            'daftar' => $this->service->daftar($filter['cari'] ?? null, $filter['status'] ?? null),
            'totalSaldo' => $this->service->totalSaldo(),
            'statusList' => StatusSiswa::cases(),
        ]);
    }

    public function show(Siswa $siswa): View
    {
        $tabungan = $siswa->lihatTabungan();

        return view('tabungan.show', [
            'siswa' => $siswa,
            'saldo' => $tabungan->hitungSaldo(),
            'riwayat' => $this->service->riwayat($tabungan),
        ]);
    }

    public function createSetoran(Siswa $siswa): View|RedirectResponse
    {
        if (! $siswa->isAktif()) {
            return redirect()->route('tabungan.show', $siswa)
                ->with('error', 'Siswa nonaktif tidak dapat menyetor tabungan.');
        }

        return view('tabungan.setoran', [
            'siswa' => $siswa,
            'saldo' => $siswa->lihatTabungan()->hitungSaldo(),
        ]);
    }

    public function storeSetoran(SetoranTabunganRequest $request, Siswa $siswa): RedirectResponse
    {
        try {
            $this->service->catatSetoran(
                $siswa->lihatTabungan(),
                (int) $request->validated('nominal'),
                $request->validated('tanggal'),
                $request->validated('keterangan'),
                $request->user()->id,
            );
        } catch (DomainException $e) {
            return redirect()->route('tabungan.show', $siswa)->with('error', $e->getMessage());
        }

        return redirect()->route('tabungan.show', $siswa)->with('sukses', 'Setoran berhasil dicatat. Saldo diperbarui.');
    }

    public function koreksi(KoreksiTransaksiRequest $request, TransaksiTabungan $transaksi): RedirectResponse
    {
        $siswa = $transaksi->tabungan->siswa;

        try {
            $this->service->koreksi($transaksi, $request->validated('alasan'), $request->user()->id);
        } catch (DomainException $e) {
            return redirect()->route('tabungan.show', $siswa)->with('error', $e->getMessage());
        }

        return redirect()->route('tabungan.show', $siswa)
            ->with('sukses', 'Setoran dikoreksi dengan transaksi pembalik. Riwayat asli tetap tersimpan.');
    }
}