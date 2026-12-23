<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'nim_nidn' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        // Samakan perilaku MySQL (*_ci) dan PostgreSQL: NIM/NIDN dicocokkan
        // tanpa membedakan huruf besar/kecil.
        $anggota = Anggota::query()
            ->whereRaw('LOWER(nim_nidn) = ?', [Str::lower($credentials['nim_nidn'])])
            ->first();

        if (! $anggota || ! Hash::check($credentials['password'], $anggota->password_hash)) {
            throw ValidationException::withMessages([
                'nim_nidn' => ['NIM/NIDN atau kata sandi tidak sesuai.'],
            ]);
        }

        if (! $anggota->status_aktif) {
            return response()->json([
                'message' => 'Akun belum aktif. Tunggu verifikasi petugas perpustakaan.',
            ], 403);
        }

        $token = $anggota->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'data' => $this->profile($anggota),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profile($request->user('anggota'))]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user('anggota')?->currentAccessToken();
        if ($token !== null) {
            $token->delete();
        }

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100', Rule::unique('anggota', 'email')->ignore($anggota->id_anggota, 'id_anggota')],
            'no_telepon' => ['nullable', 'string', 'max:15'],
        ]);
        $anggota->update($validated);

        return response()->json(['message' => 'Profil berhasil diperbarui.', 'data' => $this->profile($anggota->fresh())]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        if (! Hash::check($validated['current_password'], $anggota->password_hash)) {
            return response()->json(['message' => 'Password saat ini salah.'], 422);
        }
        $anggota->update(['password_hash' => $validated['password']]);

        $currentTokenId = $anggota->currentAccessToken()?->id;
        if ($currentTokenId !== null) {
            $anggota->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    private function profile(Anggota $anggota): array
    {
        return [
            'id_anggota' => $anggota->id_anggota,
            'nim_nidn' => $anggota->nim_nidn,
            'nama_lengkap' => $anggota->nama_lengkap,
            'jenis_anggota' => $anggota->jenis_anggota,
            'program_studi' => $anggota->program_studi,
            'fakultas' => $anggota->fakultas,
            'email' => $anggota->email,
            'no_telepon' => $anggota->no_telepon,
            'status_aktif' => (bool) $anggota->status_aktif,
            'foto' => $anggota->fotoUrl(),
        ];
    }
}
