<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Models\Peminjaman;
use App\Models\Reservasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');

        $aktif = Peminjaman::query()
            ->with(['details.buku', 'details.detailPengembalian'])
            ->where('id_anggota', $anggota->id_anggota)
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->orderBy('tanggal_jatuh_tempo')
            ->get();

        $denda = (float) Denda::query()
            ->where('status_pembayaran', 'Belum Lunas')
            ->whereHas('pengembalian.peminjaman', fn ($q) => $q->where('id_anggota', $anggota->id_anggota))
            ->sum('total_denda');

        $reservasiSiap = Reservasi::query()
            ->with('buku')
            ->where('id_anggota', $anggota->id_anggota)
            ->where('status_reservasi', 'Tersedia')
            ->count();

        return response()->json([
            'data' => [
                'pinjaman_aktif' => $aktif->count(),
                'terlambat' => $aktif->filter(fn ($p) => $p->isOverdue())->count(),
                'denda_belum_lunas' => $denda,
                'reservasi_siap' => $reservasiSiap,
                'pinjaman' => $aktif->map(fn ($p) => $this->loan($p))->values(),
            ],
        ]);
    }

    public function loans(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');
        $items = Peminjaman::query()
            ->with(['details.buku', 'details.detailPengembalian.pengembalian.denda'])
            ->where('id_anggota', $anggota->id_anggota)
            ->orderByDesc('tanggal_pinjam')
            ->get();

        return response()->json(['data' => $items->map(fn ($p) => $this->loan($p))->values()]);
    }

    public function fines(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');
        $items = Denda::query()
            ->with(['pengembalian.peminjaman.details.buku'])
            ->whereHas('pengembalian.peminjaman', fn ($q) => $q->where('id_anggota', $anggota->id_anggota))
            ->orderByDesc('id_denda')
            ->get();

        return response()->json(['data' => $items->map(fn (Denda $d) => [
            'id_denda' => $d->id_denda,
            'jenis_denda' => $d->jenis_denda,
            'hari_terlambat' => $d->hari_terlambat,
            'tarif_per_hari' => (float) $d->tarif_per_hari,
            'total_denda' => (float) $d->total_denda,
            'status_pembayaran' => $d->status_pembayaran,
            'metode_pembayaran' => $d->metode_pembayaran,
            'tanggal_pembayaran' => optional($d->tanggal_pembayaran)->toDateString(),
            'judul_buku' => $d->pengembalian?->peminjaman?->details?->map(fn ($x) => $x->buku?->judul_buku)->filter()->join(', '),
        ])->values()]);
    }

    public function reservations(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');
        $items = Reservasi::query()
            ->with('buku')
            ->where('id_anggota', $anggota->id_anggota)
            ->orderByDesc('tanggal_reservasi')
            ->get();

        return response()->json(['data' => $items->map(fn (Reservasi $r) => [
            'id_reservasi' => $r->id_reservasi,
            'status_reservasi' => $r->status_reservasi,
            'tanggal_reservasi' => optional($r->tanggal_reservasi)->toDateTimeString(),
            'buku' => [
                'id_buku' => $r->buku?->id_buku,
                'judul_buku' => $r->buku?->judul_buku,
            ],
        ])->values()]);
    }

    private function loan(Peminjaman $p): array
    {
        $details = $p->details->map(function ($d) {
            $kembali = $d->detailPengembalian;
            return [
                'id_detail_peminjaman' => $d->id_detail_peminjaman,
                'id_buku' => $d->id_buku,
                'judul_buku' => $d->buku?->judul_buku,
                'sudah_kembali' => $kembali !== null,
                'kondisi_buku' => $kembali?->kondisi_buku,
                'tanggal_kembali' => optional($kembali?->pengembalian?->tanggal_kembali)->toDateString(),
            ];
        })->values();

        return [
            'id_peminjaman' => $p->id_peminjaman,
            'tanggal_pinjam' => optional($p->tanggal_pinjam)->toDateString(),
            'tanggal_jatuh_tempo' => optional($p->tanggal_jatuh_tempo)->toDateString(),
            'status_peminjaman' => $p->status_peminjaman,
            'jumlah_perpanjangan' => (int) ($p->jumlah_perpanjangan ?? 0),
            'is_overdue' => $p->isOverdue(),
            'details' => $details,
        ];
    }

    public function storeReservation(Request $request): JsonResponse
    {
        $anggota = $request->user('anggota');
        $validated = $request->validate([
            'id_buku' => ['required', 'string', 'exists:buku,id_buku'],
        ]);

        $existing = Reservasi::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->where('id_buku', $validated['id_buku'])
            ->whereIn('status_reservasi', ['Menunggu', 'Tersedia'])
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'Buku ini sudah Anda reservasi.'], 422);
        }

        $seq = ((int) Reservasi::query()->whereDate('tanggal_reservasi', now()->toDateString())->count()) + 1;
        do {
            $id = 'RSV-'.now()->format('Ymd').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (Reservasi::query()->whereKey($id)->exists());

        $reservasi = Reservasi::create([
            'id_reservasi' => $id,
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $validated['id_buku'],
            'tanggal_reservasi' => now(),
            'status_reservasi' => 'Menunggu',
        ]);

        return response()->json(['message' => 'Reservasi berhasil dibuat.', 'data' => ['id_reservasi' => $reservasi->id_reservasi]], 201);
    }

    public function cancelReservation(Request $request, string $id): JsonResponse
    {
        $anggota = $request->user('anggota');
        $r = Reservasi::query()->where('id_reservasi', $id)->where('id_anggota', $anggota->id_anggota)->first();
        if (! $r) return response()->json(['message' => 'Reservasi tidak ditemukan.'], 404);
        if (! in_array($r->status_reservasi, ['Menunggu', 'Tersedia'], true)) {
            return response()->json(['message' => 'Reservasi tidak dapat dibatalkan.'], 422);
        }
        $r->update(['status_reservasi' => 'Batal']);
        return response()->json(['message' => 'Reservasi dibatalkan.']);
    }

    public function renewLoan(Request $request, string $id): JsonResponse
    {
        $anggota = $request->user('anggota');
        $p = Peminjaman::query()->where('id_peminjaman', $id)->where('id_anggota', $anggota->id_anggota)->first();
        if (! $p) return response()->json(['message' => 'Peminjaman tidak ditemukan.'], 404);
        if (! $p->isActive()) return response()->json(['message' => 'Peminjaman tidak aktif.'], 422);
        if ($p->isOverdue()) return response()->json(['message' => 'Peminjaman terlambat, tidak dapat diperpanjang.'], 422);
        if ((int) $p->jumlah_perpanjangan >= 1) return response()->json(['message' => 'Peminjaman sudah pernah diperpanjang.'], 422);

        $p->update([
            'tanggal_jatuh_tempo' => $p->tanggal_jatuh_tempo->copy()->addDays(7),
            'jumlah_perpanjangan' => (int) $p->jumlah_perpanjangan + 1,
        ]);

        return response()->json([
            'message' => 'Perpanjangan berhasil (+7 hari).',
            'data' => ['tanggal_jatuh_tempo' => $p->fresh()->tanggal_jatuh_tempo->toDateString()],
        ]);
    }
}
