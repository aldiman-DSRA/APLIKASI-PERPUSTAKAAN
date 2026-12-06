<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservasi extends Model
{
    protected $table = 'reservasi';

    protected $primaryKey = 'id_reservasi';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_reservasi',
        'id_anggota',
        'id_buku',
        'tanggal_reservasi',
        'batas_ambil',
        'tanggal_selesai',
        'status_reservasi',
        'alasan_batal',
        'id_peminjaman',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_reservasi' => 'datetime',
            'batas_ambil' => 'datetime',
            'tanggal_selesai' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku', 'id_buku');
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'id_peminjaman', 'id_peminjaman');
    }
}
