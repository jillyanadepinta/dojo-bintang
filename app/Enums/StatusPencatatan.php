<?php

namespace App\Enums;

enum StatusPencatatan: string
{
    case AKTIF = 'AKTIF';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::AKTIF => 'Tercatat',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }
}