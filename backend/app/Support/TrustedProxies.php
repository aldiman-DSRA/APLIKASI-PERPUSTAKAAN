<?php

namespace App\Support;

use InvalidArgumentException;

class TrustedProxies
{
    public const DEFAULT = '127.0.0.1,::1';

    /**
     * Parse nilai TRUSTED_PROXIES menjadi format yang diterima trustProxies().
     *
     * @return array<int, string>|string
     */
    public static function parse(?string $value): array|string
    {
        $value = trim((string) $value);

        if ($value === '*') {
            return '*';
        }

        if ($value === '') {
            return explode(',', self::DEFAULT);
        }

        $proxies = array_values(array_filter(
            array_map('trim', explode(',', $value)),
            fn (string $proxy) => $proxy !== '',
        ));

        foreach ($proxies as $proxy) {
            if (! self::isIpOrCidr($proxy)) {
                throw new InvalidArgumentException('TRUSTED_PROXIES hanya boleh berisi alamat IP atau CIDR yang valid.');
            }
        }

        return $proxies === [] ? explode(',', self::DEFAULT) : $proxies;
    }

    private static function isIpOrCidr(string $value): bool
    {
        [$ip, $prefix] = array_pad(explode('/', $value, 2), 2, null);
        $flags = filter_var($ip, FILTER_VALIDATE_IP);
        if ($flags === false) {
            return false;
        }

        if ($prefix === null) {
            return true;
        }

        if (! ctype_digit($prefix)) {
            return false;
        }

        $maxPrefix = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? 128 : 32;

        return (int) $prefix <= $maxPrefix;
    }
}
