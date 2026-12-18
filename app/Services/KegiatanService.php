<?php

namespace App\Services;

use App\Enums\JenisKegiatan;
use App\Models\Kegiatan;
use DomainException;
use Illuminate\Support\Collection;

class KegiatanService
{
    /** Kegiatan satu jenis, terbaru di atas, beserta jumlah pembayaran. */
    public function daftar(JenisKegiatan $jenis): Collection
    {
        return Kegiatan::query()
            ->where('jenis', $jenis->value)
            ->withCount([
                'pembayaran',
                'pembayaran as jumlah_aktif' => fn ($q) => $q->aktif(),
            ])
            ->orderByDesc('id')
            ->get();
    }

    public function tambah(JenisKegiatan $jenis, array $data): Kegiatan
    {
        return Kegiatan::create($data + ['jenis' => $jenis]);
    }

    /** Pembayaran yang sudah tercatat menyimpan salinan biaya, jadi tidak ikut berubah. */
    public function ubah(Kegiatan $kegiatan, array $data): Kegiatan
    {
        $kegiatan->update($data);

        return $kegiatan;
    }

    public function hapus(Kegiatan $kegiatan): void
    {
        if ($kegiatan->pembayaran()->exists()) {
            throw new DomainException('Kegiatan sudah memiliki pembayaran (termasuk yang dibatalkan) dan tidak dapat dihapus.');
        }

        $kegiatan->delete();
    }
}