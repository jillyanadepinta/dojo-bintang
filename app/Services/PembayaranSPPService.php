<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPencatatan;
use App\Exceptions\PembayaranGandaException;
use App\Models\PembayaranSPP;
use App\Models\TagihanSPP;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PembayaranSppService
{
    public function daftarRiwayat(?string $cari, int $perHalaman = 15): LengthAwarePaginator
    {
        return PembayaranSPP::query()
            ->select('pembayaran_spp.*')
            ->join('tagihan_spp', 'tagihan_spp.id', '=', 'pembayaran_spp.tagihan_spp_id')
            ->join('siswa', 'siswa.id', '=', 'tagihan_spp.siswa_id')
            ->with(['tagihan.siswa', 'admin'])
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('siswa.nama', 'like', "%{$cari}%")
                ->orWhere('siswa.nomor_anggota', 'like', "%{$cari}%")))
            ->orderByDesc('pembayaran_spp.tanggal_bayar')
            ->orderByDesc('pembayaran_spp.id')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    /** Untuk halaman form: memastikan tagihan terpilih valid sebelum dibayar. */
    public function ambilTagihanUntukBayar(array $ids): Collection
    {
        $tagihan = TagihanSPP::with('siswa')->whereIn('id', $ids)->orderBy('periode')->get();
        $this->periksa($tagihan, $ids);

        return $tagihan;
    }

    /**
     * Mencatat pembayaran untuk satu atau beberapa tagihan (satu siswa) dalam satu DB transaction.
     * Satu PembayaranSPP dibuat per tagihan. Jika salah satu gagal, semuanya dibatalkan.
     * Nominal selalu sama dengan nominal tagihan (ASUMSI A3: tidak cicil).
     *
     * @return Collection<int, PembayaranSPP>
     */
    public function catat(array $ids, array $data, int $adminId): Collection
    {
        try {
            return DB::transaction(function () use ($ids, $data, $adminId) {
                $tagihan = TagihanSPP::whereIn('id', $ids)->orderBy('periode')->lockForUpdate()->get();
                $this->periksa($tagihan, $ids);

                return $tagihan->map(function (TagihanSPP $t) use ($data, $adminId) {
                    $pembayaran = new PembayaranSPP([
                        'tagihan_spp_id' => $t->id,
                        'tanggal_bayar' => $data['tanggal_bayar'],
                        'nominal' => $t->nominal,
                        'metode' => $data['metode'],
                        'referensi_transfer' => $data['referensi_transfer'] ?? null,
                        'catatan' => $data['catatan'] ?? null,
                        'status_pencatatan' => StatusPencatatan::AKTIF,
                        'admin_id' => $adminId,
                    ]);

                    if (! $pembayaran->validasiMetode()) {
                        throw new DomainException('Metode pembayaran SPP hanya TUNAI atau TRANSFER.');
                    }

                    $pembayaran->save();

                    return $pembayaran;
                });
            });
        } catch (UniqueConstraintViolationException) {
            // Pengaman kedua dari database (kunci_aktif unik) bila dua admin menyimpan bersamaan.
            throw new PembayaranGandaException('Tagihan ini baru saja dibayar. Muat ulang halaman lalu periksa statusnya.');
        }
    }

    /** Koreksi: pembayaran tidak dihapus, hanya ditandai DIBATALKAN beserta alasan. */
    public function batalkan(PembayaranSPP $pembayaran, string $alasan): void
    {
        DB::transaction(function () use ($pembayaran, $alasan) {
            $p = PembayaranSPP::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($p->isDibatalkan()) {
                throw new DomainException('Pembayaran ini sudah dibatalkan sebelumnya.');
            }

            $p->update([
                'status_pencatatan' => StatusPencatatan::DIBATALKAN,
                'alasan_pembatalan' => $alasan,
                'dibatalkan_pada' => now(),
            ]);
        });
    }

    private function periksa(Collection $tagihan, array $ids): void
    {
        if ($tagihan->count() !== count(array_unique($ids))) {
            throw new DomainException('Ada tagihan yang tidak ditemukan.');
        }

        if ($tagihan->pluck('siswa_id')->unique()->count() > 1) {
            throw new DomainException('Pilih tagihan milik satu siswa saja untuk pembayaran sekaligus.');
        }

        foreach ($tagihan as $t) {
            if ($t->tentukanStatus() === StatusPembayaran::LUNAS) {
                throw new PembayaranGandaException("Tagihan {$t->periode_label} sudah lunas. Pembayaran ganda ditolak.");
            }
        }
    }
}