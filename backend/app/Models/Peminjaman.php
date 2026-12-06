<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $primaryKey = 'id_peminjaman';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_peminjaman',
        'id_anggota',
        'id_petugas',
        'tanggal_pinjam',
        'tanggal_jatuh_tempo',
        'jumlah_perpanjangan',
        'durasi_hari',
        'status_peminjaman',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'jumlah_perpanjangan' => 'integer',
            'durasi_hari' => 'integer',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id_anggota');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function pengembalians(): HasMany
    {
        return $this->hasMany(Pengembalian::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function isActive(): bool
    {
        return in_array($this->status_peminjaman, ['Dipinjam', 'Sebagian'], true);
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->tanggal_jatuh_tempo->lt(now()->startOfDay());
    }
}
