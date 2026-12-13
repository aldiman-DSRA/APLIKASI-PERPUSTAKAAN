<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AppReleaseController extends Controller
{
    /**
     * Info rilis APK terbaru untuk fitur "Cek Update" di aplikasi Android.
     * Endpoint ini publik dan boleh diakses tanpa login.
     */
    public function show(Request $request): JsonResponse
    {
        $clientBuild = max(0, (int) $request->query('build', 0));
        $minSupportedBuild = max(0, (int) config('sipustaka.release.min_supported_build', 0));

        $release = AppRelease::query()
            ->orderByDesc('build_number')
            ->first();

        if ($release === null) {
            return response()->json([
                'message' => 'Belum ada rilis aplikasi yang dipublikasikan.',
                'data' => null,
            ]);
        }

        $updateAvailable = $clientBuild > 0 && $release->build_number > $clientBuild;
        $mandatory = $release->is_mandatory
            || ($clientBuild > 0 && $clientBuild < $minSupportedBuild);

        return response()->json([
            'data' => [
                'latest_version' => $release->version,
                'latest_build' => $release->build_number,
                'min_supported_build' => $minSupportedBuild,
                'apk_url' => Storage::disk('public')->url($release->apk_path),
                'apk_size' => $release->apk_size,
                'notes' => $release->notes,
                'mandatory' => $mandatory,
                'update_available' => $updateAvailable,
                'published_at' => $release->published_at?->toIso8601String(),
            ],
        ]);
    }
}
