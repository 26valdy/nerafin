<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Model pengguna aplikasi dengan dukungan autentikasi dan pengecekan role.
class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Helper untuk memeriksa apakah pengguna berperan sebagai Bendahara.
    public function isBendahara(): bool
    {
        return $this->role === 'Bendahara';
    }

    // Helper untuk memeriksa apakah pengguna berperan sebagai Ketua.
    public function isKetua(): bool
    {
        return $this->role === 'Ketua';
    }
}
