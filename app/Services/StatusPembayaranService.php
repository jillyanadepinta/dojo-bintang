<?php

namespace App\Services;

use App\Enums\StatusSiswa;
use App\Models\Kegiatan;
use App\Models\Siswa;
use App\Models\TagihanSPP;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StatusPembayaranService
{
    public function __construct(private readonly TagihanSppService $tagihan)
    {
    }

    /**
     * Ringkasan status SPP. Periode kosong = semua periode.
     * Belum Lunas = belum lunas dan belum lewat jatuh tempo; Terlambat = belum lunas dan sudah lewat.
     *
     * @return array{lunas: int, belum_lunas: int, terlambat: int, tunggakan: float}
     */
    public function ringkasanSpp(?string $periode): array
    {
        $hariIni = today()->toDateString();

        $sub = TagihanSPP::query()
            ->selectRaw('tagihan_spp.nominal, tagihan_spp.jatuh_tempo, '.TagihanSppService::SQL_DIBAYAR.' AS dibayar')
            ->when($periode, fn ($q) => $q->where('tagihan_spp.periode', $periode));

        $r = DB::query()->fromSub($sub, 't')->selectRaw(
            'COALESCE(SUM(CASE WHEN t.dibayar >= t.nominal THEN 1 ELSE 0 END), 0) AS lunas,
             COALESCE(SUM(CASE WHEN t.dibayar < t.nominal AND t.jatuh_tempo >= ? THEN 1 ELSE 0 END), 0) AS belum_lunas,
             COALESCE(SUM(CASE WHEN t.dibayar < t.nominal AND t.jatuh_tempo < ? THEN 1 ELSE 0 END), 0) AS terlambat,
             COALESCE(SUM(CASE WHEN t.dibayar < t.nominal AND t.jatuh_tempo < ? THEN t.nominal - t.dibayar ELSE 0 END), 0) AS tunggakan',
            [$hariIni, $hariIni, $hariIni]
        )->first();

        return [
            'lunas' => (int) $r->lunas,
            'belum_lunas' => (int) $r->belum_lunas,
            'terlambat' => (int) $r->terlambat,
            'tunggakan' => (float) $r->tunggakan,
        ];
    }

    public function daftarSpp(?string $periode, ?string $status, ?string $cari): LengthAwarePaginator
    {
        return $this->tagihan->daftar($periode, $status, $cari);
    }

    /**
     * Ringkasan satu kegiatan. "Belum tercatat" = siswa aktif tanpa pembayaran AKTIF untuk kegiatan ini
     * (sistem tidak menyimpan daftar peserta, jadi belum tentu semua siswa wajib ikut).
     *
     * @return array{sudah: int, belum: int, total: float, transfer: int, tabungan: int}
     */
    public function ringkasanKegiatan(Kegiatan $kegiatan): array
    {
        return [
            'sudah' => $kegiatan->pembayaran()->aktif()->count(),
            'belum' => Siswa::where('status', StatusSiswa::AKTIF->value)
                ->whereDoesntHave('pembayaranKegiatan', fn ($q) => $q->aktif()->where('kegiatan_id', $kegiatan->id))
                ->count(),
            'total' => (float) $kegiatan->pembayaran()->aktif()->sum('nominal'),
            'transfer' => $kegiatan->pembayaran()->aktif()->where('metode', 'TRANSFER')->count(),
            'tabungan' => $kegiatan->pembayaran()->aktif()->where('metode', 'TABUNGAN')->count(),
        ];
    }

    /**
     * Daftar siswa untuk satu kegiatan: yang sudah membayar (termasuk siswa nonaktif yang pernah membayar)
     * dan siswa aktif yang belum tercatat. Status: LUNAS atau BELUM_LUNAS.
     */
    public function daftarKegiatan(Kegiatan $kegiatan, ?string $status, ?string $cari, int $perHalaman = 15): LengthAwarePaginator
    {
        return Siswa::query()
            ->select('siswa.*')
            ->selectRaw('pk.id AS pembayaran_id, pk.tanggal_bayar AS tgl_bayar, pk.metode AS metode_bayar, pk.nominal AS nominal_bayar')
            ->leftJoin('pembayaran_kegiatan as pk', function ($join) use ($kegiatan) {
                $join->on('pk.siswa_id', '=', 'siswa.id')
                    ->where('pk.kegiatan_id', $kegiatan->id)
                    ->where('pk.status_pencatatan', 'AKTIF');
            })
            ->where(fn ($w) => $w->where('siswa.status', StatusSiswa::AKTIF->value)->orWhereNotNull('pk.id'))
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('siswa.nama', 'like', "%{$cari}%")
                ->orWhere('siswa.nomor_anggota', 'like', "%{$cari}%")))
            ->when($status === 'LUNAS', fn ($q) => $q->whereNotNull('pk.id'))
            ->when($status === 'BELUM_LUNAS', fn ($q) => $q->whereNull('pk.id'))
            ->orderByRaw('LENGTH(siswa.nomor_anggota)')
            ->orderBy('siswa.nomor_anggota')
            ->paginate($perHalaman)
            ->withQueryString();
    }
}