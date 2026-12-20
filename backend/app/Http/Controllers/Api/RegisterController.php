<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Support\IdGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->merge([
            'nim_nidn' => trim((string) $request->input('nim_nidn')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $rules = [
            'nim_nidn' => ['required', 'string', 'max:20', 'unique:anggota,nim_nidn'],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8'],
            'jenis_anggota' => ['required', Rule::in(['Mahasiswa', 'Dosen', 'Tendik'])],
            'program_studi' => ['nullable', 'string', 'max:50'],
            'fakultas' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', 'unique:anggota,email'],
            'no_telepon' => ['nullable', 'string', 'max:15'],
            'foto' => $request->hasFile('foto')
                ? ['nullable', 'image', 'max:2048']
                : ['nullable', 'string', 'max:255'],
        ];

        $validated = $request->validate($rules);

        $foto = $validated['foto'] ?? null;
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto')->store('anggota', 'public');
        }

        $tahun = now()->format('Y');

        $anggota = IdGenerator::withUniqueRetry(function () use ($validated, $foto, $tahun) {
            return DB::transaction(function () use ($validated, $foto, $tahun) {
                $lastId = Anggota::query()
                    ->where('id_anggota', 'like', "AGT-{$tahun}-%")
                    ->lockForUpdate()
                    ->orderByDesc('id_anggota')
                    ->value('id_anggota');

                $sequence = $lastId !== null ? ((int) substr($lastId, -4)) + 1 : 1;

                return Anggota::create([
                    'id_anggota' => sprintf('AGT-%s-%04d', $tahun, $sequence),
                    'nim_nidn' => $validated['nim_nidn'],
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'password_hash' => $validated['password'],
                    'jenis_anggota' => $validated['jenis_anggota'],
                    'program_studi' => $validated['program_studi'] ?? null,
                    'fakultas' => $validated['fakultas'] ?? null,
                    'email' => $validated['email'],
                    'no_telepon' => $validated['no_telepon'] ?? null,
                    'status_aktif' => false,
                    'foto' => $foto,
                ]);
            });
        });

        return response()->json([
            'message' => 'Pengajuan registrasi berhasil dikirim. Menunggu ACC petugas.',
            'data' => [
                'id_anggota' => $anggota->id_anggota,
                'nim_nidn' => $anggota->nim_nidn,
                'nama_lengkap' => $anggota->nama_lengkap,
                'jenis_anggota' => $anggota->jenis_anggota,
                'program_studi' => $anggota->program_studi,
                'fakultas' => $anggota->fakultas,
                'email' => $anggota->email,
                'no_telepon' => $anggota->no_telepon,
                'status_aktif' => $anggota->status_aktif,
                'foto' => $anggota->fotoUrl(),
            ],
        ], 201);
    }
}
