<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    protected $table = 'anggota';

    protected $primaryKey = 'id_anggota';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_anggota',
        'nim_nidn',
        'nama_lengkap',
        'password_hash',
        'jenis_anggota',
        'program_studi',
        'fakultas',
        'email',
        'no_telepon',
        'status_aktif',
        'foto',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'password_hash' => 'hashed',
        ];
    }
}
