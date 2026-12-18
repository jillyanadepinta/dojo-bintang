<?php

namespace App\Exceptions;

use DomainException;

/** Dilempar saat tagihan/kegiatan yang sama dibayar dua kali. */
class PembayaranGandaException extends DomainException
{
}