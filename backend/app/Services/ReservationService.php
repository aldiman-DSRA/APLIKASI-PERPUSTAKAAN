<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use App\Models\Reservasi;
use App\Support\LibrarySettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public const STATUS_MENUNGGU = 'Menunggu';

    public const STATUS_TERSEDIA = 'Tersedia';

    public const STATUS_BATAL = 'Batal';

    public const STATUS_SELESAI = 'Selesai';

    public const HOLD_HOURS = 24;

    public const MAX_ACTIVE_ITEMS = 3;

    public const ACTIVE_STATUSES = [self::STATUS_MENUNGGU, self::STATUS_TERSEDIA];

    public const LOAN_ACTIVE_STATUSES = ['Menunggu', 'Dipinjam', 'Sebagian'];

    public function expireDue(): int
    {
        $now = now();
        $bookIds = Reservasi::query()
            ->where('status_reservasi', self::STATUS_TERSEDIA)
            ->where(function ($query) use ($now) {
                $query->where(function ($query) use ($now) {
                    $query->whereNotNull('batas_ambil')
                        ->where('batas_ambil', '<=', $now);
                })->orWhere(function ($query) use ($now) {
                    $query->whereNull('batas_ambil')
                        ->where('tanggal_reservasi', '<=', $now->copy()->subHours(self::HOLD_HOURS));
                });
            })
            ->distinct()
            ->pluck('id_buku');

        $total = 0;

        foreach ($bookIds as $idBuku) {
            $total += DB::transaction(function () use ($idBuku) {
                $buku = Buku::query()->whereKey($idBuku)->lockForUpdate()->first();

                if ($buku === null) {
                    return 0;
                }

                $expired = $this->expireBookLocked($buku, now());

                if ($expired > 0) {
                    $this->syncBookLocked($buku);
                }

                return $expired;
            });
        }

        return $total;
    }

    public function syncAll(): int
    {
        $bookIds = Buku::query()
            ->whereHas('reservasi', function ($query) {
                $query->where('status_reservasi', self::STATUS_MENUNGGU);
            })
            ->pluck('id_buku');

        $promoted = 0;

        foreach ($bookIds as $idBuku) {
            $promoted += $this->syncBook($idBuku);
        }

        return $promoted;
    }

    public function syncBook(string $idBuku): int
    {
        return DB::transaction(function () use ($idBuku) {
            $buku = Buku::query()->whereKey($idBuku)->lockForUpdate()->first();

            if ($buku === null) {
                return 0;
            }

            return $this->syncBookLocked($buku);
        });
    }

    public function create(Anggota $anggota, string $idBuku): Reservasi
    {
        return DB::transaction(function () use ($anggota, $idBuku) {
            $freshAnggota = Anggota::query()->whereKey($anggota->id_anggota)->first();

            if ($freshAnggota === null || ! $freshAnggota->status_aktif) {
                throw ValidationException::withMessages([
                    'id_anggota' => ['Akun belum aktif. Tunggu verifikasi petugas perpustakaan.'],
                ]);
            }

            if ($this->dendaBelumLunas($freshAnggota->id_anggota) > 0) {
                throw ValidationException::withMessages([
                    'id_anggota' => ['Anda masih memiliki denda belum lunas. Lunasi denda di meja sirkulasi terlebih dahulu.'],
                ]);
            }

            $buku = Buku::query()->whereKey($idBuku)->lockForUpdate()->first();

            if ($buku === null) {
                throw ValidationException::withMessages([
                    'id_buku' => ['Buku tidak ditemukan.'],
                ]);
            }

            $this->expireBookLocked($buku, now());

            $existing = Reservasi::query()
                ->where('id_anggota', $freshAnggota->id_anggota)
                ->where('id_buku', $idBuku)
                ->whereIn('status_reservasi', self::ACTIVE_STATUSES)
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'id_buku' => ['Buku ini sudah Anda reservasi.'],
                ]);
            }

            if ($this->hasActiveLoan($freshAnggota->id_anggota, $idBuku)) {
                throw ValidationException::withMessages([
                    'id_buku' => ['Buku ini masih dalam proses pinjam atau sedang Anda pinjam.'],
                ]);
            }

            $maxItems = $this->maxActiveItems();

            if ($this->activeItemCount($freshAnggota->id_anggota) >= $maxItems) {
                throw ValidationException::withMessages([
                    'id_buku' => ['Batas maksimal '.$maxItems.' buku aktif (pinjaman berjalan/pengajuan dan reservasi aktif) telah tercapai.'],
                ]);
            }

            $reservasi = Reservasi::create([
                'id_reservasi' => $this->nextId(),
                'id_anggota' => $freshAnggota->id_anggota,
                'id_buku' => $idBuku,
                'tanggal_reservasi' => now(),
                'status_reservasi' => self::STATUS_MENUNGGU,
            ]);

            $this->syncBookLocked($buku);

            return $reservasi->fresh();
        });
    }

    public function cancel(Reservasi $reservasi, string $alasan = 'Dibatalkan anggota'): Reservasi
    {
        return DB::transaction(function () use ($reservasi, $alasan) {
            $buku = Buku::query()->whereKey($reservasi->id_buku)->lockForUpdate()->first();
            $locked = Reservasi::query()->whereKey($reservasi->id_reservasi)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status_reservasi, self::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'reservasi' => ['Reservasi tidak dapat dibatalkan.'],
                ]);
            }

            if ($locked->status_reservasi === self::STATUS_TERSEDIA && $buku !== null) {
                $buku->increment('stok_tersedia');
                $buku->refresh();
            }

            $locked->update([
                'status_reservasi' => self::STATUS_BATAL,
                'alasan_batal' => $alasan,
                'batas_ambil' => null,
            ]);

            if ($buku !== null) {
                $this->syncBookLocked($buku);
            }

            return $locked->fresh();
        });
    }

    public function cancelForInactiveMember(Anggota $anggota): int
    {
        $active = Reservasi::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->whereIn('status_reservasi', self::ACTIVE_STATUSES)
            ->get();

        $cancelled = 0;

        foreach ($active as $reservasi) {
            $this->cancel($reservasi, 'Anggota dinonaktifkan');
            $cancelled++;
        }

        return $cancelled;
    }

    public function complete(Reservasi $reservasi, Peminjaman $peminjaman): void
    {
        $reservasi->update([
            'status_reservasi' => self::STATUS_SELESAI,
            'tanggal_selesai' => now(),
            'batas_ambil' => null,
            'id_peminjaman' => $peminjaman->id_peminjaman,
        ]);
    }

    public function hasActiveLoan(string $idAnggota, string $idBuku): bool
    {
        return DetailPeminjaman::query()
            ->where('id_buku', $idBuku)
            ->whereDoesntHave('detailPengembalian')
            ->whereHas('peminjaman', function ($query) use ($idAnggota) {
                $query->where('id_anggota', $idAnggota)
                    ->whereIn('status_peminjaman', self::LOAN_ACTIVE_STATUSES);
            })
            ->exists();
    }

    public function hasActiveReservation(string $idAnggota, string $idBuku): bool
    {
        return Reservasi::query()
            ->where('id_anggota', $idAnggota)
            ->where('id_buku', $idBuku)
            ->whereIn('status_reservasi', self::ACTIVE_STATUSES)
            ->exists();
    }

    public function hasWaitingReservation(string $idBuku): bool
    {
        return Reservasi::query()
            ->where('id_buku', $idBuku)
            ->where('status_reservasi', self::STATUS_MENUNGGU)
            ->exists();
    }

    public function maxActiveItems(): int
    {
        return LibrarySettings::maksimalBukuPerAnggota();
    }

    public function activeItemCount(string $idAnggota): int
    {
        $activeLoans = DetailPeminjaman::query()
            ->whereDoesntHave('detailPengembalian')
            ->whereHas('peminjaman', function ($query) use ($idAnggota) {
                $query->where('id_anggota', $idAnggota)
                    ->whereIn('status_peminjaman', self::LOAN_ACTIVE_STATUSES);
            })
            ->count();

        $activeReservations = Reservasi::query()
            ->where('id_anggota', $idAnggota)
            ->whereIn('status_reservasi', self::ACTIVE_STATUSES)
            ->count();

        return $activeLoans + $activeReservations;
    }

    public function activeItemCountExcludingLoan(string $idAnggota, string $excludePeminjamanId): int
    {
        $activeLoans = DetailPeminjaman::query()
            ->where('id_peminjaman', '!=', $excludePeminjamanId)
            ->whereDoesntHave('detailPengembalian')
            ->whereHas('peminjaman', function ($query) use ($idAnggota) {
                $query->where('id_anggota', $idAnggota)
                    ->whereIn('status_peminjaman', self::LOAN_ACTIVE_STATUSES);
            })
            ->count();

        $activeReservations = Reservasi::query()
            ->where('id_anggota', $idAnggota)
            ->whereIn('status_reservasi', self::ACTIVE_STATUSES)
            ->count();

        return $activeLoans + $activeReservations;
    }

    public function dendaBelumLunas(string $idAnggota): float
    {
        return (float) Denda::query()
            ->where('status_pembayaran', 'Belum Lunas')
            ->whereHas('pengembalian.peminjaman', function ($query) use ($idAnggota) {
                $query->where('id_anggota', $idAnggota);
            })
            ->sum('total_denda');
    }

    /**
     * Build queue position, total queue count, and earliest return date for waiting reservations.
     *
     * @param  Collection<int, Reservasi>  $items
     * @return array<string, array{posisi_antrean: int|null, jumlah_antrean: int, estimasi_tersedia: string|null}>
     */
    public function queueMetadataFor(Collection $items): array
    {
        $waitingBookIds = $items
            ->where('status_reservasi', self::STATUS_MENUNGGU)
            ->pluck('id_buku')
            ->filter()
            ->unique()
            ->values();

        if ($waitingBookIds->isEmpty()) {
            return [];
        }

        $queuesByBook = Reservasi::query()
            ->whereIn('id_buku', $waitingBookIds)
            ->where('status_reservasi', self::STATUS_MENUNGGU)
            ->orderBy('tanggal_reservasi')
            ->orderBy('id_reservasi')
            ->get()
            ->groupBy('id_buku');

        $earliestReturns = DetailPeminjaman::query()
            ->with('peminjaman')
            ->whereIn('id_buku', $waitingBookIds)
            ->whereDoesntHave('detailPengembalian')
            ->whereHas('peminjaman', function ($query) {
                $query->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian']);
            })
            ->get()
            ->groupBy('id_buku')
            ->map(function (Collection $details): ?string {
                $earliest = $details
                    ->map(fn (DetailPeminjaman $d) => $d->peminjaman?->tanggal_jatuh_tempo)
                    ->filter()
                    ->sort()
                    ->first();

                return $earliest?->toDateString();
            });

        $meta = [];

        foreach ($items as $reservasi) {
            if ($reservasi->status_reservasi !== self::STATUS_MENUNGGU) {
                continue;
            }

            $queue = $queuesByBook->get($reservasi->id_buku, collect())->values();
            $index = $queue->search(fn (Reservasi $row) => $row->id_reservasi === $reservasi->id_reservasi);

            $meta[$reservasi->id_reservasi] = [
                'posisi_antrean' => $index === false ? null : $index + 1,
                'jumlah_antrean' => $queue->count(),
                'estimasi_tersedia' => $earliestReturns->get($reservasi->id_buku),
            ];
        }

        return $meta;
    }

    public function calculateHoldDeadline(?Carbon $from = null): Carbon
    {
        $deadline = ($from ?? now())->copy()->addHours(self::HOLD_HOURS);

        // Perpustakaan tutup pada hari Minggu sehingga batas ambil digeser ke Senin.
        if ($deadline->isSunday()) {
            $deadline->addDay();
        }

        return $deadline;
    }

    private function expireBookLocked(Buku $buku, Carbon $now): int
    {
        $expired = Reservasi::query()
            ->where('id_buku', $buku->id_buku)
            ->where('status_reservasi', self::STATUS_TERSEDIA)
            ->where(function ($query) use ($now) {
                $query->where(function ($query) use ($now) {
                    $query->whereNotNull('batas_ambil')
                        ->where('batas_ambil', '<=', $now);
                })->orWhere(function ($query) use ($now) {
                    $query->whereNull('batas_ambil')
                        ->where('tanggal_reservasi', '<=', $now->copy()->subHours(self::HOLD_HOURS));
                });
            })
            ->lockForUpdate()
            ->get();

        foreach ($expired as $reservasi) {
            $reservasi->update([
                'status_reservasi' => self::STATUS_BATAL,
                'alasan_batal' => 'Kedaluwarsa',
                'batas_ambil' => null,
            ]);

            $buku->increment('stok_tersedia');
        }

        if ($expired->isNotEmpty()) {
            $buku->refresh();
        }

        return $expired->count();
    }

    private function syncBookLocked(Buku $buku): int
    {
        $promoted = 0;

        $pendingDirectLoanQty = (int) DetailPeminjaman::query()
            ->where('id_buku', $buku->id_buku)
            ->whereHas('peminjaman', function ($query) {
                $query->where('status_peminjaman', 'Menunggu');
            })
            ->sum('jumlah');

        while (((int) $buku->stok_tersedia - $pendingDirectLoanQty) > 0) {
            $reservasi = Reservasi::query()
                ->where('id_buku', $buku->id_buku)
                ->where('status_reservasi', self::STATUS_MENUNGGU)
                ->orderBy('tanggal_reservasi')
                ->orderBy('id_reservasi')
                ->lockForUpdate()
                ->first();

            if ($reservasi === null) {
                break;
            }

            $anggota = Anggota::query()->find($reservasi->id_anggota);

            if ($anggota === null || ! $anggota->status_aktif) {
                $reservasi->update([
                    'status_reservasi' => self::STATUS_BATAL,
                    'alasan_batal' => 'Anggota tidak aktif',
                ]);

                continue;
            }

            if ($this->hasActiveLoan($reservasi->id_anggota, $buku->id_buku)) {
                $reservasi->update([
                    'status_reservasi' => self::STATUS_BATAL,
                    'alasan_batal' => 'Sudah memiliki pinjaman aktif',
                ]);

                continue;
            }

            $reservasi->update([
                'status_reservasi' => self::STATUS_TERSEDIA,
                'batas_ambil' => $this->calculateHoldDeadline(now()),
                'alasan_batal' => null,
                'tanggal_selesai' => null,
            ]);

            $buku->decrement('stok_tersedia');
            $buku->refresh();
            $promoted++;
        }

        return $promoted;
    }

    private function nextId(): string
    {
        $seq = ((int) Reservasi::query()
            ->whereDate('tanggal_reservasi', now()->toDateString())
            ->count()) + 1;

        do {
            $id = 'RSV-'.now()->format('Ymd').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (Reservasi::query()->whereKey($id)->exists());

        return $id;
    }
}
