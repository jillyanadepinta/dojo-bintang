<?php

namespace App\Models;

use App\Enums\MetodePembayaran;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PembayaranKegiatan extends Pembayaran
{
    protected $table = 'pembayaran_kegiatan';

    protected $fillable = [
        'siswa_id', 'kegiatan_id', 'tanggal_bayar', 'nominal', 'metode', 'referensi_transfer',
        'catatan', 'status_pencatatan', 'alasan_pembatalan', 'dibatalkan_pada', 'admin_id',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    /** Transaksi PENGGUNAAN tabungan yang menjadi sumber dana (hanya jika metode TABUNGAN). */
    public function transaksiTabungan(): HasOne
    {
        return $this->hasOne(TransaksiTabungan::class, 'pembayaran_kegiatan_id');
    }

    /** Pertandingan/ujian hanya boleh TRANSFER atau TABUNGAN. */
    public function validasiMetode(): bool
    {
        return in_array($this->metode, [MetodePembayaran::TRANSFER, MetodePembayaran::TABUNGAN], true);
    }
}