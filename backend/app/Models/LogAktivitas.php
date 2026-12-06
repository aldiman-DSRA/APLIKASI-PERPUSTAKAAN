<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public const UPDATED_AT = null;

    protected $fillable = [
        'kategori',
        'judul',
        'deskripsi',
        'pelaku',
        'objek',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public static function catat(
        string $kategori,
        string $judul,
        ?string $deskripsi = null,
        ?string $pelaku = null,
        ?string $objek = null,
        string $status = 'Berhasil',
    ): self {
        return self::create([
            'kategori' => $kategori,
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'pelaku' => $pelaku,
            'objek' => $objek,
            'status' => $status,
        ]);
    }
}
