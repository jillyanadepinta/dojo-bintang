<?php

namespace App\Models;

use App\Enums\MetodePembayaran;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranSPP extends Pembayaran
{
    protected $table = 'pembayaran_spp';

    protected $fillable = [
        'tagihan_spp_id', 'tanggal_bayar', 'nominal', 'metode', 'referensi_transfer',
        'catatan', 'status_pencatatan', 'alasan_pembatalan', 'dibatalkan_pada', 'admin_id',
    ];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(TagihanSPP::class, 'tagihan_spp_id');
    }

    /** SPP hanya boleh TUNAI atau TRANSFER (ASUMSI A6). */
    public function validasiMetode(): bool
    {
        return in_array($this->metode, [MetodePembayaran::TUNAI, MetodePembayaran::TRANSFER], true);
    }
}