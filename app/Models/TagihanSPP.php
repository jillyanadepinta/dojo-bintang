<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class TagihanSPP. Status (LUNAS / BELUM_LUNAS / TERLAMBAT) tidak disimpan,
 * selalu dihitung lewat tentukanStatus(). Pencatatan pembayaran ada di PembayaranSppService.
 */
class TagihanSPP extends Model
{
    protected $table = 'tagihan_spp';

    protected $fillable = ['siswa_id', 'periode', 'nominal', 'jatuh_tempo'];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'jatuh_tempo' => 'date',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranSPP::class, 'tagihan_spp_id');
    }

    /** Contoh: "2026-11" menjadi "November 2026". */
    protected function periodeLabel(): Attribute
    {
        return Attribute::get(
            fn () => Carbon::createFromFormat('!Y-m', $this->periode)->translatedFormat('F Y')
        );
    }

    /** Jumlah pembayaran berstatus AKTIF (yang dibatalkan tidak dihitung). */
    public function totalDibayar(): string
    {
        // Jika daftar dimuat dengan withSum(... as total_dibayar), pakai nilai itu tanpa query tambahan.
        $total = array_key_exists('total_dibayar', $this->attributes)
            ? ($this->attributes['total_dibayar'] ?? 0)
            : $this->pembayaran()->aktif()->sum('nominal');

        return number_format((float) $total, 2, '.', '');
    }

    public function tentukanStatus(?CarbonInterface $tanggalAcuan = null): StatusPembayaran
    {
        $acuan = ($tanggalAcuan ?? now())->copy()->startOfDay();

        if (round((float) $this->totalDibayar(), 2) >= round((float) $this->nominal, 2)) {
            return StatusPembayaran::LUNAS;
        }

        return $acuan->gt($this->jatuh_tempo)
            ? StatusPembayaran::TERLAMBAT
            : StatusPembayaran::BELUM_LUNAS;
    }
}