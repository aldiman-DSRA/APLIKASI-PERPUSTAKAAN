<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Support\IdGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SirkulasiController extends Controller
{
    private const HARI_PINJAM = 7;

    private const TARIF_DENDA_PER_HARI = 1000;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $searchBuku = trim((string) $request->query('buku', ''));

        $anggota = null;
        $anggotaTidakDitemukan = false;

        if ($search !== '') {
            $anggota = Anggota::query()
                ->where('nim_nidn', $search)
                ->orWhere('nama_lengkap', 'like', '%'.$search.'%')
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
        $bukuUntukKembali = collect();
        $dendaBelumLunas = 0;

        if ($anggota !== null) {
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
                ->orderBy('id_detail_peminjaman')
                ->get();

            $dendaBelumLunas = (float) Denda::query()
                ->where('status_pembayaran', 'Belum Lunas')
                ->whereHas('pengembalian.peminjaman', function ($query) use ($anggota) {
                    $query->where('id_anggota', $anggota->id_anggota);
                })
                ->sum('total_denda');
        }

        $bukuList = Buku::query()
            ->where('stok_tersedia', '>', 0)
            ->when($searchBuku !== '', function ($query) use ($searchBuku) {
                $query->where(function ($nested) use ($searchBuku) {
                    $nested->where('id_buku', 'like', '%'.$searchBuku.'%')
                        ->orWhere('isbn', 'like', '%'.$searchBuku.'%')
                        ->orWhere('judul_buku', 'like', '%'.$searchBuku.'%');
                });
            })
            ->orderBy('judul_buku')
            ->limit(8)
            ->get();

        return view('petugas.sirkulasi', [
            'anggota' => $anggota,
            'search' => $search,
            'searchBuku' => $searchBuku,
            'anggotaTidakDitemukan' => $anggotaTidakDitemukan,
            'pinjamanAktif' => $pinjamanAktif,
            'bukuUntukKembali' => $bukuUntukKembali,
            'dendaBelumLunas' => $dendaBelumLunas,
            'bukuList' => $bukuList,
        ]);
    }

    public function pinjam(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_anggota' => ['required', 'string', 'exists:anggota,id_anggota'],
            'id_buku' => ['required', 'string', 'exists:buku,id_buku'],
        ]);

        $anggota = Anggota::findOrFail($validated['id_anggota']);
        $redirect = redirect()->route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]);

        if (! $anggota->status_aktif) {
            return $redirect->with('error', 'Anggota tidak aktif. Peminjaman tidak dapat diproses.');
        }

        if ($this->dendaBelumLunas($anggota->id_anggota) > 0) {
            return $redirect->with('error', 'Anggota masih memiliki denda belum lunas. Selesaikan denda terlebih dahulu.');
        }

        try {
            $peminjaman = DB::transaction(function () use ($validated, $anggota) {
                $buku = Buku::query()
                    ->whereKey($validated['id_buku'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($buku->stok_tersedia < 1) {
                    throw ValidationException::withMessages([
                        'id_buku' => 'Stok buku habis. Pilih koleksi lain.',
                    ]);
                }

                $sedangDipinjam = DetailPeminjaman::query()
                    ->where('id_buku', $buku->id_buku)
                    ->whereDoesntHave('detailPengembalian')
                    ->whereHas('peminjaman', function ($query) use ($anggota) {
                        $query->where('id_anggota', $anggota->id_anggota)
                            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian']);
                    })
                    ->exists();

                if ($sedangDipinjam) {
                    throw ValidationException::withMessages([
                        'id_buku' => 'Buku ini masih dipinjam oleh anggota tersebut.',
                    ]);
                }

                $peminjaman = Peminjaman::create([
                    'id_peminjaman' => IdGenerator::next('peminjaman', 'id_peminjaman', 'TRX-P-'.now()->format('Ymd').'-', 3),
                    'id_anggota' => $anggota->id_anggota,
                    'id_petugas' => auth('petugas')->id(),
                    'tanggal_pinjam' => now()->toDateString(),
                    'tanggal_jatuh_tempo' => now()->addDays(self::HARI_PINJAM)->toDateString(),
                    'jumlah_perpanjangan' => 0,
                    'status_peminjaman' => 'Dipinjam',
                ]);

                DetailPeminjaman::create([
                    'id_detail_peminjaman' => IdGenerator::next('detail_peminjaman', 'id_detail_peminjaman', 'DP-'.now()->format('Ymd').'-', 4),
                    'id_peminjaman' => $peminjaman->id_peminjaman,
                    'id_buku' => $buku->id_buku,
                    'jumlah' => 1,
                ]);

                $buku->decrement('stok_tersedia');

                return $peminjaman;
            });
        } catch (ValidationException $exception) {
            return $redirect->withErrors($exception->errors())->withInput();
        }

        return $redirect->with('status', 'Peminjaman '.$peminjaman->id_peminjaman.' berhasil dicatat. Jatuh tempo '.$peminjaman->tanggal_jatuh_tempo->format('d M Y').'.');
    }

    public function kembali(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_detail_peminjaman' => ['required', 'string', 'exists:detail_peminjaman,id_detail_peminjaman'],
        ]);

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

        DB::transaction(function () use ($detail, &$hariTerlambat) {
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
            $jatuhTempo = $detail->peminjaman->tanggal_jatuh_tempo->startOfDay();
            $hariTerlambat = $jatuhTempo->lt($hariIni) ? (int) $jatuhTempo->diffInDays($hariIni) : 0;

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
                'kondisi_buku' => 'Baik',
            ]);

            if ($hariTerlambat > 0) {
                Denda::create([
                    'id_denda' => IdGenerator::next('denda', 'id_denda', 'FNE-'.now()->format('Ymd').'-', 3),
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jenis_denda' => 'Keterlambatan',
                    'hari_terlambat' => $hariTerlambat,
                    'tarif_per_hari' => self::TARIF_DENDA_PER_HARI,
                    'total_denda' => $hariTerlambat * self::TARIF_DENDA_PER_HARI,
                    'status_pembayaran' => 'Belum Lunas',
                ]);
            }

            $detail->buku->increment('stok_tersedia');

            $sisa = DetailPeminjaman::query()
                ->where('id_peminjaman', $detail->id_peminjaman)
                ->whereDoesntHave('detailPengembalian')
                ->count();

            $detail->peminjaman->update([
                'status_peminjaman' => $sisa === 0 ? 'Selesai' : 'Sebagian',
            ]);
        });

        $pesan = 'Pengembalian berhasil dicatat.';

        if ($hariTerlambat > 0) {
            $pesan .= ' Denda keterlambatan Rp'.number_format($hariTerlambat * self::TARIF_DENDA_PER_HARI, 0, ',', '.').' ('.$hariTerlambat.' hari).';
        }

        return $redirect->with('status', $pesan);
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
