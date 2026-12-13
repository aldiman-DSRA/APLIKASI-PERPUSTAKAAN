<?php

namespace Tests\Feature;

use App\Models\AppRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_endpoint_is_public_and_reports_no_release(): void
    {
        $this->getJson('/api/app/version')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_release_endpoint_returns_latest_build_and_update_flag(): void
    {
        AppRelease::create([
            'version' => '1.2.0',
            'build_number' => 3,
            'apk_path' => 'releases/sipustaka-v1.2.0+3.apk',
            'apk_size' => 1024,
            'notes' => 'Perbaikan bug.',
            'is_mandatory' => false,
            'published_at' => now(),
        ]);

        $this->getJson('/api/app/version?build=2')
            ->assertOk()
            ->assertJsonPath('data.latest_version', '1.2.0')
            ->assertJsonPath('data.latest_build', 3)
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.mandatory', false)
            ->assertJsonPath('data.notes', 'Perbaikan bug.');

        $this->getJson('/api/app/version?build=3')
            ->assertOk()
            ->assertJsonPath('data.update_available', false);
    }

    public function test_old_build_below_minimum_is_forced_to_update(): void
    {
        config()->set('sipustaka.release.min_supported_build', 3);

        AppRelease::create([
            'version' => '1.3.0',
            'build_number' => 4,
            'apk_path' => 'releases/sipustaka-v1.3.0+4.apk',
            'apk_size' => 2048,
            'is_mandatory' => true,
            'published_at' => now(),
        ]);

        $this->getJson('/api/app/version?build=2')
            ->assertOk()
            ->assertJsonPath('data.latest_build', 4)
            ->assertJsonPath('data.mandatory', true);
    }
}
