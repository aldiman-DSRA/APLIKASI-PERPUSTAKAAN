<?php

namespace App\Console\Commands;

use App\Models\AppRelease;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PublishAppRelease extends Command
{
    protected $signature = 'release:publish
        {apk : Path file APK hasil build release}
        {--app-version= : Versi aplikasi, contoh 1.0.0}
        {--build= : Build number, harus naik setiap rilis, contoh 1}
        {--notes= : Catatan rilis yang tampil di aplikasi}
        {--mandatory : Paksa pengguna memperbarui aplikasi}';

    protected $description = 'Publikasikan APK release agar bisa diunduh lewat fitur Cek Update aplikasi';

    public function handle(): int
    {
        $path = (string) $this->argument('apk');
        $version = trim((string) $this->option('app-version'));
        $build = (int) $this->option('build');

        if (! File::exists($path) || ! File::isFile($path)) {
            $this->error("File APK tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        if (strtolower(File::extension($path)) !== 'apk') {
            $this->error('File harus berekstensi .apk');

            return self::FAILURE;
        }

        if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            $this->error('Versi wajib diisi dengan format x.y.z, contoh --app-version=1.0.0');

            return self::FAILURE;
        }

        if ($build < 1) {
            $this->error('Build number wajib diisi dan minimal 1, contoh --build=1');

            return self::FAILURE;
        }

        $existing = AppRelease::query()->where('build_number', $build)->first();
        if ($existing !== null && ! $this->confirm("Build {$build} sudah ada. Ganti dengan file baru?", false)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $filename = 'sipustaka-v'.$version.'+'.$build.'.apk';
        $storedPath = 'releases/'.$filename;

        $stream = fopen($path, 'rb');
        Storage::disk('public')->put($storedPath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        $release = AppRelease::query()->updateOrCreate(
            ['build_number' => $build],
            [
                'version' => $version,
                'apk_path' => $storedPath,
                'apk_size' => File::size($path),
                'notes' => $this->option('notes') ? trim((string) $this->option('notes')) : null,
                'is_mandatory' => (bool) $this->option('mandatory'),
                'published_at' => now(),
            ],
        );

        $this->removeOldReleases($release);

        $this->info("Rilis {$version} (build {$build}) berhasil dipublikasikan.");
        $this->line('URL APK: '.Storage::disk('public')->url($storedPath));

        return self::SUCCESS;
    }

    private function removeOldReleases(AppRelease $latest): void
    {
        $obsolete = AppRelease::query()
            ->where('id', '!=', $latest->id)
            ->orderByDesc('build_number')
            ->skip(2)
            ->take(PHP_INT_MAX)
            ->get();

        foreach ($obsolete as $release) {
            Storage::disk('public')->delete($release->apk_path);
            $release->delete();
        }
    }
}
