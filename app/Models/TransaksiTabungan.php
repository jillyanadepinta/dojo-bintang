<?php

namespace App\Models;

use App\Enums\JenisTransaksiTabungan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Riwayat tabungan bersifat append-only: tidak diubah dan tidak dihapus.
 * Koreksi dilakukan dengan transaksi pembalik (transaksi_asal_id).
 * Database juga menolak UPDATE/DELETE lewat trigger sebagai pengaman kedua.
 */
class TransaksiTabungan extends Model
{
    protected $table = 'transaksi_tabungan';

    public $timestamps = false;

    protected $fillable = [
        'tabungan_id', 'jenis', 'nominal', 'tanggal', 'keterangan',
        'transaksi_asal_id', 'pembayaran_kegiatan_id', 'admin_id',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisTransaksiTabungan::class,
            'nominal' => 'decimal:2',
            'tanggal' => 'date',
            'waktu_dicatat' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Transaksi tabungan tidak boleh diubah. Gunakan transaksi pembalik.'));
        static::deleting(fn () => throw new LogicException('Transaksi tabungan tidak boleh dihapus. Gunakan transaksi pembalik.'));
    }

    public function tabungan(): BelongsTo
    {
        return $this->belongsTo(Tabungan::class, 'tabungan_id');
    }

    /** Transaksi yang dikoreksi oleh transaksi pembalik ini. */
    public function transaksiAsal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'transaksi_asal_id');
    }

    /** Transaksi pembalik yang mengoreksi transaksi ini (jika ada). */
    public function transaksiPembalik(): HasOne
    {
        return $this->hasOne(self::class, 'transaksi_asal_id');
    }

    public function pembayaranKegiatan(): BelongsTo
    {
        return $this->belongsTo(PembayaranKegiatan::class, 'pembayaran_kegiatan_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    /** Efek ke saldo: nominal positif untuk menambah, negatif untuk mengurangi. */
    public function hitungEfekSaldo(): float
    {
        return $this->jenis->efekSaldo() * (float) $this->nominal;
    }
}