<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class IdGenerator
{
    /**
     * Generate the next sequential ID while preserving the existing prefix/length format.
     *
     * Uses a locked max-row read inside the caller's transaction when available, plus a
     * limited retry to survive a unique-key race if two workers compute the same candidate.
     */
    public static function next(string $table, string $column, string $prefix, int $length): string
    {
        return DB::transaction(function () use ($table, $column, $prefix, $length): string {
            $key = $table.'|'.$column.'|'.$prefix;
            DB::table('id_sequences')->insertOrIgnore([
                'sequence_key' => $key,
                'last_value' => 0,
            ]);

            $sequence = DB::table('id_sequences')
                ->where('sequence_key', $key)
                ->lockForUpdate()
                ->first();

            $lastValue = (int) $sequence->last_value;
            if ($lastValue === 0) {
                $last = DB::table($table)
                    ->where($column, 'like', $prefix.'%')
                    ->orderByDesc($column)
                    ->value($column);
                $lastValue = $last !== null ? (int) substr($last, strlen($prefix)) : 0;
            }

            $next = $lastValue + 1;
            DB::table('id_sequences')
                ->where('sequence_key', $key)
                ->update(['last_value' => $next]);

            return $prefix.str_pad((string) $next, $length, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Run a DB mutation that depends on a generated ID and retry on unique-key collisions.
     *
     * @template T
     *
     * @param  callable():T  $callback
     * @return T
     */
    public static function withUniqueRetry(callable $callback, int $attempts = 5): mixed
    {
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                return $callback();
            } catch (QueryException $exception) {
                if ($attempt >= $attempts || ! self::isUniqueConstraintViolation($exception)) {
                    throw $exception;
                }
            }
        }

        return $callback(); // @codeCoverageIgnore
    }

    public static function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            || in_array($driverCode, [1062, 19, 2067], true)
            || str_contains($message, 'unique')
            || str_contains($message, 'duplicate');
    }
}
