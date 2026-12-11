<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PetugasLoginTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(string $username = 'admin', string $peran = 'Admin'): Petugas
    {
        return Petugas::create([
            'id_petugas' => 'STF-'.substr(md5($username), 0, 3),
            'username' => $username,
            'password_hash' => Hash::make($username.'12345'),
            'nama_petugas' => ucfirst($username).' SiPustaka',
            'peran' => $peran,
            'no_telepon' => '081200000001',
        ]);
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Workspace Sirkulasi')
            ->assertSee('SiPustaka');
    }

    public function test_petugas_can_login_with_valid_credentials(): void
    {
        $petugas = $this->makePetugas();

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($petugas, 'petugas');
    }

    public function test_petugas_can_login_with_different_username_case(): void
    {
        $petugas = $this->makePetugas();

        $this->post('/login', [
            'username' => 'ADMIN',
            'password' => 'admin12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($petugas, 'petugas');
    }

    public function test_admin_dashboard_requires_admin_role(): void
    {
        $admin = $this->makePetugas('admin', 'Admin');
        $this->actingAs($admin, 'petugas')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Sistem &amp; Server Perpustakaan', false);

        $petugas = $this->makePetugas('petugas', 'Petugas');
        $this->actingAs($petugas, 'petugas')
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_access_all_admin_pages(): void
    {
        $admin = $this->makePetugas('admin', 'Admin');

        $pages = [
            '/admin/pengajuan' => 'Pengajuan Anggota Baru',
            '/admin/akun' => 'Akun &amp; Hak Akses',
            '/admin/pengaturan' => 'Pengaturan Sistem',
            '/admin/laporan' => 'Laporan &amp; Backup',
        ];

        foreach ($pages as $url => $heading) {
            $this->actingAs($admin, 'petugas')
                ->get($url)
                ->assertOk()
                ->assertSee($heading, false);
        }
    }

    public function test_non_admin_cannot_access_admin_pages(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');

        foreach (['/admin/pengajuan', '/admin/akun', '/admin/pengaturan', '/admin/laporan'] as $url) {
            $this->actingAs($petugas, 'petugas')
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_petugas_and_kepala_can_login_with_their_own_passwords(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');
        $kepala = $this->makePetugas('kepala', 'Kepala');

        $this->post('/login', [
            'username' => 'petugas',
            'password' => 'petugas12345',
        ])->assertRedirect(route('petugas.dashboard'));

        $this->assertAuthenticatedAs($petugas, 'petugas');
        $this->post('/logout');

        $this->post('/login', [
            'username' => 'kepala',
            'password' => 'kepala12345',
        ])->assertRedirect(route('kepala.dashboard'));

        $this->assertAuthenticatedAs($kepala, 'petugas');
    }

    public function test_petugas_cannot_login_with_invalid_password(): void
    {
        $this->makePetugas();

        $this->from('/login')
            ->post('/login', [
                'username' => 'admin',
                'password' => 'kata-sandi-salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest('petugas');
    }

    public function test_guests_are_redirected_from_the_workspace(): void
    {
        $this->get('/workspace')->assertRedirect(route('login'));
    }

    public function test_petugas_can_logout(): void
    {
        $petugas = $this->makePetugas();

        $this->actingAs($petugas, 'petugas')
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest('petugas');
    }
}
