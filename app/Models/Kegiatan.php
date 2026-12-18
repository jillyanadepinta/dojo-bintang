<?php

namespace App\Models;

use App\Enums\JenisKegiatan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Kegiatan: data induk biaya pertandingan/ujian (bukan jadwal).
 * catatPembayaran() ada di PembayaranKegiatanService.
 */
class Kegiatan extends Model
{
    protected $table = 'kegiatan';

    protected $fillable = ['nama', 'jenis', 'periode', 'biaya'];

    protected function casts(): array
    {
        return [
            'jenis' => JenisKegiatan::class,
            'biaya' => 'decimal:2',
        ];
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranKegiatan::class, 'kegiatan_id');
    }

    /** True jika siswa sudah punya pembayaran AKTIF untuk kegiatan ini. */
    public function sudahDibayar(Siswa $siswa): bool
    {
        return $this->pembayaran()->aktif()->where('siswa_id', $siswa->id)->exists();
    }
}