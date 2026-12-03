<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class IdGenerator
{
    public static function next(string $table, string $column, string $prefix, int $length): string
    {
        $last = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $sequence = $last !== null ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);
    }
}
