<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Denda extends Model
{
    protected $table = 'denda';

    protected $primaryKey = 'id_denda';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_denda',
        'id_pengembalian',
        'jenis_denda',
        'hari_terlambat',
        'tarif_per_hari',
        'total_denda',
        'status_pembayaran',
        'metode_pembayaran',
        'tanggal_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'hari_terlambat' => 'integer',
            'tarif_per_hari' => 'decimal:2',
            'total_denda' => 'decimal:2',
            'tanggal_pembayaran' => 'date',
        ];
    }

    public function pengembalian(): BelongsTo
    {
        return $this->belongsTo(Pengembalian::class, 'id_pengembalian', 'id_pengembalian');
    }
}
