<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Reservasi;
use App\Services\ReservationService;
use App\Support\IdGenerator;
use App\Support\LibrarySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SirkulasiController extends Controller
{
    public function index(Request $request, ReservationService $reservations): View
    {
        $reservations->expireDue();

        $search = trim((string) $request->query('q', ''));
        $searchBuku = trim((string) $request->query('buku', ''));
        $scanKembali = trim((string) $request->query('kembali', ''));
        $reservasiDipilihId = trim((string) $request->query('reservasi', ''));

        $anggota = null;
        $anggotaTidakDitemukan = false;

        if ($search !== '') {
            $anggota = Anggota::query()
                ->whereRaw('LOWER(nim_nidn) = ?', [Str::lower($search)])
                ->orWhereLike('nama_lengkap', '%'.$search.'%')
                ->orderBy('nama_lengkap')
                ->first();

            if ($anggota !== null) {
                session(['sirkulasi.anggota_id' => $anggota->id_anggota]);
            } else {
                session()->forget('sirkulasi.anggota_id');
                $anggotaTidakDitemukan = true;
            }
        } elseif (session()->has('sirkulasi.anggota_id')) {
            $anggota = Anggota::find(session('sirkulasi.anggota_id'));
        }

        $pinjamanAktif = collect();
        $riwayatPeminjaman = collect();
        $bukuUntukKembali = collect();
        $daftarDenda = collect();
        $dendaBelumLunas = 0;
        $aktifCount = 0;

        if ($anggota !== null) {
            $riwayatPeminjaman = Peminjaman::query()
                ->with(['details.buku', 'details.detailPengembalian.pengembalian'])
                ->where('id_anggota', $anggota->id_anggota)
                ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
                ->orderByDesc('tanggal_pinjam')
                ->orderByDesc('id_peminjaman')
                ->paginate(10)
                ->appends($request->query());

            $pinjamanAktif = Peminjaman::query()
                ->with(['details.buku', 'details.detailPengembalian'])
                ->where('id_anggota', $anggota->id_anggota)
                ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
                ->orderByDesc('tanggal_pinjam')
                ->get();

            $bukuUntukKembali = DetailPeminjaman::query()
                ->with(['buku', 'peminjaman'])
                ->whereHas('peminjaman', function ($query) use ($anggota) {
                    $query->where('id_anggota', $anggota->id_anggota)
                        ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian']);
                })
                ->whereDoesntHave('detailPengembalian')
                ->when($scanKembali !== '', function ($query) use ($scanKembali) {
                    $query->whereHas('buku', function ($bukuQuery) use ($scanKembali) {
                        $bukuQuery->where('id_buku', $scanKembali)
                            ->orWhere('isbn', $scanKembali)
                            ->orWhereLike('judul_buku', '%'.$scanKembali.'%');
                    });
                })
                ->orderBy('id_detail_peminjaman')
                ->get();

            $daftarDenda = Denda::query()
                ->with(['pengembalian.peminjaman.details.buku'])
                ->whereHas('pengembalian.peminjaman', function ($query) use ($anggota) {
                    $query->where('id_anggota', $anggota->id_anggota);
                })
                ->orderByRaw("CASE WHEN status_pembayaran = 'Belum Lunas' THEN 0 ELSE 1 END")
                ->orderByDesc('id_denda')
                ->get();

            $dendaBelumLunas = (float) $daftarDenda
                ->where('status_pembayaran', 'Belum Lunas')
                ->sum('total_denda');

            $aktifCount = $reservations->activeItemCount($anggota->id_anggota);
        }

        $bukuList = Buku::query()
            ->where('stok_tersedia', '>', 0)
            ->when($searchBuku !== '', function ($query) use ($searchBuku) {
                $query->where(function ($nested) use ($searchBuku) {
                    $nested->whereLike('id_buku', '%'.$searchBuku.'%')
                        ->orWhereLike('isbn', '%'.$searchBuku.'%')
                        ->orWhereLike('judul_buku', '%'.$searchBuku.'%');
                });
            })
            ->when($searchBuku !== '', function ($query) use ($searchBuku) {
                $query->orderByRaw('CASE WHEN id_buku = ? OR isbn = ? THEN 0 ELSE 1 END', [$searchBuku, $searchBuku]);
            })
            ->orderBy('judul_buku')
            ->limit(8)
            ->get();

        $pengajuanPinjam = Peminjaman::query()
            ->with(['anggota', 'details.buku'])
            ->where('status_peminjaman', 'Menunggu')
            ->orderBy('tanggal_pinjam')
            ->orderBy('id_peminjaman')
            ->get();

        $reservasiSiap = collect();

        if ($anggota !== null) {
            $reservasiSiap = Reservasi::query()
                ->with('buku')
                ->where('id_anggota', $anggota->id_anggota)
                ->where('status_reservasi', ReservationService::STATUS_TERSEDIA)
                ->orderBy('batas_ambil')
                ->orderBy('tanggal_reservasi')
                ->get();
        }

        $semuaReservasiSiap = Reservasi::query()
            ->with(['anggota', 'buku'])
            ->where('status_reservasi', ReservationService::STATUS_TERSEDIA)
            ->orderBy('batas_ambil')
            ->orderBy('tanggal_reservasi')
            ->get();

        $antreanReservasi = Reservasi::query()
            ->with(['anggota', 'buku'])
            ->where('status_reservasi', ReservationService::STATUS_MENUNGGU)
            ->orderBy('tanggal_reservasi')
            ->orderBy('id_reservasi')
            ->get();

        return view('petugas.sirkulasi', [
            'anggota' => $anggota,
            'search' => $search,
            'searchBuku' => $searchBuku,
            'scanKembali' => $scanKembali,
            'anggotaTidakDitemukan' => $anggotaTidakDitemukan,
            'riwayatPeminjaman' => $riwayatPeminjaman,
            'pinjamanAktif' => $pinjamanAktif,
            'bukuUntukKembali' => $bukuUntukKembali,
            'daftarDenda' => $daftarDenda,
            'dendaBelumLunas' => $dendaBelumLunas,
            'aktifCount' => $aktifCount,
            'maxBuku' => $reservations->maxActiveItems(),
            'durasiDefault' => LibrarySettings::durasiPinjamReguler(),
            'batasPerpanjangan' => LibrarySettings::batasPerpanjangan(),
            'dendaKerusakanDefault' => LibrarySettings::dendaKerusakan(),
            'dendaKehilanganDefault' => LibrarySettings::dendaKehilangan(),
            'opsiMetodeBayar' => $this->opsiMetodePembayaran(),
            'bukuList' => $bukuList,
            'reservasiSiap' => $reservasiSiap,
            'reservasiDipilihId' => $reservasiDipilihId,
            'semuaReservasiSiap' => $semuaReservasiSiap,
            'semuaReservasiSiapCount' => $semuaReservasiSiap->count(),
            'antreanReservasi' => $antreanReservasi,
            'antreanReservasiCount' => $antreanReservasi->count(),
            'pengajuanPinjam' => $pengajuanPinjam,
            'pengajuanPinjamCount' => $pengajuanPinjam->count(),
        ]);
    }

    public function pinjam(Request $request, ReservationService $reservations): RedirectResponse
    {
        $validated = $request->validate([
            'id_anggota' => ['required', 'string', 'exists:anggota,id_anggota'],
            'id_buku' => ['required', 'string', 'exists:buku,id_buku'],
            'id_reservasi' => ['nullable', 'string', 'exists:reservasi,id_reservasi'],
            'durasi_hari' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $durasiHari = (int) ($validated['durasi_hari'] ?? LibrarySettings::durasiPinjamReguler());

        $anggota = Anggota::findOrFail($validated['id_anggota']);
        $redirect = redirect()->route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]);

        if (! $anggota->status_aktif) {
            return $redirect->with('error', 'Anggota tidak aktif. Peminjaman tidak dapat diproses.');
        }

        if ($this->dendaBelumLunas($anggota->id_anggota) > 0) {
            return $redirect->with('error', 'Anggota masih memiliki denda belum lunas. Selesaikan denda terlebih dahulu.');
        }

        $reservations->expireDue();
        $reservations->syncBook($validated['id_buku']);

        try {
            $hasil = IdGenerator::withUniqueRetry(function () use ($validated, $anggota, $reservations, $durasiHari) {
                return DB::transaction(function () use ($validated, $anggota, $reservations, $durasiHari) {
                    $buku = Buku::query()
                        ->whereKey($validated['id_buku'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    $reservasi = null;

                    if (($validated['id_reservasi'] ?? null) !== null) {
                        $reservasi = Reservasi::query()
                            ->whereKey($validated['id_reservasi'])
                            ->lockForUpdate()
                            ->first();

                        if (
                            $reservasi === null
                            || $reservasi->id_anggota !== $anggota->id_anggota
                            || $reservasi->id_buku !== $buku->id_buku
                        ) {
                            throw ValidationException::withMessages([
                                'id_reservasi' => 'Reservasi tidak ditemukan untuk anggota dan buku ini.',
                            ]);
                        }
                    } else {
                        $reservasi = Reservasi::query()
                            ->where('id_anggota', $anggota->id_anggota)
                            ->where('id_buku', $buku->id_buku)
                            ->where('status_reservasi', ReservationService::STATUS_TERSEDIA)
                            ->lockForUpdate()
                            ->first();
                    }

                    if ($reservasi !== null) {
                        if ($reservasi->status_reservasi !== ReservationService::STATUS_TERSEDIA) {
                            throw ValidationException::withMessages([
                                'id_reservasi' => 'Reservasi ini belum siap diambil.',
                            ]);
                        }

                        if ($reservasi->batas_ambil !== null && $reservasi->batas_ambil->lte(now())) {
                            throw ValidationException::withMessages([
                                'id_reservasi' => 'Reservasi sudah kedaluwarsa. Muat ulang halaman.',
                            ]);
                        }
                    } else {
                        $masihAntre = Reservasi::query()
                            ->where('id_anggota', $anggota->id_anggota)
                            ->where('id_buku', $buku->id_buku)
                            ->where('status_reservasi', ReservationService::STATUS_MENUNGGU)
                            ->exists();

                        if ($masihAntre) {
                            throw ValidationException::withMessages([
                                'id_buku' => 'Buku ini masih dalam antrean reservasi anggota tersebut.',
                            ]);
                        }

                        if ($buku->stok_tersedia < 1) {
                            throw ValidationException::withMessages([
                                'id_buku' => 'Stok buku habis. Pilih koleksi lain.',
                            ]);
                        }

                        $maxBuku = $reservations->maxActiveItems();
                        if ($reservations->activeItemCount($anggota->id_anggota) >= $maxBuku) {
                            throw ValidationException::withMessages([
                                'id_buku' => 'Batas maksimal '.$maxBuku.' buku aktif (pinjaman berjalan/pengajuan dan reservasi aktif) telah tercapai.',
                            ]);
                        }
                    }

                    $sedangDipinjam = DetailPeminjaman::query()
                        ->where('id_buku', $buku->id_buku)
                        ->whereDoesntHave('detailPengembalian')
                        ->whereHas('peminjaman', function ($query) use ($anggota) {
                            $query->where('id_anggota', $anggota->id_anggota)
                                ->whereIn('status_peminjaman', ['Menunggu', 'Dipinjam', 'Sebagian']);
                        })
                        ->exists();

                    if ($sedangDipinjam) {
                        throw ValidationException::withMessages([
                            'id_buku' => 'Buku ini masih diproses atau dipinjam oleh anggota tersebut.',
                        ]);
                    }

                    $peminjaman = Peminjaman::create([
                        'id_peminjaman' => IdGenerator::next('peminjaman', 'id_peminjaman', 'TRX-P-'.now()->format('Ymd').'-', 3),
                        'id_anggota' => $anggota->id_anggota,
                        'id_petugas' => auth('petugas')->id(),
                        'tanggal_pinjam' => now()->toDateString(),
                        'tanggal_jatuh_tempo' => now()->addDays($durasiHari)->toDateString(),
                        'jumlah_perpanjangan' => 0,
                        'durasi_hari' => $durasiHari,
                        'status_peminjaman' => 'Dipinjam',
                    ]);

                    DetailPeminjaman::create([
                        'id_detail_peminjaman' => IdGenerator::next('detail_peminjaman', 'id_detail_peminjaman', 'DP-'.now()->format('Ymd').'-', 4),
                        'id_peminjaman' => $peminjaman->id_peminjaman,
                        'id_buku' => $buku->id_buku,
                        'jumlah' => 1,
                    ]);

                    if ($reservasi !== null) {
                        $reservations->complete($reservasi, $peminjaman);
                    } else {
                        $buku->decrement('stok_tersedia');
                    }

                    return [
                        'peminjaman' => $peminjaman,
                        'reservasi' => $reservasi,
                    ];
                });
            });
        } catch (ValidationException $exception) {
            return $redirect->withErrors($exception->errors())->withInput();
        }

        $peminjaman = $hasil['peminjaman'];
        LogAktivitas::catat(
            'sirkulasi',
            'Peminjaman Buku Dicatat',
            $anggota->nama_lengkap.' ('.$anggota->nim_nidn.') meminjam 1 buku selama '.$durasiHari.' hari.',
            auth('petugas')->user()?->nama_petugas ?? 'Petugas',
            $peminjaman->id_peminjaman,
        );

        $pesan = 'Peminjaman '.$peminjaman->id_peminjaman.' berhasil dicatat. Jatuh tempo '.$peminjaman->tanggal_jatuh_tempo->format('d M Y').'.';

        if ($hasil['reservasi'] !== null) {
            $pesan .= ' Reservasi '.$hasil['reservasi']->id_reservasi.' selesai.';
        }

        return $redirect->with('status', $pesan);
    }

    public function kembali(Request $request, ReservationService $reservations): RedirectResponse
    {
        $validated = $request->validate([
            'id_detail_peminjaman' => ['required', 'string', 'exists:detail_peminjaman,id_detail_peminjaman'],
            'kondisi_buku' => ['nullable', Rule::in(['Baik', 'Rusak', 'Hilang'])],
            'denda_kondisi' => ['nullable', 'numeric', 'min:0'],
        ]);

        $kondisiBuku = $validated['kondisi_buku'] ?? 'Baik';
        $dendaKondisi = match ($kondisiBuku) {
            'Rusak' => $request->filled('denda_kondisi') ? (float) $validated['denda_kondisi'] : LibrarySettings::dendaKerusakan(),
            'Hilang' => $request->filled('denda_kondisi') ? (float) $validated['denda_kondisi'] : LibrarySettings::dendaKehilangan(),
            default => 0.0,
        };

        $reservations->expireDue();

        $detail = DetailPeminjaman::query()
            ->with(['peminjaman.anggota', 'buku', 'detailPengembalian'])
            ->findOrFail($validated['id_detail_peminjaman']);

        $anggota = $detail->peminjaman->anggota;
        $redirect = redirect()->route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]);

        if ($detail->detailPengembalian !== null) {
            return $redirect->with('error', 'Buku ini sudah dikembalikan sebelumnya.');
        }

        if (! $detail->peminjaman->isActive()) {
            return $redirect->with('error', 'Transaksi peminjaman ini sudah selesai.');
        }

        $hariTerlambat = 0;
        $hariDenda = 0;
        $tarifHarian = LibrarySettings::tarifDendaPerHari();
        $totalDendaTerlambat = 0.0;

        DB::transaction(function () use ($detail, &$hariTerlambat, &$hariDenda, &$totalDendaTerlambat, $tarifHarian, $kondisiBuku, $dendaKondisi, $reservations) {
            $detail = DetailPeminjaman::query()
                ->with(['peminjaman', 'buku'])
                ->whereKey($detail->id_detail_peminjaman)
                ->lockForUpdate()
                ->firstOrFail();

            if ($detail->detailPengembalian()->exists()) {
                throw ValidationException::withMessages([
                    'id_detail_peminjaman' => 'Buku ini sudah dikembalikan sebelumnya.',
                ]);
            }

            $hariIni = now()->startOfDay();
            $jatuhTempo = $detail->peminjaman->tanggal_jatuh_tempo->copy()->startOfDay();
            $hariTerlambat = $jatuhTempo->lt($hariIni) ? (int) $jatuhTempo->diffInDays($hariIni) : 0;
            $toleransi = LibrarySettings::toleransiDropBox();
            $hariDenda = max(0, $hariTerlambat - $toleransi);
            $totalDendaTerlambat = $hariDenda * $tarifHarian;
            $plafonDenda = LibrarySettings::plafonDendaMaksimum();
            if ($plafonDenda > 0) {
                $totalDendaTerlambat = min($totalDendaTerlambat, $plafonDenda);
            }

            $pengembalian = Pengembalian::create([
                'id_pengembalian' => IdGenerator::next('pengembalian', 'id_pengembalian', 'TRX-K-'.now()->format('Ymd').'-', 3),
                'id_peminjaman' => $detail->id_peminjaman,
                'id_petugas' => auth('petugas')->id(),
                'tanggal_kembali' => now()->toDateString(),
            ]);

            DetailPengembalian::create([
                'id_detail_pengembalian' => IdGenerator::next('detail_pengembalian', 'id_detail_pengembalian', 'DK-'.now()->format('Ymd').'-', 4),
                'id_pengembalian' => $pengembalian->id_pengembalian,
                'id_detail_peminjaman' => $detail->id_detail_peminjaman,
                'kondisi_buku' => $kondisiBuku,
            ]);

            if ($hariDenda > 0 && $totalDendaTerlambat > 0) {
                Denda::create([
                    'id_denda' => IdGenerator::next('denda', 'id_denda', 'FNE-'.now()->format('Ymd').'-', 3),
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jenis_denda' => 'Keterlambatan',
                    'hari_terlambat' => $hariDenda,
                    'tarif_per_hari' => $tarifHarian,
                    'total_denda' => $totalDendaTerlambat,
                    'status_pembayaran' => 'Belum Lunas',
                ]);
            }

            if (in_array($kondisiBuku, ['Rusak', 'Hilang'], true) && $dendaKondisi > 0) {
                Denda::create([
                    'id_denda' => IdGenerator::next('denda', 'id_denda', 'FNE-'.now()->format('Ymd').'-', 3),
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jenis_denda' => $kondisiBuku === 'Rusak' ? 'Kerusakan' : 'Kehilangan',
                    'hari_terlambat' => 0,
                    'tarif_per_hari' => 0,
                    'total_denda' => $dendaKondisi,
                    'status_pembayaran' => 'Belum Lunas',
                ]);
            }

            if ($kondisiBuku === 'Hilang') {
                $buku = Buku::query()->whereKey($detail->id_buku)->lockForUpdate()->first();
                if ($buku !== null && (int) $buku->jumlah_total > 0) {
                    $buku->decrement('jumlah_total');
                }
            } else {
                $buku = Buku::query()->whereKey($detail->id_buku)->lockForUpdate()->first();
                if ($buku !== null) {
                    $buku->increment('stok_tersedia');
                }
                $reservations->syncBook($detail->id_buku);
            }

            $sisa = DetailPeminjaman::query()
                ->where('id_peminjaman', $detail->id_peminjaman)
                ->whereDoesntHave('detailPengembalian')
                ->count();

            $detail->peminjaman->update([
                'status_peminjaman' => $sisa === 0 ? 'Selesai' : 'Sebagian',
            ]);
        });

        LogAktivitas::catat(
            'sirkulasi',
            'Pengembalian Buku ('.$kondisiBuku.')',
            $anggota->nama_lengkap.' mengembalikan "'.($detail->buku?->judul_buku ?? $detail->id_buku).'" kondisi '.$kondisiBuku.'.',
            auth('petugas')->user()?->nama_petugas ?? 'Petugas',
            $detail->id_peminjaman,
        );

        $pesan = 'Pengembalian berhasil dicatat (Kondisi: '.$kondisiBuku.').';

        if ($hariDenda > 0 && $totalDendaTerlambat > 0) {
            $pesan .= ' Denda keterlambatan Rp'.number_format($totalDendaTerlambat, 0, ',', '.').' ('.$hariDenda.' hari, terlambat '.$hariTerlambat.' hari).';
        } elseif ($hariTerlambat > 0) {
            $pesan .= ' Tidak ada denda keterlambatan (masih dalam toleransi drop box '.$hariTerlambat.' hari).';
        }

        if (in_array($kondisiBuku, ['Rusak', 'Hilang'], true) && $dendaKondisi > 0) {
            $labelKondisi = $kondisiBuku === 'Rusak' ? 'kerusakan' : 'kehilangan';
            $pesan .= ' Denda '.$labelKondisi.' Rp'.number_format($dendaKondisi, 0, ',', '.').'.';
        }

        return $redirect->with('status', $pesan);
    }

    public function lunasiDenda(Request $request, Denda $denda): RedirectResponse
    {
        $validated = $request->validate([
            'metode_pembayaran' => ['required', Rule::in($this->opsiMetodePembayaran())],
        ]);

        $denda->load('pengembalian.peminjaman.anggota');
        $anggota = $denda->pengembalian?->peminjaman?->anggota;
        $redirect = $anggota !== null
            ? redirect()->route('petugas.sirkulasi', ['q' => $anggota->nim_nidn])
            : back();

        $result = DB::transaction(function () use ($denda, $validated, $anggota) {
            $locked = Denda::query()->whereKey($denda->id_denda)->lockForUpdate()->firstOrFail();

            if ($locked->status_pembayaran === 'Lunas') {
                return [
                    'ok' => false,
                    'message' => 'Denda '.$locked->id_denda.' sudah berstatus Lunas.',
                ];
            }

            $locked->update([
                'status_pembayaran' => 'Lunas',
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'tanggal_pembayaran' => now()->toDateString(),
            ]);

            LogAktivitas::catat(
                'sirkulasi',
                'Pembayaran Denda '.$validated['metode_pembayaran'],
                ($anggota?->nama_lengkap ?? 'Anggota').' melunasi denda '.$locked->id_denda.' sebesar Rp'.number_format((float) $locked->total_denda, 0, ',', '.').'.',
                auth('petugas')->user()?->nama_petugas ?? 'Petugas',
                $locked->id_denda,
            );

            return [
                'ok' => true,
                'message' => 'Denda '.$locked->id_denda.' sebesar Rp'.number_format((float) $locked->total_denda, 0, ',', '.').' berhasil dilunasi via '.$validated['metode_pembayaran'].'.',
            ];
        });

        return $redirect->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function selesai(): RedirectResponse
    {
        session()->forget('sirkulasi.anggota_id');

        return redirect()->route('petugas.sirkulasi')->with('status', 'Layanan meja selesai. Siap menerima anggota berikutnya.');
    }

    public function approveLoan(string $peminjaman, ReservationService $reservations): RedirectResponse
    {
        $reservations->expireDue();

        $record = Peminjaman::query()->whereKey($peminjaman)->first();

        if ($record === null || $record->status_peminjaman !== 'Menunggu') {
            return back()->with('error', 'Pengajuan peminjaman tidak ditemukan atau sudah diproses.');
        }

        try {
            DB::transaction(function () use ($record, $reservations) {
                $record = Peminjaman::query()
                    ->with('details')
                    ->whereKey($record->id_peminjaman)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($record->status_peminjaman !== 'Menunggu') {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Pengajuan ini sudah diproses sebelumnya.',
                    ]);
                }

                $anggota = Anggota::find($record->id_anggota);

                if ($anggota === null || ! $anggota->status_aktif) {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Anggota tidak aktif. Peminjaman tidak dapat disetujui.',
                    ]);
                }

                if ($reservations->dendaBelumLunas($anggota->id_anggota) > 0) {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Anggota masih memiliki denda belum lunas. Selesaikan denda terlebih dahulu.',
                    ]);
                }

                $maxBuku = $reservations->maxActiveItems();
                $jumlahBukuPengajuan = (int) $record->details->sum('jumlah');
                $aktifLainnya = $reservations->activeItemCountExcludingLoan($anggota->id_anggota, $record->id_peminjaman);

                if ($aktifLainnya + $jumlahBukuPengajuan > $maxBuku) {
                    throw ValidationException::withMessages([
                        'peminjaman' => 'Batas maksimal '.$maxBuku.' buku aktif untuk anggota ini terlampaui.',
                    ]);
                }

                foreach ($record->details as $detail) {
                    $buku = Buku::query()
                        ->whereKey($detail->id_buku)
                        ->lockForUpdate()
                        ->first();

                    if ($buku === null) {
                        throw ValidationException::withMessages([
                            'peminjaman' => 'Buku pada pengajuan tidak ditemukan.',
                        ]);
                    }

                    if ($buku->stok_tersedia < $detail->jumlah) {
                        throw ValidationException::withMessages([
                            'peminjaman' => 'Stok buku "'.$buku->judul_buku.'" tidak mencukupi untuk disetujui.',
                        ]);
                    }

                    $buku->decrement('stok_tersedia', $detail->jumlah);
                }

                $durasiHari = max(1, (int) ($record->durasi_hari ?? LibrarySettings::durasiPinjamReguler()));

                $record->update([
                    'id_petugas' => auth('petugas')->id(),
                    'tanggal_pinjam' => now()->toDateString(),
                    'tanggal_jatuh_tempo' => now()->addDays($durasiHari)->toDateString(),
                    'status_peminjaman' => 'Dipinjam',
                ]);
            });
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        LogAktivitas::catat(
            'sirkulasi',
            'ACC Pinjam Langsung',
            'Pengajuan '.$peminjaman.' disetujui.',
            auth('petugas')->user()?->nama_petugas ?? 'Petugas',
            $peminjaman,
        );

        $jatuhTempo = $record->fresh()->tanggal_jatuh_tempo;

        return back()->with('status', 'Peminjaman '.$peminjaman.' disetujui. Jatuh tempo '.$jatuhTempo->format('d M Y').'.');
    }

    public function renewLoan(Request $request, Peminjaman $peminjaman, ReservationService $reservations): RedirectResponse
    {
        $validated = $request->validate([
            'hari' => ['nullable', 'integer', 'min:1', 'max:7'],
        ]);

        $hari = (int) ($validated['hari'] ?? 7);

        try {
            $result = DB::transaction(function () use ($peminjaman, $reservations, $hari) {
                $reservations->expireDue();

                $locked = Peminjaman::query()
                    ->with(['anggota', 'details.buku', 'details.detailPengembalian'])
                    ->whereKey($peminjaman->id_peminjaman)
                    ->lockForUpdate()
                    ->firstOrFail();

                $anggota = $locked->anggota;
                $redirectNim = $anggota?->nim_nidn;

                if (! $locked->isActive()) {
                    return ['ok' => false, 'redirect_nim' => $redirectNim, 'message' => 'Peminjaman tidak aktif sehingga tidak dapat diperpanjang.'];
                }

                if ($locked->isOverdue()) {
                    return ['ok' => false, 'redirect_nim' => $redirectNim, 'message' => 'Peminjaman sudah terlambat dan tidak dapat diperpanjang.'];
                }

                if ($this->dendaBelumLunas($locked->id_anggota) > 0) {
                    return ['ok' => false, 'redirect_nim' => $redirectNim, 'message' => 'Anggota masih memiliki denda belum lunas.'];
                }

                $batasPerpanjangan = LibrarySettings::batasPerpanjangan();
                if ($batasPerpanjangan < 1 || (int) $locked->jumlah_perpanjangan >= $batasPerpanjangan) {
                    return ['ok' => false, 'redirect_nim' => $redirectNim, 'message' => 'Batas perpanjangan ('.$batasPerpanjangan.' kali) sudah tercapai.'];
                }

                foreach ($locked->details as $detail) {
                    if ($detail->detailPengembalian === null && $reservations->hasWaitingReservation($detail->id_buku)) {
                        $judul = $detail->buku?->judul_buku ?? $detail->id_buku;

                        return ['ok' => false, 'redirect_nim' => $redirectNim, 'message' => 'Buku "'.$judul.'" sedang direservasi anggota lain sehingga tidak dapat diperpanjang.'];
                    }
                }

                $locked->update([
                    'tanggal_jatuh_tempo' => $locked->tanggal_jatuh_tempo->copy()->addDays($hari),
                    'jumlah_perpanjangan' => (int) $locked->jumlah_perpanjangan + 1,
                ]);

                LogAktivitas::catat(
                    'sirkulasi',
                    'Perpanjangan Peminjaman',
                    ($anggota?->nama_lengkap ?? 'Anggota').' memperpanjang '.$locked->id_peminjaman.' (+'.$hari.' hari).',
                    auth('petugas')->user()?->nama_petugas ?? 'Petugas',
                    $locked->id_peminjaman,
                );

                return [
                    'ok' => true,
                    'redirect_nim' => $redirectNim,
                    'message' => 'Peminjaman '.$locked->id_peminjaman.' diperpanjang +'.$hari.' hari. Jatuh tempo baru '.$locked->fresh()->tanggal_jatuh_tempo->format('d M Y').'.',
                ];
            });
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        $redirect = $result['redirect_nim'] !== null
            ? redirect()->route('petugas.sirkulasi', ['q' => $result['redirect_nim']])
            : back();

        return $redirect->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function rejectLoan(string $peminjaman, ReservationService $reservations): RedirectResponse
    {
        $result = DB::transaction(function () use ($peminjaman, $reservations) {
            $record = Peminjaman::query()
                ->with('details')
                ->whereKey($peminjaman)
                ->lockForUpdate()
                ->first();

            if ($record === null || $record->status_peminjaman !== 'Menunggu') {
                return ['ok' => false, 'message' => 'Pengajuan peminjaman tidak ditemukan atau sudah diproses.'];
            }

            $record->update(['status_peminjaman' => 'Ditolak']);

            return [
                'ok' => true,
                'message' => 'Pengajuan peminjaman '.$peminjaman.' ditolak.',
                'book_ids' => $record->details->pluck('id_buku')->all(),
            ];
        });

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        foreach ($result['book_ids'] as $bookId) {
            $reservations->syncBook($bookId);
        }

        return back()->with('status', $result['message']);
    }

    public function cancelReservation(Reservasi $reservasi, ReservationService $reservations): RedirectResponse
    {
        try {
            $reservations->cancel($reservasi, 'Dibatalkan petugas');
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return back()->with('status', 'Reservasi '.$reservasi->id_reservasi.' dibatalkan.');
    }

    private function opsiMetodePembayaran(): array
    {
        return match (LibrarySettings::metodePembayaran()) {
            'QRIS saja' => ['QRIS'],
            'Tunai saja' => ['Tunai'],
            'Transfer bank' => ['Transfer bank'],
            default => ['Tunai', 'QRIS'],
        };
    }

    private function dendaBelumLunas(string $idAnggota): float
    {
        return (float) Denda::query()
            ->where('status_pembayaran', 'Belum Lunas')
            ->whereHas('pengembalian.peminjaman', function ($query) use ($idAnggota) {
                $query->where('id_anggota', $idAnggota);
            })
            ->sum('total_denda');
    }
}
