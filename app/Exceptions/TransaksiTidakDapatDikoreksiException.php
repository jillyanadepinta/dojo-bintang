<?php

namespace App\Exceptions;

use DomainException;

/** Dilempar saat transaksi tabungan tidak boleh dikoreksi (sudah dikoreksi, atau jenisnya tidak sesuai). */
class TransaksiTidakDapatDikoreksiException extends DomainException
{
}