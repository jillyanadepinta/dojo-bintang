<?php

namespace App\Models;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPencatatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class abstrak Pembayaran (generalization): tidak punya tabel sendiri.
 * Turunannya: PembayaranSPP (pembayaran_spp) dan PembayaranKegiatan (pembayaran_kegiatan).
 * batalkan() dikerjakan di service karena pembayaran TABUNGAN harus ikut membuat transaksi pembalik.
 */
abstract class Pembayaran extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'nominal' => 'decimal:2',
            'metode' => MetodePembayaran::class,
            'status_pencatatan' => StatusPencatatan::class,
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_pencatatan', StatusPencatatan::AKTIF->value);
    }

    public function isDibatalkan(): bool
    {
        return $this->status_pencatatan === StatusPencatatan::DIBATALKAN;
    }

    /** Metode yang diizinkan untuk jenis pembayaran ini. */
    abstract public function validasiMetode(): bool;
}