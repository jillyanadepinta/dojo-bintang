<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case BELUM_LUNAS = 'BELUM_LUNAS';
    case LUNAS = 'LUNAS';
    case TERLAMBAT = 'TERLAMBAT';

    public function label(): string
    {
        return match ($this) {
            self::BELUM_LUNAS => 'Belum Lunas',
            self::LUNAS => 'Lunas',
            self::TERLAMBAT => 'Terlambat',
        };
    }
}