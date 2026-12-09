<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Petugas extends Authenticatable
{
    protected $table = 'petugas';

    protected $primaryKey = 'id_petugas';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_petugas',
        'username',
        'password_hash',
        'nama_petugas',
        'peran',
        'no_telepon',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Tidak pakai cast 'hashed' — kolom ini sudah bcrypt dari seeder/DB.
     * Cast 'hashed' akan double-hash saat Eloquent membaca nilai,
     * sehingga Hash::check() selalu gagal.
     */
    protected function casts(): array
    {
        return [];
    }

    /**
     * Beritahu Laravel bahwa kolom password ada di 'password_hash',
     * bukan 'password' (nama default Laravel).
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'Admin';
    }

    public function isKepala(): bool
    {
        return $this->peran === 'Kepala';
    }

    public function isPetugas(): bool
    {
        return $this->peran === 'Petugas';
    }

    public function dashboardRouteName(): string
    {
        return match ($this->peran) {
            'Admin' => 'admin.dashboard',
            'Kepala' => 'kepala.dashboard',
            default => 'petugas.dashboard',
        };
    }
}
