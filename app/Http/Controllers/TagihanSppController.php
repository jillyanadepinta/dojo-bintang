<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuatTagihanSppRequest;
use App\Services\TagihanSppService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TagihanSppController extends Controller
{
    public function __construct(private readonly TagihanSppService $service)
    {
    }

    public function create(): View
    {
        return view('spp.tagihan-create', [
            'jumlahAktif' => $this->service->jumlahSiswaAktif(),
            'periodeDefault' => now()->format('Y-m'),
        ]);
    }

    public function store(BuatTagihanSppRequest $request): RedirectResponse
    {
        $d = $request->validated();
        $hasil = $this->service->buatUntukPeriode($d['periode'], (int) $d['nominal'], $d['jatuh_tempo']);

        if ($hasil['dibuat'] === 0 && $hasil['dilewati'] === 0) {
            return back()->withInput()->with('error', 'Tidak ada siswa aktif yang dapat ditagih.');
        }

        $pesan = "Tagihan periode {$d['periode']}: {$hasil['dibuat']} tagihan dibuat";
        if ($hasil['dilewati'] > 0) {
            $pesan .= ", {$hasil['dilewati']} siswa sudah punya tagihan (dilewati)";
        }

        return redirect()
            ->route('spp.index', ['tab' => 'tagihan', 'periode' => $d['periode']])
            ->with('sukses', $pesan.'.');
    }
}