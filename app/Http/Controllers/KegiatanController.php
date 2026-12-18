<?php

namespace App\Http\Controllers;

use App\Enums\JenisKegiatan;
use App\Http\Requests\KegiatanRequest;
use App\Models\Kegiatan;
use App\Services\KegiatanService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    public function __construct(private readonly KegiatanService $service)
    {
    }

    /** Jenis ditentukan dari URL (/pertandingan/... atau /ujian/...) dan harus cocok dengan kegiatannya. */
    private function jenisUntuk(Request $request, ?Kegiatan $kegiatan = null): JenisKegiatan
    {
        $jenis = JenisKegiatan::dariSlug($request->segment(1));

        if ($kegiatan) {
            abort_unless($kegiatan->jenis === $jenis, 404);
        }

        return $jenis;
    }

    public function create(Request $request): View
    {
        $jenis = $this->jenisUntuk($request);

        return view('kegiatan.form', ['kegiatan' => new Kegiatan(), 'jenis' => $jenis, 'slug' => $jenis->slug()]);
    }

    public function store(KegiatanRequest $request): RedirectResponse
    {
        $jenis = $this->jenisUntuk($request);
        $this->service->tambah($jenis, $request->validated());

        return redirect()
            ->route($jenis->slug().'.index', ['tab' => 'kegiatan'])
            ->with('sukses', "Kegiatan {$jenis->label()} berhasil ditambahkan.");
    }

    public function edit(Request $request, Kegiatan $kegiatan): View
    {
        $jenis = $this->jenisUntuk($request, $kegiatan);

        return view('kegiatan.form', ['kegiatan' => $kegiatan, 'jenis' => $jenis, 'slug' => $jenis->slug()]);
    }

    public function update(KegiatanRequest $request, Kegiatan $kegiatan): RedirectResponse
    {
        $jenis = $this->jenisUntuk($request, $kegiatan);
        $this->service->ubah($kegiatan, $request->validated());

        return redirect()
            ->route($jenis->slug().'.index', ['tab' => 'kegiatan'])
            ->with('sukses', 'Kegiatan berhasil diperbarui. Pembayaran yang sudah tercatat tidak berubah.');
    }

    public function destroy(Request $request, Kegiatan $kegiatan): RedirectResponse
    {
        $jenis = $this->jenisUntuk($request, $kegiatan);

        try {
            $this->service->hapus($kegiatan);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($jenis->slug().'.index', ['tab' => 'kegiatan'])
            ->with('sukses', 'Kegiatan berhasil dihapus.');
    }
}