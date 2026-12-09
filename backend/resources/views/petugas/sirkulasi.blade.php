@extends('petugas.layouts.app')
@section('title', 'Meja Sirkulasi')
@section('breadcrumb', 'Meja Sirkulasi')

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-pages.css' }}?v=1">
@endpush

@section('content')

{{-- Page head --}}
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Pusat Transaksi Sirkulasi</span>
        <h1 id="page-title">Meja Sirkulasi</h1>
        <p class="page-sub">
            Proses pinjam, kembali, ACC, dan tolak pengajuan
            <span class="page-sub__sep">&bull;</span>
            <span class="status-inline"><span class="dot"></span>RFID &amp; Barcode Siap</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi') }}">Riwayat Transaksi</a>
        <a class="btn btn--primary" href="{{ route('petugas.dashboard') }}">Dashboard Ringkasan</a>
    </div>
</section>

@if (session('status') || session('error') || $errors->any())
    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') || $errors->any() ? '#fecaca' : '#bbf7d0' }};border-radius:10px;background:{{ session('error') || $errors->any() ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') || $errors->any() ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
        @if ($errors->any())
            {{ $errors->first() }}
        @else
            {{ session('status') ?? session('error') }}
        @endif
    </div>
@endif

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Pinjaman Aktif</span>
        <strong class="summary-card__value">{{ $pinjamanAktif->count() }}</strong>
        <span class="summary-card__sub">Transaksi berjalan</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Buku di Tangan</span>
        <strong class="summary-card__value">{{ $bukuUntukKembali->count() }}</strong>
        <span class="summary-card__sub">Siap dikembalikan</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Denda Belum Lunas</span>
        <strong class="summary-card__value">Rp{{ number_format($dendaBelumLunas, 0, ',', '.') }}</strong>
        <span class="summary-card__sub">{{ $anggota ? $anggota->nama_lengkap : 'Belum ada anggota' }}</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Status Anggota</span>
        <strong class="summary-card__value">{{ $anggota ? ($anggota->status_aktif ? 'Aktif' : 'Nonaktif') : '-' }}</strong>
        <span class="summary-card__sub">{{ $anggota ? $anggota->jenis_anggota : 'Scan NIM untuk memulai' }}</span>
    </div>
</div>

{{-- Persetujuan pinjam langsung dari aplikasi mobile --}}
<section class="panel" aria-labelledby="approval-title" style="margin-bottom:20px;">
    <div class="panel__head">
        <div>
            <h2 id="approval-title">Persetujuan Pinjam Langsung</h2>
            <p>Pengajuan dari aplikasi mobile anggota</p>
        </div>
        <span class="tag {{ $pengajuanPinjamCount > 0 ? 'tag--warn' : 'tag--info' }}">{{ $pengajuanPinjamCount }} pengajuan</span>
    </div>

    <div class="table-wrap">
        <table class="data-table data-table--compact" aria-label="Daftar pengajuan peminjaman dari mobile">
            <thead>
                <tr>
                    <th scope="col">Pemustaka</th>
                    <th scope="col">Buku</th>
                    <th scope="col">Diajukan / Masa</th>
                    <th scope="col" class="cell-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengajuanPinjam as $pengajuan)
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row" aria-hidden="true">{{ strtoupper(substr($pengajuan->anggota?->nama_lengkap ?? '?', 0, 2)) }}</span>
                                <div>
                                    <strong>{{ $pengajuan->anggota?->nama_lengkap ?? '-' }}</strong>
                                    <span>{{ $pengajuan->anggota?->nim_nidn ?? '-' }} &bull; {{ $pengajuan->anggota?->jenis_anggota ?? '-' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-time">
                            {{ $pengajuan->details->map(fn ($detail) => $detail->buku?->judul_buku)->filter()->join(', ') ?: '-' }}
                        </td>
                        <td class="cell-time">{{ $pengajuan->tanggal_pinjam->format('d M Y') }} &bull; {{ (int) ($pengajuan->durasi_hari ?? 7) }} hari</td>
                        <td class="cell-actions">
                            <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                                <form method="POST" action="{{ route('petugas.sirkulasi.peminjaman.approve', $pengajuan->id_peminjaman) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--xs btn--primary">ACC</button>
                                </form>
                                <form method="POST" action="{{ route('petugas.sirkulasi.peminjaman.reject', $pengajuan->id_peminjaman) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--xs btn--secondary">Tolak</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <strong>Tidak ada pengajuan pinjam langsung</strong>
                                <span>Pengajuan dari aplikasi mobile akan muncul di sini untuk disetujui.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Daftar global reservasi siap diambil & antrean tunggu --}}
<section class="panel" id="panel-reservasi" aria-labelledby="reservasi-global-title" style="margin-bottom:20px;">
    <div class="panel__head">
        <div>
            <h2 id="reservasi-global-title">Reservasi Siap &amp; Antrean Buku</h2>
            <p>Buku di hold shelf siap diserahkan serta daftar tunggu anggota</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="tag {{ ($semuaReservasiSiapCount ?? 0) > 0 ? 'tag--ok' : 'tag--info' }}">{{ $semuaReservasiSiapCount ?? 0 }} siap diambil</span>
            <span class="tag {{ ($antreanReservasiCount ?? 0) > 0 ? 'tag--warn' : 'tag--info' }}">{{ $antreanReservasiCount ?? 0 }} antrean</span>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table data-table--compact" aria-label="Daftar reservasi aktif">
            <thead>
                <tr>
                    <th scope="col">Pemustaka</th>
                    <th scope="col">Buku</th>
                    <th scope="col">Status / Batas</th>
                    <th scope="col" class="cell-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($semuaReservasiSiap ?? collect())->concat($antreanReservasi ?? collect()) as $reservasiItem)
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row" aria-hidden="true">{{ strtoupper(substr($reservasiItem->anggota?->nama_lengkap ?? '?', 0, 2)) }}</span>
                                <div>
                                    <strong>{{ $reservasiItem->anggota?->nama_lengkap ?? '-' }}</strong>
                                    <span>{{ $reservasiItem->anggota?->nim_nidn ?? '-' }} &bull; {{ $reservasiItem->id_reservasi }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-time">
                            <strong>{{ $reservasiItem->buku?->judul_buku ?? '-' }}</strong><br>
                            <span style="color:var(--color-text-muted);">{{ $reservasiItem->buku?->id_buku ?? '-' }}</span>
                        </td>
                        <td class="cell-time">
                            @if ($reservasiItem->status_reservasi === 'Tersedia')
                                <span class="status status--ok"><span class="dot"></span>Siap Diambil</span><br>
                                <span>Batas: {{ $reservasiItem->batas_ambil ? $reservasiItem->batas_ambil->format('d M Y H:i') : '1x24 jam' }}</span>
                            @else
                                <span class="status status--warn"><span class="dot"></span>Menunggu Antrean</span><br>
                                <span>Diajukan: {{ $reservasiItem->tanggal_reservasi->format('d M Y H:i') }}</span>
                            @endif
                        </td>
                        <td class="cell-actions">
                            <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                                @if ($reservasiItem->status_reservasi === 'Tersedia' && $reservasiItem->anggota)
                                    <a href="{{ route('petugas.sirkulasi', ['q' => $reservasiItem->anggota->nim_nidn, 'reservasi' => $reservasiItem->id_reservasi]) }}" class="btn btn--xs btn--primary">Layani</a>
                                @endif
                                <form method="POST" action="{{ route('petugas.sirkulasi.reservasi.cancel', $reservasiItem->id_reservasi) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--xs btn--secondary">Batalkan</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <strong>Tidak ada reservasi aktif</strong>
                                <span>Reservasi siap diambil dan daftar tunggu dari aplikasi mobile akan tampil di sini.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Pencarian anggota --}}
<section class="panel" aria-labelledby="scan-title" style="margin-bottom:20px;">
    <div class="panel__head">
        <div>
            <h2 id="scan-title">Scan / Cari Anggota</h2>
            <p>Masukkan NIM, NIDN, atau nama pemustaka</p>
        </div>
        <span class="tag tag--info">Langkah 1</span>
    </div>
    <form method="GET" action="{{ route('petugas.sirkulasi') }}" style="display:flex;gap:10px;padding:0 21px 18px;flex-wrap:wrap;">
        <input type="search" name="q" value="{{ $search }}" placeholder="Contoh: 250320574 atau Aldiman" autocomplete="off"
            style="flex:1 1 240px;min-height:42px;padding:0 13px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:12px;outline:0;">
        <button type="submit" class="btn btn--primary">Cari Anggota</button>
        @if ($anggota)
            <a class="btn btn--secondary" href="{{ route('petugas.sirkulasi') }}">Reset</a>
        @endif
    </form>
    @if ($anggotaTidakDitemukan)
        <p style="padding:0 21px 16px;margin:0;color:#b91c1c;font-size:11.5px;font-weight:600;">Anggota tidak ditemukan. Periksa NIM/NIDN atau nama.</p>
    @endif
</section>

@if (! $anggota)
    <section class="panel">
        <div class="empty-state" style="padding:48px 24px;">
            <strong>Belum ada anggota di meja</strong>
            <span>Scan NIM/NIDN pada kolom di atas untuk melihat pinjaman dan memproses transaksi.</span>
        </div>
    </section>
@else
    {{-- Kartu anggota --}}
    <section class="panel" aria-labelledby="member-title" style="margin-bottom:20px;">
        <div class="panel__head">
            <div>
                <h2 id="member-title">Anggota di Meja</h2>
                <p>Validasi identitas sebelum memproses pinjam atau kembali</p>
            </div>
            <span class="tag {{ $anggota->status_aktif ? 'tag--info' : 'tag--warn' }}">
                {{ $anggota->status_aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 21px 20px;flex-wrap:wrap;">
            <div class="serving-person">
                @if ($anggota->fotoUrl())
                    <img src="{{ $anggota->fotoUrl() }}" alt="Foto {{ $anggota->nama_lengkap }}" class="avatar avatar--lg" style="object-fit:cover;">
                @else
                    <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                @endif
                <div>
                    <strong>{{ $anggota->nama_lengkap }}</strong>
                    <span>{{ $anggota->nim_nidn }} &bull; {{ $anggota->program_studi ?: '-' }} &bull; {{ $anggota->jenis_anggota }}</span>
                    <span>{{ $anggota->email ?: 'Email belum diisi' }} &bull; {{ $anggota->no_telepon ?: 'Telepon belum diisi' }}</span>
                </div>
            </div>
            <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                <div class="serving-detail">
                    <span>Kuota Aktif</span>
                    <strong class="{{ ($aktifCount ?? 0) >= ($maxBuku ?? 3) ? '' : 'is-ok' }}">{{ $aktifCount ?? 0 }} / {{ $maxBuku ?? 3 }} buku</strong>
                </div>
                <div class="serving-detail">
                    <span>Pinjaman Aktif</span>
                    <strong>{{ $pinjamanAktif->count() }} transaksi</strong>
                </div>
                <div class="serving-detail">
                    <span>Denda</span>
                    <strong class="{{ $dendaBelumLunas > 0 ? '' : 'is-ok' }}">Rp{{ number_format($dendaBelumLunas, 0, ',', '.') }}</strong>
                </div>
                <form method="POST" action="{{ route('petugas.sirkulasi.selesai') }}">
                    @csrf
                    <button type="submit" class="btn btn--xs btn--secondary">Selesai</button>
                </form>
            </div>
        </div>
    </section>

    @if (($daftarDenda ?? collect())->isNotEmpty())
        <section class="panel" id="panel-denda-anggota" aria-labelledby="denda-anggota-title" style="margin-bottom:20px;{{ $dendaBelumLunas > 0 ? 'border:1px solid #fecaca;background:#fffafa;' : '' }}">
            <div class="panel__head">
                <div>
                    <h2 id="denda-anggota-title">Tagihan Denda Anggota</h2>
                    <p>Lunasi denda belum terbayar agar anggota dapat meminjam atau mereservasi buku kembali</p>
                </div>
                <span class="tag {{ $dendaBelumLunas > 0 ? 'tag--warn' : 'tag--ok' }}">
                    {{ $dendaBelumLunas > 0 ? 'Belum Lunas: Rp'.number_format($dendaBelumLunas, 0, ',', '.') : 'Semua Lunas' }}
                </span>
            </div>

            <div class="table-wrap">
                <table class="data-table data-table--compact" aria-label="Daftar tagihan denda anggota">
                    <thead>
                        <tr>
                            <th>ID Denda</th>
                            <th>Jenis &amp; Buku</th>
                            <th>Rincian</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="cell-right">Pelunasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarDenda as $denda)
                            @php
                                $judulDenda = $denda->pengembalian?->peminjaman?->details?->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ');
                            @endphp
                            <tr>
                                <td style="font-family:monospace;font-size:10.5px;">{{ $denda->id_denda }}</td>
                                <td>
                                    <strong>{{ $denda->jenis_denda }}</strong><br>
                                    <span style="font-size:10.5px;color:var(--color-text-muted);">{{ $judulDenda ?: '-' }}</span>
                                </td>
                                <td class="cell-time">
                                    @if ($denda->jenis_denda === 'Keterlambatan')
                                        {{ $denda->hari_terlambat }} hari &times; Rp{{ number_format((float) $denda->tarif_per_hari, 0, ',', '.') }}
                                    @else
                                        Denda {{ strtolower($denda->jenis_denda) }} koleksi
                                    @endif
                                </td>
                                <td><strong>Rp{{ number_format((float) $denda->total_denda, 0, ',', '.') }}</strong></td>
                                <td>
                                    @if ($denda->status_pembayaran === 'Belum Lunas')
                                        <span class="status status--warn"><span class="dot"></span>Belum Lunas</span>
                                    @else
                                        <span class="status status--ok"><span class="dot"></span>Lunas</span><br>
                                        <span style="font-size:10px;color:var(--color-text-muted);">{{ $denda->metode_pembayaran }} &bull; {{ optional($denda->tanggal_pembayaran)->format('d M Y') }}</span>
                                    @endif
                                </td>
                                <td class="cell-actions">
                                    @if ($denda->status_pembayaran === 'Belum Lunas')
                                        <form method="POST" action="{{ route('petugas.sirkulasi.denda.lunas', $denda->id_denda) }}" style="display:flex;gap:6px;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
                                            @csrf
                                            @php
                                                $opsiMetodeBayar = $opsiMetodeBayar ?? ['Tunai', 'QRIS'];
                                            @endphp
                                            <select name="metode_pembayaran" aria-label="Metode pembayaran denda" style="min-height:30px;padding:0 8px;border:1px solid var(--color-border);border-radius:8px;background:var(--color-surface);font-size:11px;">
                                                @foreach ($opsiMetodeBayar as $metodeItem)
                                                    <option value="{{ $metodeItem }}">{{ $metodeItem }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn--xs btn--primary">Lunasi Denda</button>
                                        </form>
                                    @else
                                        <span style="font-size:10.5px;color:var(--color-text-muted);">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($reservasiSiap->isNotEmpty())
        <section class="panel" id="reservasi-siap" aria-labelledby="reservasi-siap-title" style="margin-bottom:20px;border:1px solid #bbf7d0;background:#f0fdf4;">
            <div class="panel__head">
                <div>
                    <h2 id="reservasi-siap-title">Reservasi Siap Diambil</h2>
                    <p>Buku sudah ditahan untuk anggota ini. Ambil sebelum batas waktu.</p>
                </div>
                <span class="tag tag--ok">{{ $reservasiSiap->count() }} siap</span>
            </div>

            <div class="table-wrap">
                <table class="data-table" aria-label="Reservasi siap diambil">
                    <thead>
                        <tr>
                            <th>Buku</th>
                            <th>Diajukan</th>
                            <th>Batas Ambil</th>
                            <th class="cell-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservasiSiap as $reservasi)
                            <tr @if ($reservasiDipilihId === $reservasi->id_reservasi) style="background:#dcfce7;" @endif>
                                <td>
                                    <div class="person">
                                        <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($reservasi->buku?->judul_buku ?? '?', 0, 2)) }}</span>
                                        <div>
                                            <strong>{{ $reservasi->buku?->judul_buku ?? '-' }}</strong>
                                            <span>{{ $reservasi->id_reservasi }} &bull; {{ $reservasi->buku?->id_buku ?? '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="cell-time">{{ $reservasi->tanggal_reservasi->format('d M Y H:i') }}</td>
                                <td class="cell-time">
                                    <strong>{{ $reservasi->batas_ambil ? $reservasi->batas_ambil->format('d M Y H:i') : '-' }}</strong>
                                </td>
                                <td class="cell-actions">
                                    <div style="display:flex;gap:8px;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
                                        <form method="POST" action="{{ route('petugas.sirkulasi.pinjam') }}" style="display:flex;gap:6px;align-items:center;">
                                            @csrf
                                            <input type="hidden" name="id_anggota" value="{{ $anggota->id_anggota }}">
                                            <input type="hidden" name="id_buku" value="{{ $reservasi->id_buku }}">
                                            <input type="hidden" name="id_reservasi" value="{{ $reservasi->id_reservasi }}">
                                            <select name="durasi_hari" aria-label="Lama pinjam" style="min-height:30px;padding:0 6px;border:1px solid var(--color-border);border-radius:8px;background:var(--color-surface);font-size:11px;">
                                                @php
                                                    $opsiDurasi = collect([3, 7, 14, $durasiDefault ?? 7])->unique()->sort()->values();
                                                @endphp
                                                @foreach ($opsiDurasi as $hari)
                                                    <option value="{{ $hari }}" @selected($hari === ($durasiDefault ?? 7))>{{ $hari }} hari</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn--xs btn--primary">Ambil &amp; Pinjamkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('petugas.sirkulasi.reservasi.cancel', $reservasi->id_reservasi) }}">
                                            @csrf
                                            <button type="submit" class="btn btn--xs btn--secondary">Batalkan</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="dashboard-grid">
        {{-- Kolom kiri: pinjam buku --}}
        <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
            <section class="panel" aria-labelledby="pinjam-title">
                <div class="panel__head">
                    <div>
                        <h2 id="pinjam-title">Pinjam Buku</h2>
                        <p>Scan barcode/ISBN atau cari judul koleksi</p>
                    </div>
                    <span class="tag tag--info">Langkah 2</span>
                </div>

                <form method="GET" action="{{ route('petugas.sirkulasi') }}" style="display:flex;gap:10px;padding:0 21px 16px;flex-wrap:wrap;">
                    <input type="hidden" name="q" value="{{ $anggota->nim_nidn }}">
                    <input type="search" name="buku" value="{{ $searchBuku }}" placeholder="Contoh: BK-000003, ISBN, atau judul..." autocomplete="off"
                        style="flex:1 1 220px;min-height:40px;padding:0 12px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:11.5px;outline:0;">
                    <button type="submit" class="btn btn--secondary">Cari Buku</button>
                </form>

                <div class="table-wrap">
                    <table class="data-table" aria-label="Koleksi tersedia untuk dipinjam">
                        <thead>
                            <tr>
                                <th>Buku</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th class="cell-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bukuList as $buku)
                                @php
                                    $reservasiBuku = $reservasiSiap->firstWhere('id_buku', $buku->id_buku);
                                    $opsiDurasi = collect([3, 7, 14, $durasiDefault ?? 7])->unique()->sort()->values();
                                @endphp
                                <tr>
                                    <td>
                                        <div class="person">
                                            <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($buku->judul_buku, 0, 2)) }}</span>
                                            <div>
                                                <strong>{{ $buku->judul_buku }}</strong>
                                                <span>{{ $buku->id_buku }} &bull; {{ $buku->isbn ?: 'Tanpa ISBN' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $buku->kategori->nama_kategori ?? '-' }}</td>
                                    <td><span class="status status--ok"><span class="dot"></span>{{ $buku->stok_tersedia }} tersedia</span></td>
                                    <td class="cell-actions">
                                        <form method="POST" action="{{ route('petugas.sirkulasi.pinjam') }}" style="display:flex;gap:6px;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
                                            @csrf
                                            <input type="hidden" name="id_anggota" value="{{ $anggota->id_anggota }}">
                                            <input type="hidden" name="id_buku" value="{{ $buku->id_buku }}">
                                            @if ($reservasiBuku)
                                                <input type="hidden" name="id_reservasi" value="{{ $reservasiBuku->id_reservasi }}">
                                            @endif
                                            <select name="durasi_hari" aria-label="Lama pinjam" style="min-height:30px;padding:0 6px;border:1px solid var(--color-border);border-radius:8px;background:var(--color-surface);font-size:11px;">
                                                @foreach ($opsiDurasi as $hari)
                                                    <option value="{{ $hari }}" @selected($hari === ($durasiDefault ?? 7))>{{ $hari }} hari</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn--xs btn--primary">{{ $reservasiBuku ? 'Ambil Reservasi' : 'Pinjamkan' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <strong>Buku tidak ditemukan</strong>
                                            <span>Coba barcode, ISBN, atau kata kunci judul lain.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Kolom kanan: kembali buku & perpanjangan --}}
        <div class="side-stack">
            <section class="panel" aria-labelledby="kembali-title">
                <div class="panel__head">
                    <div>
                        <h2 id="kembali-title">Kembalikan Buku</h2>
                        <p>Periksa kondisi fisik buku sebelum konfirmasi pengembalian</p>
                    </div>
                    <span class="tag tag--info">Langkah 3</span>
                </div>

                <ul class="hold-list" aria-label="Daftar buku yang dapat dikembalikan">
                    @forelse ($bukuUntukKembali as $detail)
                        <li style="flex-direction:column;align-items:stretch;gap:10px;">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($detail->buku->judul_buku, 0, 2)) }}</span>
                                <div class="hold-list__body">
                                    <strong>{{ $detail->buku->judul_buku }}</strong>
                                    <span>{{ $detail->id_detail_peminjaman }} &bull; Jatuh tempo {{ $detail->peminjaman->tanggal_jatuh_tempo->format('d M Y') }}</span>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('petugas.sirkulasi.kembali') }}" data-return-form style="display:flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap;">
                                @csrf
                                <input type="hidden" name="id_detail_peminjaman" value="{{ $detail->id_detail_peminjaman }}">
                                <select name="kondisi_buku" aria-label="Kondisi buku" data-kondisi-select style="min-height:30px;padding:0 8px;border:1px solid var(--color-border);border-radius:8px;background:var(--color-surface);font-size:11px;">
                                    <option value="Baik">Kondisi: Baik</option>
                                    <option value="Rusak">Kondisi: Rusak</option>
                                    <option value="Hilang">Kondisi: Hilang</option>
                                </select>
                                <input type="number" name="denda_kondisi" min="0" step="1000" placeholder="Denda Rp" data-denda-input data-rusak="{{ (int) ($dendaKerusakanDefault ?? 25000) }}" data-hilang="{{ (int) ($dendaKehilanganDefault ?? 50000) }}" disabled hidden
                                    style="width:105px;min-height:30px;padding:0 8px;border:1px solid var(--color-border);border-radius:8px;background:var(--color-surface);font-size:11px;">
                                <button type="submit" class="btn btn--xs btn--soft">Kembalikan</button>
                            </form>
                        </li>
                    @empty
                        <li>
                            <div class="hold-list__body">
                                <strong>Tidak ada buku untuk dikembalikan</strong>
                                <span>Semua pinjaman anggota ini sudah kembali.</span>
                            </div>
                        </li>
                    @endforelse
                </ul>
            </section>

            <section class="panel" aria-labelledby="renew-title">
                <div class="panel__head">
                    <div>
                        <h2 id="renew-title">Pinjaman Aktif &amp; Perpanjangan</h2>
                        <p>Perpanjang masa pinjam (maks. 7 hari, batas {{ $batasPerpanjangan ?? 1 }}x)</p>
                    </div>
                    <span class="tag tag--info">{{ $pinjamanAktif->count() }} aktif</span>
                </div>

                <ul class="hold-list" aria-label="Daftar pinjaman aktif untuk perpanjangan">
                    @forelse ($pinjamanAktif as $pinjam)
                        @php
                            $judulPinjam = $pinjam->details->filter(fn ($d) => $d->detailPengembalian === null)->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ');
                        @endphp
                        <li style="flex-direction:column;align-items:stretch;gap:8px;">
                            <div class="hold-list__body">
                                <strong>{{ $pinjam->id_peminjaman }} &bull; {{ $judulPinjam ?: '-' }}</strong>
                                <span>
                                    Jatuh tempo {{ $pinjam->tanggal_jatuh_tempo->format('d M Y') }}
                                    &bull; Diperpanjang {{ (int) ($pinjam->jumlah_perpanjangan ?? 0) }}/{{ $batasPerpanjangan ?? 1 }}x
                                </span>
                            </div>
                            <div style="display:flex;justify-content:flex-end;align-items:center;gap:6px;flex-wrap:wrap;">
                                @if ($pinjam->isOverdue())
                                    <span class="status status--danger"><span class="dot"></span>Terlambat</span>
                                @elseif (($batasPerpanjangan ?? 1) < 1 || (int) ($pinjam->jumlah_perpanjangan ?? 0) >= ($batasPerpanjangan ?? 1))
                                    <span class="tag tag--info">Batas perpanjangan tercapai</span>
                                @elseif ($dendaBelumLunas > 0)
                                    <span class="tag tag--warn">Lunasi denda dahulu</span>
                                @else
                                    <form method="POST" action="{{ route('petugas.sirkulasi.peminjaman.renew', $pinjam->id_peminjaman) }}" style="display:flex;gap:6px;align-items:center;">
                                        @csrf
                                        <select name="hari" aria-label="Hari perpanjangan" style="min-height:30px;padding:0 6px;border:1px solid var(--color-border);border-radius:8px;background:var(--color-surface);font-size:11px;">
                                            @foreach ([3, 5, 7] as $hari)
                                                <option value="{{ $hari }}" @selected($hari === 7)>+{{ $hari }} hari</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn--xs btn--primary">Perpanjang</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li>
                            <div class="hold-list__body">
                                <strong>Tidak ada pinjaman aktif</strong>
                                <span>Pinjaman berjalan anggota akan muncul di sini.</span>
                            </div>
                        </li>
                    @endforelse
                </ul>
            </section>

            <section class="panel" aria-labelledby="device-title">
                <div class="panel__head">
                    <div><h2 id="device-title">Status Perangkat</h2><p>Meja Sirkulasi</p></div>
                </div>
                <ul class="device-list">
                    <li>
                        <span class="device-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8a14 14 0 0 1 14 0"/><path d="M8 12a9 9 0 0 1 8 0"/><path d="M11 16a4 4 0 0 1 2 0"/><circle cx="12" cy="19" r="1"/></svg></span>
                        <div><strong>Koneksi RFID Reader</strong><span>Reader meja sirkulasi</span></div>
                        <span class="status status--ok"><span class="dot"></span>Terhubung</span>
                    </li>
                    <li>
                        <span class="device-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="2"/><path d="M7 16h10v4H7z"/></svg></span>
                        <div><strong>Printer Resi Thermal</strong><span>Resi transaksi</span></div>
                        <span class="status status--ok"><span class="dot"></span>Siap</span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
@endif

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Meja Sirkulasi</span>
    <span>Shift Pagi: 07.30&ndash;15.30 WIB</span>
</footer>

@push('scripts')
<script>
    (function () {
        var input = document.querySelector('input[name="q"]');
        if (input && !input.value) input.focus();

        document.querySelectorAll('[data-return-form]').forEach(function (form) {
            var select = form.querySelector('[data-kondisi-select]');
            var dendaInput = form.querySelector('[data-denda-input]');
            if (!select || !dendaInput) return;

            function syncKondisi() {
                var val = select.value;
                if (val === 'Rusak' || val === 'Hilang') {
                    dendaInput.hidden = false;
                    dendaInput.disabled = false;
                    dendaInput.value = val === 'Rusak'
                        ? dendaInput.getAttribute('data-rusak')
                        : dendaInput.getAttribute('data-hilang');
                } else {
                    dendaInput.hidden = true;
                    dendaInput.disabled = true;
                    dendaInput.value = '';
                }
            }

            select.addEventListener('change', syncKondisi);
            syncKondisi();
        });
    })();
</script>
@endpush
@endsection
