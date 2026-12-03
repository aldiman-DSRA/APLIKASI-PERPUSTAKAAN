<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LokasiRak extends Model
{
    protected $table = 'lokasi_rak';

    protected $primaryKey = 'id_rak';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_rak',
        'kode_rak',
        'nama_ruangan',
        'lantai',
        'baris',
    ];

    public function buku(): HasMany
    {
        return $this->hasMany(Buku::class, 'id_rak', 'id_rak');
    }
}
