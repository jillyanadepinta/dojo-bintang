<?php

namespace App\Enums;

enum JenisKegiatan: string
{
    case PERTANDINGAN = 'PERTANDINGAN';
    case UJIAN = 'UJIAN';

    public function label(): string
    {
        return match ($this) {
            self::PERTANDINGAN => 'Pertandingan',
            self::UJIAN => 'Ujian',
        };
    }

    /** Nama di URL dan awalan nama route: pertandingan / ujian. */
    public function slug(): string
    {
        return match ($this) {
            self::PERTANDINGAN => 'pertandingan',
            self::UJIAN => 'ujian',
        };
    }

    public static function dariSlug(?string $slug): self
    {
        return $slug === 'ujian' ? self::UJIAN : self::PERTANDINGAN;
    }
}