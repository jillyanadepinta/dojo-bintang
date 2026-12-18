<?php

namespace App\Services;

use App\Enums\JenisKegiatan;
use App\Enums\MetodePembayaran;
use App\Enums\StatusPencatatan;
use App\Exceptions\PembayaranGandaException;
use App\Models\Kegiatan;
use App\Models\PembayaranKegiatan;
use App\Models\Siswa;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PembayaranKegiatanService
{
    public function __construct(private readonly TabunganService $tabungan)
    {
    }

    public function daftarPembayaran(JenisKegiatan $jenis, ?int $kegiatanId, ?string $cari, int $perHalaman = 15): LengthAwarePaginator
    {
        return PembayaranKegiatan::query()
            ->select('pembayaran_kegiatan.*')
            ->join('kegiatan', 'kegiatan.id', '=', 'pembayaran_kegiatan.kegiatan_id')
            ->join('siswa', 'siswa.id', '=', 'pembayaran_kegiatan.siswa_id')
            ->with(['siswa', 'kegiatan'])
            ->where('kegiatan.jenis', $jenis->value)
            ->when($kegiatanId, fn ($q) => $q->where('pembayaran_kegiatan.kegiatan_id', $kegiatanId))
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('siswa.nama', 'like', "%{$cari}%")
                ->orWhere('siswa.nomor_anggota', 'like', "%{$cari}%")))
            ->orderByDesc('pembayaran_kegiatan.tanggal_bayar')
            ->orderByDesc('pembayaran_kegiatan.id')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    /**
     * Mencatat pembayaran pertandingan/ujian. Nominal = biaya kegiatan (tidak cicil, tidak campur metode).
     * Metode TABUNGAN: saldo dicek dan dikurangi dalam transaksi yang sama. Jika saldo kurang,
     * semuanya dibatalkan (tidak ada pembayaran maupun transaksi tersimpan).
     */
    public function catat(Kegiatan $kegiatan, Siswa $siswa, array $data, int $adminId): PembayaranKegiatan
    {
        try {
            return DB::transaction(function () use ($kegiatan, $siswa, $data, $adminId) {
                // Kunci baris siswa supaya cek duplikasi dan saldo berjalan berurutan.
                $siswa = Siswa::whereKey($siswa->id)->lockForUpdate()->firstOrFail();

                if (! $siswa->isAktif()) {
                    throw new DomainException('Siswa nonaktif tidak dapat membayar kegiatan baru.');
                }

                if ($kegiatan->sudahDibayar($siswa)) {
                    throw new PembayaranGandaException(
                        "{$siswa->nama} sudah tercatat membayar {$kegiatan->nama} ({$kegiatan->periode}). Pembayaran ganda ditolak."
                    );
                }

                $pembayaran = new PembayaranKegiatan([
                    'siswa_id' => $siswa->id,
                    'kegiatan_id' => $kegiatan->id,
                    'tanggal_bayar' => $data['tanggal_bayar'],
                    'nominal' => $kegiatan->biaya,
                    'metode' => $data['metode'],
                    'referensi_transfer' => $data['metode'] === MetodePembayaran::TRANSFER->value
                        ? ($data['referensi_transfer'] ?? null)
                        : null,
                    'catatan' => $data['catatan'] ?? null,
                    'status_pencatatan' => StatusPencatatan::AKTIF,
                    'admin_id' => $adminId,
                ]);

                if (! $pembayaran->validasiMetode()) {
                    throw new DomainException('Metode pembayaran hanya TRANSFER atau TABUNGAN.');
                }

                $pembayaran->save();

                if ($pembayaran->metode === MetodePembayaran::TABUNGAN) {
                    $this->tabungan->gunakanSaldo($siswa->lihatTabungan(), $pembayaran, $adminId);
                }

                return $pembayaran;
            });
        } catch (UniqueConstraintViolationException) {
            // Pengaman kedua dari database (kunci_aktif unik).
            throw new PembayaranGandaException('Pembayaran ini baru saja dicatat. Muat ulang halaman lalu periksa riwayatnya.');
        }
    }

    /** Pembayaran tidak dihapus, hanya DIBATALKAN. Metode TABUNGAN: saldo dikembalikan lewat transaksi pembalik. */
    public function batalkan(PembayaranKegiatan $pembayaran, string $alasan, int $adminId): void
    {
        DB::transaction(function () use ($pembayaran, $alasan, $adminId) {
            $p = PembayaranKegiatan::with('transaksiTabungan')->whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($p->isDibatalkan()) {
                throw new DomainException('Pembayaran ini sudah dibatalkan sebelumnya.');
            }

            $p->update([
                'status_pencatatan' => StatusPencatatan::DIBATALKAN,
                'alasan_pembatalan' => $alasan,
                'dibatalkan_pada' => now(),
            ]);

            if ($p->metode === MetodePembayaran::TABUNGAN && $p->transaksiTabungan) {
                $this->tabungan->batalkanPenggunaan($p->transaksiTabungan, $alasan, $adminId);
            }
        });
    }
}