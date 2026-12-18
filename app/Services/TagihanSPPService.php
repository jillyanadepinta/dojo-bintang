<?php

namespace App\Services;

use App\Enums\StatusSiswa;
use App\Models\Siswa;
use App\Models\TagihanSPP;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TagihanSppService
{
    /** Total pembayaran AKTIF per tagihan (dipakai untuk filter dan ringkasan status langsung di SQL). */
    public const SQL_DIBAYAR = "COALESCE((SELECT SUM(p.nominal) FROM pembayaran_spp p WHERE p.tagihan_spp_id = tagihan_spp.id AND p.status_pencatatan = 'AKTIF'), 0)";

    public function jumlahSiswaAktif(): int
    {
        return Siswa::where('status', StatusSiswa::AKTIF->value)->count();
    }

    /**
     * Membuat tagihan satu periode untuk SEMUA siswa AKTIF yang belum punya tagihan periode itu.
     * Aman dijalankan ulang: siswa yang sudah punya tagihan dilewati.
     *
     * @return array{dibuat: int, dilewati: int}
     */
    public function buatUntukPeriode(string $periode, int $nominal, string $jatuhTempo): array
    {
        return DB::transaction(function () use ($periode, $nominal, $jatuhTempo) {
            $idAktif = Siswa::where('status', StatusSiswa::AKTIF->value)->pluck('id');
            $idSudahAda = TagihanSPP::where('periode', $periode)->whereIn('siswa_id', $idAktif)->pluck('siswa_id');
            $idBaru = $idAktif->diff($idSudahAda);

            $sekarang = now();
            $baris = $idBaru->map(fn ($id) => [
                'siswa_id' => $id,
                'periode' => $periode,
                'nominal' => $nominal,
                'jatuh_tempo' => $jatuhTempo,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ])->values()->all();

            if ($baris) {
                TagihanSPP::insert($baris);
            }

            return ['dibuat' => count($baris), 'dilewati' => $idSudahAda->count()];
        });
    }

    /**
     * Daftar tagihan, diurutkan menurut nomor anggota. Periode kosong = semua periode.
     * Status dihitung (bukan disimpan).
     */
    public function daftar(?string $periode, ?string $status, ?string $cari, int $perHalaman = 15): LengthAwarePaginator
    {
        $hariIni = today()->toDateString();

        return TagihanSPP::query()
            ->select('tagihan_spp.*')
            ->join('siswa', 'siswa.id', '=', 'tagihan_spp.siswa_id')
            ->withSum(['pembayaran as total_dibayar' => fn ($q) => $q->aktif()], 'nominal')
            ->with('siswa')
            ->when($periode, fn ($q) => $q->where('tagihan_spp.periode', $periode))
            ->when($cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('siswa.nama', 'like', "%{$cari}%")
                ->orWhere('siswa.nomor_anggota', 'like', "%{$cari}%")))
            ->when($status === 'LUNAS', fn ($q) => $q
                ->whereRaw(self::SQL_DIBAYAR.' >= tagihan_spp.nominal'))
            ->when($status === 'TERLAMBAT', fn ($q) => $q
                ->whereRaw(self::SQL_DIBAYAR.' < tagihan_spp.nominal')
                ->where('tagihan_spp.jatuh_tempo', '<', $hariIni))
            ->when($status === 'BELUM_LUNAS', fn ($q) => $q
                ->whereRaw(self::SQL_DIBAYAR.' < tagihan_spp.nominal')
                ->where('tagihan_spp.jatuh_tempo', '>=', $hariIni))
            ->when(! $periode, fn ($q) => $q->orderByDesc('tagihan_spp.periode'))
            ->orderByRaw('LENGTH(siswa.nomor_anggota)')
            ->orderBy('siswa.nomor_anggota')
            ->paginate($perHalaman)
            ->withQueryString();
    }
}