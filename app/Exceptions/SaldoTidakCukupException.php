<?php

namespace App\Exceptions;

use DomainException;

/** Dilempar saat suatu operasi akan membuat saldo tabungan menjadi negatif. */
class SaldoTidakCukupException extends DomainException
{
}