<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use App\Models\Reservasi;
use App\Services\ReservationService;
use App\Support\IdGenerator;
use App\Support\LibrarySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function dashboard(Request $request, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');
        $reservations->expireDue();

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

    public function reservations(Request $request, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');
        $reservations->expireDue();

        $items = Reservasi::query()
            ->with('buku')
            ->where('id_anggota', $anggota->id_anggota)
            ->orderByDesc('tanggal_reservasi')
            ->get();

        $queueMeta = $reservations->queueMetadataFor($items);

        return response()->json(['data' => $items->map(function (Reservasi $r) use ($queueMeta) {
            $meta = $queueMeta[$r->id_reservasi] ?? null;

            return [
                'id_reservasi' => $r->id_reservasi,
                'status_reservasi' => $r->status_reservasi,
                'tanggal_reservasi' => optional($r->tanggal_reservasi)->toDateTimeString(),
                'batas_ambil' => optional($r->batas_ambil)->toDateTimeString(),
                'tanggal_selesai' => optional($r->tanggal_selesai)->toDateTimeString(),
                'alasan_batal' => $r->alasan_batal,
                'id_peminjaman' => $r->id_peminjaman,
                'posisi_antrean' => $meta['posisi_antrean'] ?? null,
                'jumlah_antrean' => $meta['jumlah_antrean'] ?? null,
                'estimasi_tersedia' => $meta['estimasi_tersedia'] ?? null,
                'buku' => [
                    'id_buku' => $r->buku?->id_buku,
                    'judul_buku' => $r->buku?->judul_buku,
                    'stok_tersedia' => $r->buku?->stok_tersedia,
                ],
            ];
        })->values()]);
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
            'batas_perpanjangan' => LibrarySettings::batasPerpanjangan(),
            'durasi_hari' => (int) ($p->durasi_hari ?? 7),
            'is_overdue' => $p->isOverdue(),
            'details' => $details,
        ];
    }

    public function storeReservation(Request $request, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');
        $validated = $request->validate([
            'id_buku' => ['required', 'string', 'exists:buku,id_buku'],
        ]);

        $reservasi = $reservations->create($anggota, $validated['id_buku']);
        $siapDiambil = $reservasi->status_reservasi === ReservationService::STATUS_TERSEDIA;

        return response()->json([
            'message' => $siapDiambil
                ? 'Reservasi berhasil. Buku siap diambil di meja sirkulasi dalam 1x24 jam.'
                : 'Reservasi berhasil dibuat. Anda masuk daftar tunggu.',
            'data' => [
                'id_reservasi' => $reservasi->id_reservasi,
                'status_reservasi' => $reservasi->status_reservasi,
                'batas_ambil' => optional($reservasi->batas_ambil)->toDateTimeString(),
            ],
        ], 201);
    }

    public function cancelReservation(Request $request, string $id, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');
        $r = Reservasi::query()->where('id_reservasi', $id)->where('id_anggota', $anggota->id_anggota)->first();
        if (! $r) {
            return response()->json(['message' => 'Reservasi tidak ditemukan.'], 404);
        }

        $reservations->cancel($r);

        return response()->json(['message' => 'Reservasi dibatalkan.']);
    }

    public function storeLoan(Request $request, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');
        $reservations->expireDue();

        if (! $anggota->status_aktif) {
            return response()->json([
                'message' => 'Akun belum aktif. Tunggu verifikasi petugas perpustakaan.',
            ], 403);
        }

        if ($reservations->dendaBelumLunas($anggota->id_anggota) > 0) {
            throw ValidationException::withMessages([
                'id_anggota' => ['Anda masih memiliki denda belum lunas. Lunasi denda di meja sirkulasi terlebih dahulu.'],
            ]);
        }

        $request->validate([
            'id_buku' => ['required'],
            'id_buku.*' => ['string'],
            'durasi_hari' => ['nullable', 'integer', 'min:1', 'max:14'],
        ]);

        $idBuku = array_values(array_unique(array_filter((array) $request->input('id_buku'))));
        $durasiHari = (int) $request->input('durasi_hari', LibrarySettings::durasiPinjamReguler());

        if ($idBuku === []) {
            throw ValidationException::withMessages([
                'id_buku' => ['Pilih minimal satu buku untuk dipinjam.'],
            ]);
        }

        $peminjaman = IdGenerator::withUniqueRetry(function () use ($anggota, $idBuku, $durasiHari, $reservations) {
            return DB::transaction(function () use ($anggota, $idBuku, $durasiHari, $reservations) {
                $lockedAnggota = Anggota::query()
                    ->whereKey($anggota->id_anggota)
                    ->lockForUpdate()
                    ->first();

                if ($lockedAnggota === null || ! $lockedAnggota->status_aktif) {
                    throw ValidationException::withMessages([
                        'id_anggota' => ['Akun belum aktif. Tunggu verifikasi petugas perpustakaan.'],
                    ]);
                }

                if ($reservations->dendaBelumLunas($lockedAnggota->id_anggota) > 0) {
                    throw ValidationException::withMessages([
                        'id_anggota' => ['Anda masih memiliki denda belum lunas. Lunasi denda di meja sirkulasi terlebih dahulu.'],
                    ]);
                }

                $maxItems = $reservations->maxActiveItems();

                if ($reservations->activeItemCount($lockedAnggota->id_anggota) + count($idBuku) > $maxItems) {
                    throw ValidationException::withMessages([
                        'id_buku' => ['Batas maksimal '.$maxItems.' buku aktif (pinjaman berjalan/pengajuan dan reservasi aktif) terlampaui.'],
                    ]);
                }

                $bukuMap = Buku::query()
                    ->whereIn('id_buku', $idBuku)
                    ->orderBy('id_buku')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_buku');

                foreach ($idBuku as $id) {
                    $buku = $bukuMap->get($id);

                    if ($buku === null) {
                        throw ValidationException::withMessages([
                            'id_buku' => ['Buku tidak ditemukan.'],
                        ]);
                    }

                    $pendingQty = (int) DetailPeminjaman::query()
                        ->where('id_buku', $id)
                        ->whereHas('peminjaman', fn ($query) => $query->where('status_peminjaman', 'Menunggu'))
                        ->sum('jumlah');

                    if (($buku->stok_tersedia - $pendingQty) < 1) {
                        throw ValidationException::withMessages([
                            'id_buku' => ['Stok buku "'.$buku->judul_buku.'" sedang habis atau sedang menunggu persetujuan.'],
                        ]);
                    }

                    $sedangDiproses = DetailPeminjaman::query()
                        ->where('id_buku', $id)
                        ->whereDoesntHave('detailPengembalian')
                        ->whereHas('peminjaman', function ($query) use ($lockedAnggota) {
                            $query->where('id_anggota', $lockedAnggota->id_anggota)
                                ->whereIn('status_peminjaman', ['Menunggu', 'Dipinjam', 'Sebagian']);
                        })
                        ->exists();

                    if ($sedangDiproses) {
                        throw ValidationException::withMessages([
                            'id_buku' => ['Buku "'.$buku->judul_buku.'" sudah Anda ajukan atau masih dipinjam.'],
                        ]);
                    }

                    if ($reservations->hasActiveReservation($lockedAnggota->id_anggota, $id)) {
                        throw ValidationException::withMessages([
                            'id_buku' => ['Buku "'.$buku->judul_buku.'" sudah Anda reservasi. Selesaikan atau batalkan reservasi terlebih dahulu.'],
                        ]);
                    }
                }

                $peminjaman = Peminjaman::create([
                    'id_peminjaman' => IdGenerator::next('peminjaman', 'id_peminjaman', 'TRX-P-'.now()->format('Ymd').'-', 3),
                    'id_anggota' => $lockedAnggota->id_anggota,
                    'id_petugas' => null,
                    'tanggal_pinjam' => now()->toDateString(),
                    'tanggal_jatuh_tempo' => now()->addDays($durasiHari)->toDateString(),
                    'jumlah_perpanjangan' => 0,
                    'durasi_hari' => $durasiHari,
                    'status_peminjaman' => 'Menunggu',
                ]);

                foreach ($idBuku as $id) {
                    DetailPeminjaman::create([
                        'id_detail_peminjaman' => IdGenerator::next('detail_peminjaman', 'id_detail_peminjaman', 'DP-'.now()->format('Ymd').'-', 4),
                        'id_peminjaman' => $peminjaman->id_peminjaman,
                        'id_buku' => $id,
                        'jumlah' => 1,
                    ]);
                }

                return $peminjaman;
            });
        });

        $peminjaman->load('details.buku');

        return response()->json([
            'message' => 'Pengajuan peminjaman dikirim. Menunggu persetujuan petugas.',
            'data' => $this->loan($peminjaman),
        ], 201);
    }

    public function renewLoan(Request $request, string $id, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');

        $validated = $request->validate([
            'hari' => ['nullable', 'integer', 'min:1', 'max:7'],
        ]);
        $hari = (int) ($validated['hari'] ?? 7);

        $result = DB::transaction(function () use ($anggota, $id, $reservations, $hari) {
            $reservations->expireDue();

            $p = Peminjaman::query()
                ->with(['details.buku', 'details.detailPengembalian'])
                ->where('id_peminjaman', $id)
                ->where('id_anggota', $anggota->id_anggota)
                ->lockForUpdate()
                ->first();

            if (! $p) {
                return ['status' => 404, 'message' => 'Peminjaman tidak ditemukan.'];
            }
            if (! $p->isActive()) {
                return ['status' => 422, 'message' => 'Peminjaman tidak aktif.'];
            }
            if ($p->isOverdue()) {
                return ['status' => 422, 'message' => 'Peminjaman terlambat, tidak dapat diperpanjang.'];
            }
            if ($reservations->dendaBelumLunas($anggota->id_anggota) > 0) {
                return ['status' => 422, 'message' => 'Anda masih memiliki denda belum lunas. Lunasi denda di meja sirkulasi terlebih dahulu.'];
            }

            $batasPerpanjangan = LibrarySettings::batasPerpanjangan();
            if ($batasPerpanjangan < 1 || (int) $p->jumlah_perpanjangan >= $batasPerpanjangan) {
                return ['status' => 422, 'message' => 'Batas perpanjangan peminjaman telah tercapai.'];
            }

            foreach ($p->details as $detail) {
                if ($detail->detailPengembalian === null && $reservations->hasWaitingReservation($detail->id_buku)) {
                    $judul = $detail->buku?->judul_buku ?? $detail->id_buku;

                    return [
                        'status' => 422,
                        'message' => 'Buku "'.$judul.'" sedang direservasi anggota lain sehingga tidak dapat diperpanjang.',
                    ];
                }
            }

            $p->update([
                'tanggal_jatuh_tempo' => $p->tanggal_jatuh_tempo->copy()->addDays($hari),
                'jumlah_perpanjangan' => (int) $p->jumlah_perpanjangan + 1,
            ]);

            return [
                'status' => 200,
                'message' => 'Perpanjangan berhasil (+'.$hari.' hari).',
                'tanggal_jatuh_tempo' => $p->fresh()->tanggal_jatuh_tempo->toDateString(),
            ];
        });

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json([
            'message' => $result['message'],
            'data' => ['tanggal_jatuh_tempo' => $result['tanggal_jatuh_tempo']],
        ]);
    }

    public function cancelLoan(Request $request, string $id, ReservationService $reservations): JsonResponse
    {
        $anggota = $request->user('anggota');

        $result = DB::transaction(function () use ($anggota, $id) {
            $peminjaman = Peminjaman::query()
                ->with('details')
                ->where('id_peminjaman', $id)
                ->where('id_anggota', $anggota->id_anggota)
                ->lockForUpdate()
                ->first();

            if ($peminjaman === null) {
                return ['status' => 404, 'message' => 'Pengajuan peminjaman tidak ditemukan.'];
            }

            if ($peminjaman->status_peminjaman !== 'Menunggu') {
                return ['status' => 422, 'message' => 'Hanya pengajuan peminjaman berstatus Menunggu yang dapat dibatalkan.'];
            }

            $peminjaman->update(['status_peminjaman' => 'Dibatalkan']);

            return [
                'status' => 200,
                'message' => 'Pengajuan peminjaman dibatalkan.',
                'book_ids' => $peminjaman->details->pluck('id_buku')->all(),
            ];
        });

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        foreach ($result['book_ids'] as $idBuku) {
            $reservations->syncBook($idBuku);
        }

        return response()->json(['message' => $result['message']]);
    }
}
