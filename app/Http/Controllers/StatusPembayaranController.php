<?php

namespace App\Http\Controllers;

use App\Enums\JenisKegiatan;
use App\Enums\StatusPembayaran;
use App\Services\KegiatanService;
use App\Services\StatusPembayaranService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StatusPembayaranController extends Controller
{
    public function __construct(
        private readonly StatusPembayaranService $status,
        private readonly KegiatanService $kegiatan,
    ) {
    }

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'jenis' => ['nullable', 'in:spp,pertandingan,ujian'],
            'periode' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'status' => ['nullable', 'in:LUNAS,BELUM_LUNAS,TERLAMBAT'],
            'kegiatan' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $jenis = $filter['jenis'] ?? 'spp';
        $status = $filter['status'] ?? null;
        $cari = $filter['cari'] ?? null;

        if ($jenis === 'spp') {
            // Tanpa parameter periode = bulan berjalan. Periode dikosongkan = semua periode.
            $periode = $request->has('periode') ? ($filter['periode'] ?? null) : now()->format('Y-m');

            return view('status.index', [
                'jenis' => 'spp',
                'periode' => $periode,
                'ringkasan' => $this->status->ringkasanSpp($periode),
                'daftar' => $this->status->daftarSpp($periode, $status, $cari),
                'statusList' => StatusPembayaran::cases(),
            ]);
        }

        $enum = JenisKegiatan::dariSlug($jenis);
        $daftarKegiatan = $this->kegiatan->daftar($enum);
        $kegiatan = isset($filter['kegiatan'])
            ? ($daftarKegiatan->firstWhere('id', (int) $filter['kegiatan']) ?? $daftarKegiatan->first())
            : $daftarKegiatan->first();

        return view('status.index', [
            'jenis' => $jenis,
            'jenisLabel' => $enum->label(),
            'daftarKegiatan' => $daftarKegiatan,
            'kegiatan' => $kegiatan,
            'ringkasan' => $kegiatan ? $this->status->ringkasanKegiatan($kegiatan) : null,
            'daftar' => $kegiatan ? $this->status->daftarKegiatan($kegiatan, $status, $cari) : null,
        ]);
    }
}