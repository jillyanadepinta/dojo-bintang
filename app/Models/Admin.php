<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Class Admin (class diagram). login()/logout() ditangani oleh AuthController
 * lewat guard Laravel; password disimpan sebagai hash.
 */
class Admin extends Authenticatable
{
    protected $table = 'admin';

    protected $fillable = ['username', 'password', 'nama_lengkap'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}