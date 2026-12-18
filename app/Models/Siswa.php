<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use App\Enums\StatusSiswa;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Siswa extends Model
{
    protected $table = 'siswa';

    protected $fillable = [
        'nomor_anggota', 'nama', 'nama_orang_tua', 'no_telepon',
        'alamat', 'tanggal_bergabung', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bergabung' => 'date',
            'status' => StatusSiswa::class,
        ];
    }

    protected static function booted(): void
    {
        // Composition: setiap Siswa selalu memiliki tepat satu Tabungan (saldo 0 = belum ada transaksi).
        static::created(function (Siswa $siswa) {
            $siswa->tabungan()->create();
        });
    }

    public function tabungan(): HasOne
    {
        return $this->hasOne(Tabungan::class, 'siswa_id');
    }

    public function tagihanSpp(): HasMany
    {
        return $this->hasMany(TagihanSPP::class, 'siswa_id');
    }

    public function pembayaranKegiatan(): HasMany
    {
        return $this->hasMany(PembayaranKegiatan::class, 'siswa_id');
    }

    public function isAktif(): bool
    {
        return $this->status === StatusSiswa::AKTIF;
    }

    public function nonaktifkan(): void
    {
        $this->update(['status' => StatusSiswa::NONAKTIF]);
    }

    /** True hanya jika siswa belum punya tagihan, pembayaran kegiatan, maupun transaksi tabungan. */
    public function bisaDihapus(): bool
    {
        $adaTransaksiTabungan = $this->tabungan?->transaksi()->exists() ?? false;

        return ! $this->tagihanSpp()->exists()
            && ! $this->pembayaranKegiatan()->exists()
            && ! $adaTransaksiTabungan;
    }

    /** Hapus permanen; hanya untuk siswa yang belum punya transaksi. Selain itu gunakan nonaktifkan(). */
    public function hapusPermanen(): void
    {
        if (! $this->bisaDihapus()) {
            throw new DomainException('Siswa sudah memiliki transaksi dan tidak dapat dihapus. Nonaktifkan saja.');
        }

        DB::transaction(function () {
            $this->tabungan()->delete();
            $this->delete();
        });
    }

    /** Total sisa tagihan SPP berstatus TERLAMBAT (tunggakan). */
    public function hitungTunggakan(): string
    {
        $total = 0.0;

        foreach ($this->tagihanSpp()->get() as $tagihan) {
            if ($tagihan->tentukanStatus() === StatusPembayaran::TERLAMBAT) {
                $total += (float) $tagihan->nominal - (float) $tagihan->totalDibayar();
            }
        }

        return number_format($total, 2, '.', '');
    }

    public function cariTagihan(string $periode): ?TagihanSPP
    {
        return $this->tagihanSpp()->where('periode', $periode)->first();
    }

    public function lihatTabungan(): Tabungan
    {
        return $this->tabungan;
    }
}