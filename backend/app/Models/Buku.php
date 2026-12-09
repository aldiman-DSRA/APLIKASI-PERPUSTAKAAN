<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buku extends Model
{
    protected $table = 'buku';

    protected $primaryKey = 'id_buku';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_buku',
        'isbn',
        'judul_buku',
        'tahun_terbit',
        'harga_satuan',
        'jumlah_total',
        'stok_tersedia',
        'id_kategori',
        'id_penerbit',
        'id_rak',
    ];

    protected function casts(): array
    {
        return [
            'tahun_terbit' => 'integer',
            'harga_satuan' => 'float',
            'jumlah_total' => 'integer',
            'stok_tersedia' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(Penerbit::class, 'id_penerbit', 'id_penerbit');
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(LokasiRak::class, 'id_rak', 'id_rak');
    }

    public function penulis(): BelongsToMany
    {
        return $this->belongsToMany(Penulis::class, 'buku_penulis', 'id_buku', 'id_penulis');
    }

    public function detailPeminjaman(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class, 'id_buku', 'id_buku');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_buku', 'id_buku');
    }
}
