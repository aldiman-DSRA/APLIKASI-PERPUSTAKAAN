<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    protected $fillable = [
        'version',
        'build_number',
        'apk_path',
        'apk_size',
        'notes',
        'is_mandatory',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'build_number' => 'integer',
            'apk_size' => 'integer',
            'is_mandatory' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
