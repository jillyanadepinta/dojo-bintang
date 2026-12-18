<?php

namespace App\Http\Controllers;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Http\Requests\PembatalanRequest;
use App\Http\Requests\PembayaranSppRequest;
use App\Models\PembayaranSPP;
use App\Services\PembayaranSppService;
use App\Services\TagihanSppService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PembayaranSppController extends Controller
{
    public function __construct(
        private readonly PembayaranSppService $pembayaran,
        private readonly TagihanSppService $tagihan,
    ) {
    }

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'tab' => ['nullable', 'in:tagihan,riwayat'],
            'periode' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'status' => ['nullable', 'in:LUNAS,BELUM_LUNAS,TERLAMBAT'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $filter['tab'] ?? 'tagihan';
        $periode = $filter['periode'] ?? now()->format('Y-m');
        $cari = $filter['cari'] ?? null;

        return view('spp.index', [
            'tab' => $tab,
            'periode' => $periode,
            'statusList' => StatusPembayaran::cases(),
            'daftarTagihan' => $tab === 'tagihan'
                ? $this->tagihan->daftar($periode, $filter['status'] ?? null, $cari)
                : null,
            'riwayat' => $tab === 'riwayat' ? $this->pembayaran->daftarRiwayat($cari) : null,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $ids = array_values(array_unique(array_map(
            'intval',
            array_filter((array) $request->query('tagihan', []), 'is_numeric')
        )));

        if (! $ids) {
            return redirect()->route('spp.index')->with('error', 'Pilih minimal satu tagihan yang akan dibayar.');
        }

        try {
            $tagihan = $this->pembayaran->ambilTagihanUntukBayar($ids);
        } catch (DomainException $e) {
            return redirect()->route('spp.index')->with('error', $e->getMessage());
        }

        return view('spp.create', [
            'tagihan' => $tagihan,
            'siswa' => $tagihan->first()->siswa,
            'total' => $tagihan->sum(fn ($t) => (float) $t->nominal),
            'metodeList' => [MetodePembayaran::TUNAI, MetodePembayaran::TRANSFER],
        ]);
    }

    public function store(PembayaranSppRequest $request): RedirectResponse
    {
        $ids = array_map('intval', $request->validated('tagihan'));

        try {
            $hasil = $this->pembayaran->catat($ids, $request->validated(), $request->user()->id);
        } catch (DomainException $e) {
            return redirect()->route('spp.index')->with('error', $e->getMessage());
        }

        return redirect()
            ->route('spp.index', ['tab' => 'riwayat'])
            ->with('sukses', "{$hasil->count()} pembayaran SPP berhasil dicatat. Status tagihan diperbarui.");
    }

    public function batal(PembatalanRequest $request, PembayaranSPP $pembayaranSpp): RedirectResponse
    {
        try {
            $this->pembayaran->batalkan($pembayaranSpp, $request->validated('alasan'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Pembayaran dibatalkan. Status tagihan dihitung ulang dan dapat dibayar kembali bila perlu.');
    }
}