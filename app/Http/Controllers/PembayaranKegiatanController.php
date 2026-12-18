<?php

namespace App\Http\Controllers;

use App\Enums\JenisKegiatan;
use App\Enums\MetodePembayaran;
use App\Http\Requests\PembatalanRequest;
use App\Http\Requests\PembayaranKegiatanRequest;
use App\Models\Kegiatan;
use App\Models\PembayaranKegiatan;
use App\Models\Siswa;
use App\Services\KegiatanService;
use App\Services\PembayaranKegiatanService;
use App\Services\TabunganService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PembayaranKegiatanController extends Controller
{
    public function __construct(
        private readonly PembayaranKegiatanService $pembayaran,
        private readonly KegiatanService $kegiatan,
        private readonly TabunganService $tabungan,
    ) {
    }

    private function jenisUntuk(Request $request): JenisKegiatan
    {
        return JenisKegiatan::dariSlug($request->segment(1));
    }

    public function index(Request $request): View
    {
        $jenis = $this->jenisUntuk($request);
        $filter = $request->validate([
            'tab' => ['nullable', 'in:pembayaran,kegiatan'],
            'kegiatan' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $tab = $filter['tab'] ?? 'pembayaran';

        return view('pembayaran-kegiatan.index', [
            'jenis' => $jenis,
            'slug' => $jenis->slug(),
            'tab' => $tab,
            'daftarKegiatan' => $this->kegiatan->daftar($jenis),
            'pembayaran' => $tab === 'pembayaran'
                ? $this->pembayaran->daftarPembayaran(
                    $jenis,
                    isset($filter['kegiatan']) ? (int) $filter['kegiatan'] : null,
                    $filter['cari'] ?? null,
                )
                : null,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $jenis = $this->jenisUntuk($request);
        $daftarKegiatan = $this->kegiatan->daftar($jenis);

        if ($daftarKegiatan->isEmpty()) {
            return redirect()
                ->route($jenis->slug().'.index', ['tab' => 'kegiatan'])
                ->with('error', "Buat kegiatan {$jenis->label()} (nama, periode, biaya) terlebih dahulu.");
        }

        return view('pembayaran-kegiatan.create', [
            'jenis' => $jenis,
            'slug' => $jenis->slug(),
            'siswaList' => $this->tabungan->siswaAktifDenganSaldo(),
            'kegiatanList' => $daftarKegiatan,
            'terpilih' => (int) $request->query('kegiatan'),
            'metodeList' => [MetodePembayaran::TRANSFER, MetodePembayaran::TABUNGAN],
        ]);
    }

    public function store(PembayaranKegiatanRequest $request): RedirectResponse
    {
        $jenis = $this->jenisUntuk($request);
        $data = $request->validated();

        $kegiatan = Kegiatan::findOrFail($data['kegiatan_id']);
        abort_unless($kegiatan->jenis === $jenis, 404);
        $siswa = Siswa::findOrFail($data['siswa_id']);

        try {
            $pembayaran = $this->pembayaran->catat($kegiatan, $siswa, $data, $request->user()->id);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $pesan = "Pembayaran {$jenis->label()} {$siswa->nama} berhasil dicatat.";
        if ($pembayaran->metode === MetodePembayaran::TABUNGAN) {
            $pesan .= ' Saldo tabungan dikurangi sebesar biaya kegiatan.';
        }

        return redirect()->route($jenis->slug().'.index')->with('sukses', $pesan);
    }

    public function batal(PembatalanRequest $request, PembayaranKegiatan $pembayaranKegiatan): RedirectResponse
    {
        abort_unless($pembayaranKegiatan->kegiatan->jenis === $this->jenisUntuk($request), 404);

        try {
            $this->pembayaran->batalkan($pembayaranKegiatan, $request->validated('alasan'), $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $pesan = 'Pembayaran dibatalkan.';
        if ($pembayaranKegiatan->metode === MetodePembayaran::TABUNGAN) {
            $pesan .= ' Saldo tabungan dikembalikan lewat transaksi pembalik.';
        }

        return back()->with('sukses', $pesan);
    }
}