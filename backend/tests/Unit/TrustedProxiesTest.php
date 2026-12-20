<?php

namespace Tests\Unit;

use App\Support\TrustedProxies;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TrustedProxiesTest extends TestCase
{
    public function test_default_hanya_loopback(): void
    {
        $this->assertSame(['127.0.0.1', '::1'], TrustedProxies::parse(null));
        $this->assertSame(['127.0.0.1', '::1'], TrustedProxies::parse(''));
    }

    public function test_wildcard_dipertahankan(): void
    {
        $this->assertSame('*', TrustedProxies::parse(' * '));
    }

    public function test_daftar_proxy_dibersihkan(): void
    {
        $this->assertSame(
            ['10.0.0.0/8', '192.168.1.5'],
            TrustedProxies::parse(' 10.0.0.0/8, , 192.168.1.5 '),
        );
    }

    public function test_daftar_proxy_menolak_nilai_yang_bukan_ip_atau_cidr(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TrustedProxies::parse('10.0.0.0/8, proxy.example.com');
    }
}
