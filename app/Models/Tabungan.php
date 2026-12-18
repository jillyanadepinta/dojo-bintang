<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Tabungan. Saldo TIDAK disimpan: selalu dihitung dari riwayat TransaksiTabungan.
 * catatSetoran(), gunakanSaldo(), dan koreksiTransaksi() dikerjakan di TabunganService
 * (modul Tabungan) agar dibungkus DB transaction + lock baris tabungan.
 */
class Tabungan extends Model
{
    protected $table = 'tabungan';

    protected $fillable = ['siswa_id'];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiTabungan::class, 'tabungan_id');
    }

    /** Saldo = (SETORAN + PEMBALIK_PENGGUNAAN) - (PENGGUNAAN + PEMBALIK_SETORAN). */
    public function hitungSaldo(): string
    {
        $baris = $this->transaksi()
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('SETORAN','PEMBALIK_PENGGUNAAN') THEN nominal ELSE -nominal END), 0) AS saldo")
            ->first();

        return number_format((float) ($baris->saldo ?? 0), 2, '.', '');
    }
}