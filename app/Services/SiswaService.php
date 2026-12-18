<?php

namespace App\Services;

use App\Enums\StatusSiswa;
use App\Models\Siswa;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SiswaService
{
    private const PREFIX = 'A-';

    public function daftar(?string $cari, ?string $status, int $perHalaman = 10): LengthAwarePaginator
    {
        return Siswa::query()
            ->when($cari, fn ($q) => $q->where(
                fn ($w) => $w->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nomor_anggota', 'like', "%{$cari}%")
            ))
            ->when($status, fn ($q) => $q->where('status', $status))
            // Urut menurut nomor anggota: panjang dulu, lalu isi (A-999 sebelum A-1000).
            ->orderByRaw('LENGTH(nomor_anggota)')
            ->orderBy('nomor_anggota')
            ->paginate($perHalaman)
            ->withQueryString();
    }

    /**
     * Nomor anggota berikutnya, mis. A-004. Dengan $kunci = true baris dikunci
     * (dipakai di dalam transaksi) agar dua penyimpanan bersamaan tidak mendapat nomor sama.
     */
    public function nomorBerikutnya(bool $kunci = false): string
    {
        $terakhir = Siswa::query()
            ->where('nomor_anggota', 'like', self::PREFIX.'%')
            ->orderByRaw('LENGTH(nomor_anggota) DESC')
            ->orderBy('nomor_anggota', 'desc')
            ->when($kunci, fn ($q) => $q->lockForUpdate())
            ->value('nomor_anggota');

        $angka = $terakhir ? (int) substr($terakhir, strlen(self::PREFIX)) : 0;

        return self::PREFIX.str_pad((string) ($angka + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Membuat Siswa (AKTIF) dengan nomor anggota otomatis. Tabungan dibuat otomatis oleh event model Siswa. */
    public function tambah(array $data): Siswa
    {
        return DB::transaction(function () use ($data) {
            return Siswa::create($data + [
                'nomor_anggota' => $this->nomorBerikutnya(true),
                'status' => StatusSiswa::AKTIF,
            ]);
        });
    }

    public function ubah(Siswa $siswa, array $data): Siswa
    {
        $siswa->update($data); // nomor anggota tidak ikut diubah

        return $siswa;
    }

    public function nonaktifkan(Siswa $siswa): void
    {
        if ($siswa->isAktif()) {
            $siswa->nonaktifkan();
        }
    }

    /** Hanya untuk siswa tanpa transaksi; selain itu melempar DomainException. */
    public function hapus(Siswa $siswa): void
    {
        $siswa->hapusPermanen();
    }

    /** @return array{saldo: string, tunggakan: string} */
    public function ringkasan(Siswa $siswa): array
    {
        return [
            'saldo' => $siswa->lihatTabungan()->hitungSaldo(),
            'tunggakan' => $siswa->hitungTunggakan(),
        ];
    }
}