<?php

namespace App\Enums;

enum MetodePembayaran: string
{
    case TUNAI = 'TUNAI';
    case TRANSFER = 'TRANSFER';
    case TABUNGAN = 'TABUNGAN';

    public function label(): string
    {
        return match ($this) {
            self::TUNAI => 'Tunai',
            self::TRANSFER => 'Transfer',
            self::TABUNGAN => 'Tabungan',
        };
    }
}