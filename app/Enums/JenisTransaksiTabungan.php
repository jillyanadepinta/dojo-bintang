<?php

namespace App\Enums;

enum JenisTransaksiTabungan: string
{
    case SETORAN = 'SETORAN';
    case PENGGUNAAN = 'PENGGUNAAN';
    case PEMBALIK_SETORAN = 'PEMBALIK_SETORAN';
    case PEMBALIK_PENGGUNAAN = 'PEMBALIK_PENGGUNAAN';

    /** +1 menambah saldo, -1 mengurangi saldo (nominal di database selalu positif). */
    public function efekSaldo(): int
    {
        return match ($this) {
            self::SETORAN, self::PEMBALIK_PENGGUNAAN => 1,
            self::PENGGUNAAN, self::PEMBALIK_SETORAN => -1,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SETORAN => 'Setoran',
            self::PENGGUNAAN => 'Penggunaan',
            self::PEMBALIK_SETORAN => 'Pembalik Setoran',
            self::PEMBALIK_PENGGUNAAN => 'Pembalik Penggunaan',
        };
    }
}