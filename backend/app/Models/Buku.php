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
        'cover_url',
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

    public function coverImageUrl(): ?string
    {
        $cover = is_string($this->cover_url) ? trim($this->cover_url) : '';

        if ($cover !== '') {
            if (str_starts_with($cover, 'http://') || str_starts_with($cover, 'https://') || str_starts_with($cover, '/')) {
                return $cover;
            }

            return asset('storage/'.ltrim($cover, '/'));
        }

        $isbn = preg_replace('/[^0-9Xx]/', '', (string) ($this->isbn ?? ''));
        if ($isbn !== '') {
            return 'https://covers.openlibrary.org/b/isbn/'.$isbn.'-L.jpg?default=false';
        }

        $title = trim((string) ($this->judul_buku ?? ''));
        if ($title !== '') {
            return 'https://covers.openlibrary.org/b/title/'.rawurlencode($title).'-L.jpg?default=false';
        }

        return null;
    }
}
