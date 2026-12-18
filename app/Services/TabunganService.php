<?php

namespace App\Services;

use App\Enums\JenisTransaksiTabungan;
use App\Enums\StatusSiswa;
use App\Exceptions\SaldoTidakCukupException;
use App\Exceptions\TransaksiTidakDapatDikoreksiException;
use App\Models\PembayaranKegiatan;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\TransaksiTabungan;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TabunganService
{
    /** Saldo per tabungan, dihitung dari riwayat (dipakai untuk daftar di SQL). */
    private const SQL_SALDO = "COALESCE((SELECT SUM(CASE WHEN t.jenis IN ('SETORAN','PEMBALIK_PENGGUNAAN') THEN t.nominal ELSE -t.nominal END) FROM transaksi_tabungan t WHERE t.tabungan_id = tabungan.id), 0)";

    /** Daftar semua siswa beserta saldo tabungannya, diurutkan menurut nomor anggota. */
    public function daftar(?string $cari, ?string $status, int $perHalaman = 15): LengthAwarePaginator
    {
        return Siswa::query()
            ->select('siswa.*')
            ->selectRaw(self::SQL_SALDO.' AS saldo')
            ->join('tabungan', 'tabungan.siswa_id', '=', 'siswa.id')
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('siswa.nama', 'like', "%{$cari}%")
                ->orWhere('siswa.nomor_anggota', 'like', "%{$cari}%")))
            ->when($status, fn ($q) => $q->where('siswa.status', $status))
            ->orderByRaw('LENGTH(siswa.nomor_anggota)')
            ->orderBy('siswa.nomor_anggota')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    /** Siswa AKTIF beserta saldo (untuk pilihan siswa di form pembayaran kegiatan). */
    public function siswaAktifDenganSaldo(): Collection
    {
        return Siswa::query()
            ->select('siswa.*')
            ->selectRaw(self::SQL_SALDO.' AS saldo')
            ->join('tabungan', 'tabungan.siswa_id', '=', 'siswa.id')
            ->where('siswa.status', StatusSiswa::AKTIF->value)
            ->orderByRaw('LENGTH(siswa.nomor_anggota)')
            ->orderBy('siswa.nomor_anggota')
            ->get();
    }

    /** Jumlah saldo seluruh siswa (juga akan dipakai kartu Total Tabungan di Dashboard). */
    public function totalSaldo(): string
    {
        $baris = TransaksiTabungan::query()
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('SETORAN','PEMBALIK_PENGGUNAAN') THEN nominal ELSE -nominal END), 0) AS total")
            ->first();

        return number_format((float) ($baris->total ?? 0), 2, '.', '');
    }

    /** Riwayat transaksi satu tabungan, terbaru di atas. */
    public function riwayat(Tabungan $tabungan, int $perHalaman = 15): LengthAwarePaginator
    {
        return $tabungan->transaksi()
            ->with(['admin', 'transaksiPembalik', 'transaksiAsal'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    /** Setoran: siswa menyerahkan uang langsung ke dojo, admin mencatat. Saldo bertambah. */
    public function catatSetoran(Tabungan $tabungan, int $nominal, string $tanggal, ?string $keterangan, int $adminId): TransaksiTabungan
    {
        return DB::transaction(function () use ($tabungan, $nominal, $tanggal, $keterangan, $adminId) {
            $terkunci = Tabungan::with('siswa')->whereKey($tabungan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->siswa->isAktif()) {
                throw new DomainException('Siswa nonaktif tidak dapat menyetor tabungan.');
            }

            return $terkunci->transaksi()->create([
                'jenis' => JenisTransaksiTabungan::SETORAN,
                'nominal' => $nominal,
                'tanggal' => $tanggal,
                'keterangan' => $keterangan,
                'admin_id' => $adminId,
            ]);
        });
    }

    /**
     * Penggunaan tabungan untuk pembayaran pertandingan/ujian. Dipanggil HANYA bila admin memilih
     * metode TABUNGAN. Saldo dicek setelah baris tabungan dikunci; jika kurang, dilempar
     * SaldoTidakCukupException (transaksi pemanggil dibatalkan, tidak ada data tersimpan).
     */
    public function gunakanSaldo(Tabungan $tabungan, PembayaranKegiatan $pembayaran, int $adminId): TransaksiTabungan
    {
        return DB::transaction(function () use ($tabungan, $pembayaran, $adminId) {
            $terkunci = Tabungan::whereKey($tabungan->id)->lockForUpdate()->firstOrFail();

            // Dihitung dalam sen supaya tidak ada selisih pembulatan.
            $saldoSen = (int) round((float) $terkunci->hitungSaldo() * 100);
            $nominalSen = (int) round((float) $pembayaran->nominal * 100);

            if ($saldoSen < $nominalSen) {
                throw new SaldoTidakCukupException(
                    'Saldo tabungan tidak cukup (saldo Rp '.number_format($saldoSen / 100, 0, ',', '.')
                    .', biaya Rp '.number_format($nominalSen / 100, 0, ',', '.')
                    .'). Pilih metode Transfer atau catat setoran tabungan terlebih dahulu.'
                );
            }

            return $terkunci->transaksi()->create([
                'jenis' => JenisTransaksiTabungan::PENGGUNAAN,
                'nominal' => $pembayaran->nominal,
                'tanggal' => $pembayaran->tanggal_bayar->toDateString(),
                'keterangan' => 'Pembayaran '.$pembayaran->kegiatan->jenis->label().': '.$pembayaran->kegiatan->nama,
                'pembayaran_kegiatan_id' => $pembayaran->id,
                'admin_id' => $adminId,
            ]);
        });
    }

    /** Pembatalan pembayaran bermetode TABUNGAN: saldo dikembalikan lewat transaksi pembalik. */
    public function batalkanPenggunaan(TransaksiTabungan $penggunaan, string $alasan, int $adminId): TransaksiTabungan
    {
        return DB::transaction(function () use ($penggunaan, $alasan, $adminId) {
            $tabungan = Tabungan::whereKey($penggunaan->tabungan_id)->lockForUpdate()->firstOrFail();

            if ($penggunaan->transaksiPembalik()->exists()) {
                throw new TransaksiTidakDapatDikoreksiException('Penggunaan tabungan ini sudah pernah dibalik.');
            }

            return $tabungan->transaksi()->create([
                'jenis' => JenisTransaksiTabungan::PEMBALIK_PENGGUNAAN,
                'nominal' => $penggunaan->nominal,
                'tanggal' => today()->toDateString(),
                'keterangan' => "Pembatalan pembayaran #{$penggunaan->pembayaran_kegiatan_id}: {$alasan}",
                'transaksi_asal_id' => $penggunaan->id,
                'admin_id' => $adminId,
            ]);
        });
    }

    /**
     * Koreksi setoran yang salah input lewat transaksi pembalik (riwayat asli tidak diubah/dihapus).
     * Ditolak jika: bukan SETORAN, sudah pernah dikoreksi, atau saldo menjadi negatif.
     * Penggunaan tabungan dikoreksi lewat pembatalan pembayaran kegiatan.
     */
    public function koreksi(TransaksiTabungan $transaksi, string $alasan, int $adminId): TransaksiTabungan
    {
        try {
            return DB::transaction(function () use ($transaksi, $alasan, $adminId) {
                // Kunci tabungan dulu supaya perhitungan saldo konsisten.
                $tabungan = Tabungan::whereKey($transaksi->tabungan_id)->lockForUpdate()->firstOrFail();
                $asal = TransaksiTabungan::whereKey($transaksi->id)->firstOrFail();

                if ($asal->jenis === JenisTransaksiTabungan::PENGGUNAAN) {
                    throw new TransaksiTidakDapatDikoreksiException(
                        'Penggunaan tabungan dikoreksi lewat pembatalan pembayaran pertandingan/ujian yang terkait.'
                    );
                }

                if ($asal->jenis !== JenisTransaksiTabungan::SETORAN) {
                    throw new TransaksiTidakDapatDikoreksiException('Transaksi pembalik tidak dapat dikoreksi lagi.');
                }

                if ($asal->transaksiPembalik()->exists()) {
                    throw new TransaksiTidakDapatDikoreksiException('Setoran ini sudah pernah dikoreksi.');
                }

                // Hitung dalam sen supaya tidak ada selisih pembulatan.
                $saldoSen = (int) round((float) $tabungan->hitungSaldo() * 100);
                $nominalSen = (int) round((float) $asal->nominal * 100);

                if ($saldoSen - $nominalSen < 0) {
                    throw new SaldoTidakCukupException(
                        'Koreksi ditolak: saldo saat ini tidak cukup karena sebagian dana setoran sudah terpakai. '
                        .'Batalkan dulu pembayaran yang memakai tabungan.'
                    );
                }

                return $tabungan->transaksi()->create([
                    'jenis' => JenisTransaksiTabungan::PEMBALIK_SETORAN,
                    'nominal' => $asal->nominal,
                    'tanggal' => today()->toDateString(),
                    'keterangan' => "Koreksi setoran #{$asal->id}: {$alasan}",
                    'transaksi_asal_id' => $asal->id,
                    'admin_id' => $adminId,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw new TransaksiTidakDapatDikoreksiException('Setoran ini baru saja dikoreksi. Muat ulang halaman.');
        }
    }
}