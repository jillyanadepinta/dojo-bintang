<?php

namespace App\Enums;

enum StatusSiswa: string
{
    case AKTIF = 'AKTIF';
    case NONAKTIF = 'NONAKTIF';

    public function label(): string
    {
        return match ($this) {
            self::AKTIF => 'Aktif',
            self::NONAKTIF => 'Nonaktif',
        };
    }
}