<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityConfigurationTest extends TestCase
{
    public function test_cors_tidak_mengizinkan_semua_origin(): void
    {
        $this->assertNotContains('*', config('cors.allowed_origins'));
        $this->assertContains('http://localhost:3000', config('cors.allowed_origins'));
    }

    public function test_preflight_dari_origin_tidak_dikenal_ditolak(): void
    {
        $response = $this->call('OPTIONS', '/api/catalog', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $response->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_preflight_dari_origin_diizinkan(): void
    {
        $response = $this->call('OPTIONS', '/api/catalog', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }

    public function test_token_sanctum_berkedaluwarsa(): void
    {
        $this->assertGreaterThan(0, config('sanctum.expiration'));
    }

    public function test_header_x_forwarded_for_palsu_diabaikan(): void
    {
        Route::get('/__test_ip', fn (Request $request) => $request->ip());

        $response = $this->call('GET', '/__test_ip', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.10',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.99',
        ]);

        $response->assertOk();
        $this->assertSame('198.51.100.10', $response->getContent());
    }
}
