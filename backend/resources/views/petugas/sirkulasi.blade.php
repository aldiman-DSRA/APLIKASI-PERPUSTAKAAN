@extends('petugas.layouts.app')
@section('title', 'Meja Sirkulasi')
@section('breadcrumb', 'Meja Sirkulasi')

@push('styles')
<style>
    .scan-box {
        padding: 18px 21px;
        margin-bottom: 20px;
        border: 1px solid color-mix(in srgb, var(--color-primary) 20%, var(--color-border));
        border-radius: var(--radius-card);
        background: var(--color-surface);
        box-shadow: var(--shadow-soft);
    }

    .scan-box__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }

    .scan-box__head h2 {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
        color: var(--color-text);
    }

    .scan-box__head p {
        margin: 2px 0 0;
        font-size: 11.5px;
        color: var(--color-text-muted);
    }

    .scan-box__form {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    .scan-box__input {
        flex: 1 1 260px;
        min-height: 44px;
        padding: 0 14px;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-button);
        background: var(--color-background);
        color: var(--color-text);
        font-size: 13px;
        outline: 0;
        transition: border-color var(--motion) ease, background-color var(--motion) ease;
    }

    .scan-box__input:focus {
        border-color: var(--color-primary);
        background: var(--color-surface);
        box-shadow: var(--ring);
    }

    .member-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 18px 21px;
    }

    .member-metrics {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 18px;
    }

    .queue-switcher {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .inline-select {
        min-height: 32px;
        padding: 0 8px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-surface);
        color: var(--color-text);
        font-size: 11.5px;
    }

    .inline-input {
        width: 105px;
        min-height: 32px;
        padding: 0 8px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-surface);
        color: var(--color-text);
        font-size: 11.5px;
    }

    .global-queue-details {
        margin-top: 22px;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-card);
        background: var(--color-surface);
        overflow: hidden;
    }

    .global-queue-details > summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 21px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        color: var(--color-text);
        list-style: none;
    }

    .global-queue-details > summary::-webkit-details-marker {
        display: none;
    }

    .global-queue-details__body {
        padding: 0 21px 21px;
        display: flex;
        flex-direction: column;
        gap: 18px;
        border-top: 1px solid color-mix(in srgb, var(--color-border) 75%, transparent);
    }
</style>
@endpush

@section('content')
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Meja Sirkulasi</span>
        <h1 id="page-title">Meja Sirkulasi</h1>
        <p class="page-sub">
            Scan anggota lalu proses pinjam, kembalikan buku, perpanjangan, atau denda
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi') }}">Riwayat Transaksi</a>
        <a class="btn btn--secondary" href="{{ route('petugas.dashboard') }}">Dashboard</a>
    </div>
</section>

@if (session('status') || session('error') || $errors->any())
    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') || $errors->any() ? '#fecaca' : '#bbf7d0' }};border-radius:12px;background:{{ session('error') || $errors->any() ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') || $errors->any() ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
        {{ $errors->any() ? $errors->first() : (session('status') ?? session('error')) }}
    </div>
@endif

{{-- Langkah 1: Scan / Cari Anggota (selalu di atas) --}}
<section class="scan-box" aria-labelledby="scan-title">
    <div class="scan-box__head">
        <div>
            <h2 id="scan-title">Scan / Cari Anggota</h2>
            <p>Masukkan NIM, NIDN, atau nama pemustaka untuk memulai layanan di meja</p>
        </div>
        <span class="tag tag--info">Langkah 1</span>
    </div>
    <form method="GET" action="{{ route('petugas.sirkulasi') }}" class="scan-box__form">
        <input type="search" id="sirkulasi-scan-q" name="q" value="{{ $search }}"
            placeholder="Scan NIM / NIDN atau ketik nama anggota..." autocomplete="off" class="scan-box__input">
        <button type="button" class="btn btn--secondary" data-camera-scan="sirkulasi-scan-q" style="display:none;">Scan dengan Kamera</button>
        <button type="submit" class="btn btn--primary">Cari Anggota</button>
        @if ($anggota)
            <a class="btn btn--secondary" href="{{ route('petugas.sirkulasi') }}">Ganti Anggota</a>
        @endif
    </form>
    @if ($anggotaTidakDitemukan)
        <p style="margin:10px 0 0;color:var(--color-danger);font-size:12px;font-weight:600;">Anggota tidak ditemukan. Periksa kembali NIM/NIDN atau nama.</p>
    @endif
</section>

@if ($anggota)
    {{-- Kartu Profil Anggota di Meja --}}
    <section class="panel" aria-labelledby="member-title" style="margin-bottom:20px;">
        <div class="panel__head">
            <div>
                <h2 id="member-title">Anggota di Meja</h2>
                <p>Ringkasan status, kuota, dan tagihan anggota aktif</p>
            </div>
            <span class="status {{ $anggota->status_aktif ? 'status--ok' : 'status--danger' }}">
                <span class="dot"></span>{{ $anggota->status_aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <div class="member-card">
            <div class="serving-person">
                @if ($anggota->fotoUrl())
                    <img src="{{ $anggota->fotoUrl() }}" alt="Foto {{ $anggota->nama_lengkap }}" class="avatar avatar--lg" style="object-fit:cover;">
                @else
                    <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                @endif
                <div>
                    <strong>{{ $anggota->nama_lengkap }}</strong>
                    <span>{{ $anggota->nim_nidn }} &bull; {{ $anggota->program_studi ?: '-' }} &bull; {{ $anggota->jenis_anggota }}</span>
                </div>
            </div>

            <div class="member-metrics">
                <div class="serving-detail">
                    <span>Kuota Aktif</span>
                    <strong class="{{ ($aktifCount ?? 0) >= ($maxBuku ?? 3) ? '' : 'is-ok' }}">{{ $aktifCount ?? 0 }} / {{ $maxBuku ?? 3 }} buku</strong>
                </div>
                <div class="serving-detail">
                    <span>Buku di Tangan</span>
                    <strong>{{ $bukuUntukKembali->count() }} buku</strong>
                </div>
                <div class="serving-detail">
                    <span>Denda</span>
                    <strong class="{{ $dendaBelumLunas > 0 ? '' : 'is-ok' }}" style="{{ $dendaBelumLunas > 0 ? 'color:var(--color-danger);' : '' }}">Rp{{ number_format($dendaBelumLunas, 0, ',', '.') }}</strong>
                </div>
                <form method="POST" action="{{ route('petugas.sirkulasi.selesai') }}">
                    @csrf
                    <button type="submit" class="btn btn--xs btn--secondary">Selesai</button>
                </form>
            </div>
        </div>
    </section>

    <section class="panel" id="riwayat-peminjaman" aria-labelledby="riwayat-peminjaman-title" style="margin-bottom:20px;">
        <div class="panel__head">
            <div>
                <h2 id="riwayat-peminjaman-title">Riwayat Peminjaman Anggota</h2>
                <p>Semua transaksi yang sudah dipinjam atau sedang dipinjam, 10 transaksi per halaman</p>
            </div>
            <span class="tag tag--info">{{ $riwayatPeminjaman->total() }} transaksi</span>
        </div>

        @if ($riwayatPeminjaman->isEmpty())
            <div class="empty-state">
                <strong>Belum ada riwayat peminjaman</strong>
                <span>Transaksi peminjaman anggota akan muncul di sini setelah dicatat.</span>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table data-table--compact" aria-label="Riwayat peminjaman anggota">
                    <thead>
                        <tr>
                            <th>Transaksi / Tanggal</th>
                            <th>Buku dan status kembali</th>
                            <th>Status pinjaman</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatPeminjaman as $pinjamanRiwayat)
                            <tr>
                                <td class="cell-time">
                                    <strong>{{ $pinjamanRiwayat->id_peminjaman }}</strong><br>
                                    Pinjam {{ $pinjamanRiwayat->tanggal_pinjam->format('d M Y') }}<br>
                                    Jatuh tempo {{ $pinjamanRiwayat->tanggal_jatuh_tempo->format('d M Y') }}
                                </td>
                                <td>
                                    @foreach ($pinjamanRiwayat->details as $detailRiwayat)
                                        @php
                                            $pengembalianRiwayat = $detailRiwayat->detailPengembalian;
                                        @endphp
                                        <div style="margin-bottom:6px;">
                                            <strong>{{ $detailRiwayat->buku?->judul_buku ?? $detailRiwayat->id_buku }}</strong>
                                            <span style="display:block;color:var(--color-text-muted);font-size:11px;">
                                                @if ($pengembalianRiwayat)
                                                    Kembali {{ $pengembalianRiwayat->pengembalian?->tanggal_kembali?->format('d M Y') ?? '-' }}
                                                    &bull; Kondisi {{ $pengembalianRiwayat->kondisi_buku }}
                                                @else
                                                    Belum dikembalikan
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </td>
                                <td>
                                    <span class="status {{ $pinjamanRiwayat->status_peminjaman === 'Selesai' ? 'status--ok' : ($pinjamanRiwayat->status_peminjaman === 'Sebagian' ? 'status--warn' : 'status--info') }}">
                                        <span class="dot"></span>{{ $pinjamanRiwayat->status_peminjaman }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $riwayatPeminjaman->links('crud.pagination') }}
        @endif
    </section>

    {{-- Denda Anggota (jika ada) --}}
    @if (($daftarDenda ?? collect())->isNotEmpty())
        <section class="panel" id="panel-denda-anggota" aria-labelledby="denda-anggota-title"
            style="margin-bottom:20px;{{ $dendaBelumLunas > 0 ? 'border-color:#fecaca;background:#fffafa;' : '' }}">
            <div class="panel__head">
                <div>
                    <h2 id="denda-anggota-title">Tagihan Denda Anggota</h2>
                    <p>Lunasi tagihan yang belum terbayar sebelum melakukan peminjaman atau perpanjangan</p>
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
                                        <span class="status status--ok"><span class="dot"></span>Lunas</span>
                                    @endif
                                </td>
                                <td class="cell-actions">
                                    @if ($denda->status_pembayaran === 'Belum Lunas')
                                        <form method="POST" action="{{ route('petugas.sirkulasi.denda.lunas', $denda->id_denda) }}" style="display:flex;gap:6px;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
                                            @csrf
                                            <select name="metode_pembayaran" aria-label="Metode pembayaran denda" class="inline-select">
                                                @foreach (($opsiMetodeBayar ?? ['Tunai', 'QRIS']) as $metodeItem)
                                                    <option value="{{ $metodeItem }}">{{ $metodeItem }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn--xs btn--primary">Lunasi Denda</button>
                                        </form>
                                    @else
                                        <span style="font-size:10.5px;color:var(--color-text-muted);">{{ $denda->metode_pembayaran }} &bull; {{ optional($denda->tanggal_pembayaran)->format('d M Y') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Reservasi Siap Diambil milik Anggota --}}
    @if ($reservasiSiap->isNotEmpty())
        <section class="panel" id="reservasi-siap" aria-labelledby="reservasi-siap-title" style="margin-bottom:20px;border-color:#bbf7d0;background:#f7fef9;">
            <div class="panel__head">
                <div>
                    <h2 id="reservasi-siap-title">Reservasi Siap Diambil</h2>
                    <p>Buku sudah ditahan di hold shelf untuk anggota ini</p>
                </div>
                <span class="tag tag--ok">{{ $reservasiSiap->count() }} siap</span>
            </div>

            <div class="table-wrap">
                <table class="data-table data-table--compact" aria-label="Reservasi siap diambil">
                    <thead>
                        <tr>
                            <th>Buku</th>
                            <th>Batas Ambil</th>
                            <th class="cell-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservasiSiap as $reservasi)
                            @php
                                $opsiDurasi = collect([3, 7, 14, $durasiDefault ?? 7])->unique()->sort()->values();
                            @endphp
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
                                <td class="cell-time">{{ $reservasi->batas_ambil ? $reservasi->batas_ambil->format('d M Y H:i') : '-' }}</td>
                                <td class="cell-actions">
                                    <div style="display:flex;gap:8px;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
                                        <form method="POST" action="{{ route('petugas.sirkulasi.pinjam') }}" style="display:flex;gap:6px;align-items:center;">
                                            @csrf
                                            <input type="hidden" name="id_anggota" value="{{ $anggota->id_anggota }}">
                                            <input type="hidden" name="id_buku" value="{{ $reservasi->id_buku }}">
                                            <input type="hidden" name="id_reservasi" value="{{ $reservasi->id_reservasi }}">
                                            <select name="durasi_hari" aria-label="Lama pinjam" class="inline-select">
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

    {{-- Langkah 2: 2 Kolom Transaksi Anggota (Pinjam vs Kembali & Perpanjangan) --}}
    <div class="dashboard-grid">
        <div style="min-width:0;">
            <section class="panel" id="panel-pinjam" aria-labelledby="pinjam-title">
                <div class="panel__head">
                    <div>
                        <h2 id="pinjam-title">Pinjam Buku</h2>
                        <p>Scan ID buku / ISBN, periksa judul dan stok, lalu konfirmasi peminjaman. ISBN mengidentifikasi judul, bukan eksemplar fisik.</p>
                    </div>
                    <span class="tag tag--info">Langkah 2</span>
                </div>

                <form method="GET" action="{{ route('petugas.sirkulasi') }}" style="display:flex;gap:10px;padding:0 21px 16px;flex-wrap:wrap;">
                    <input type="hidden" name="q" value="{{ $anggota->nim_nidn }}">
                    <input type="search" id="sirkulasi-book-scan" name="buku" value="{{ $searchBuku }}" placeholder="Scan barcode atau cari ID / ISBN / judul..." autocomplete="off"
                        class="scan-box__input" style="min-height:38px;font-size:12px;">
                    <button type="button" class="btn btn--secondary btn--xs" data-camera-scan="sirkulasi-book-scan" style="display:none;">Scan Kamera</button>
                    <button type="submit" class="btn btn--secondary btn--xs" style="min-height:38px;">Cari / Scan Buku</button>
                </form>

                <div class="table-wrap">
                    <table class="data-table data-table--compact" aria-label="Koleksi tersedia untuk dipinjam">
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
                                            <select name="durasi_hari" aria-label="Lama pinjam" class="inline-select">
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
                                            <span>Coba kode buku, ISBN, atau kata kunci judul lain.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="side-stack">
            <section class="panel" id="panel-kembali" aria-labelledby="kembali-title">
                <div class="panel__head">
                    <div>
                        <h2 id="kembali-title">Kembalikan Buku</h2>
                        <p>Scan ID buku / ISBN untuk menyaring pinjaman anggota ini, periksa kondisi, lalu konfirmasi pengembalian.</p>
                    </div>
                    <span class="tag tag--info">{{ $bukuUntukKembali->count() }} buku</span>
                </div>

                <form method="GET" action="{{ route('petugas.sirkulasi') }}" style="display:flex;gap:10px;padding:0 21px 16px;flex-wrap:wrap;">
                    <input type="hidden" name="q" value="{{ $anggota->nim_nidn }}">
                    <input type="search" id="sirkulasi-return-scan" name="kembali" value="{{ $scanKembali ?? '' }}"
                        placeholder="Scan barcode atau cari ID / ISBN buku..." autocomplete="off"
                        class="scan-box__input" style="min-height:38px;font-size:12px;">
                    <button type="button" class="btn btn--secondary btn--xs" data-camera-scan="sirkulasi-return-scan" style="display:none;">Scan Kamera</button>
                    <button type="submit" class="btn btn--secondary btn--xs" style="min-height:38px;">Cari Buku Kembali</button>
                    @if (($scanKembali ?? '') !== '')
                        <a class="btn btn--secondary btn--xs" href="{{ route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]) }}">Tampilkan Semua</a>
                    @endif
                </form>

                @if ($bukuUntukKembali->isEmpty())
                    <div class="empty-state">
                        <strong>{{ ($scanKembali ?? '') !== '' ? 'Buku aktif tidak ditemukan' : 'Tidak ada buku untuk dikembalikan' }}</strong>
                        <span>{{ ($scanKembali ?? '') !== '' ? 'Kode tidak cocok dengan pinjaman aktif anggota ini. Pastikan buku dan anggota yang dipilih benar.' : 'Semua pinjaman anggota ini sudah kembali.' }}</span>
                    </div>
                @else
                    <ul class="hold-list" aria-label="Daftar buku yang dapat dikembalikan">
                        @foreach ($bukuUntukKembali as $detail)
                            <li style="flex-direction:column;align-items:stretch;gap:10px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($detail->buku->judul_buku, 0, 2)) }}</span>
                                    <div class="hold-list__body">
                                        <strong>{{ $detail->buku->judul_buku }}</strong>
                                        <span>{{ $detail->buku->id_buku }} &bull; ISBN {{ $detail->buku->isbn ?: 'tidak tersedia' }} &bull; Jatuh tempo {{ $detail->peminjaman->tanggal_jatuh_tempo->format('d M Y') }}</span>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('petugas.sirkulasi.kembali') }}" data-return-form style="display:flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap;">
                                    @csrf
                                    <input type="hidden" name="id_detail_peminjaman" value="{{ $detail->id_detail_peminjaman }}">
                                    <select name="kondisi_buku" aria-label="Kondisi buku" data-kondisi-select class="inline-select">
                                        <option value="Baik">Kondisi: Baik</option>
                                        <option value="Rusak">Kondisi: Rusak</option>
                                        <option value="Hilang">Kondisi: Hilang</option>
                                    </select>
                                    <input type="number" name="denda_kondisi" min="0" step="1000" placeholder="Denda Rp" data-denda-input
                                        data-rusak="{{ (int) ($dendaKerusakanDefault ?? 25000) }}"
                                        data-hilang="{{ (int) ($dendaKehilanganDefault ?? 50000) }}"
                                        class="inline-input" disabled hidden>
                                    <button type="submit" class="btn btn--xs btn--soft">Kembalikan</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($pinjamanAktif->isNotEmpty())
                <section class="panel" aria-labelledby="renew-title">
                    <div class="panel__head">
                        <div>
                            <h2 id="renew-title">Perpanjangan Pinjaman</h2>
                            <p>Maks. 7 hari &bull; batas {{ $batasPerpanjangan ?? 1 }}x</p>
                        </div>
                        <span class="tag tag--info">{{ $pinjamanAktif->count() }} aktif</span>
                    </div>

                    <ul class="hold-list" aria-label="Daftar pinjaman aktif untuk perpanjangan">
                        @foreach ($pinjamanAktif as $pinjam)
                            @php
                                $judulPinjam = $pinjam->details->filter(fn ($d) => $d->detailPengembalian === null)->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ');
                            @endphp
                            <li style="flex-direction:column;align-items:stretch;gap:8px;">
                                <div class="hold-list__body">
                                    <strong>{{ $judulPinjam ?: $pinjam->id_peminjaman }}</strong>
                                    <span>Jatuh tempo {{ $pinjam->tanggal_jatuh_tempo->format('d M Y') }} &bull; Perpanjangan {{ (int) ($pinjam->jumlah_perpanjangan ?? 0) }}/{{ $batasPerpanjangan ?? 1 }}x</span>
                                </div>
                                <div style="display:flex;justify-content:flex-end;align-items:center;gap:6px;flex-wrap:wrap;">
                                    @if ($pinjam->isOverdue())
                                        <span class="status status--danger"><span class="dot"></span>Terlambat</span>
                                    @elseif (($batasPerpanjangan ?? 1) < 1 || (int) ($pinjam->jumlah_perpanjangan ?? 0) >= ($batasPerpanjangan ?? 1))
                                        <span class="tag tag--info">Batas tercapai</span>
                                    @elseif ($dendaBelumLunas > 0)
                                        <span class="tag tag--warn">Lunasi denda dahulu</span>
                                    @else
                                        <form method="POST" action="{{ route('petugas.sirkulasi.peminjaman.renew', $pinjam->id_peminjaman) }}" style="display:flex;gap:6px;align-items:center;">
                                            @csrf
                                            <select name="hari" aria-label="Hari perpanjangan" class="inline-select">
                                                @foreach ([3, 5, 7] as $hari)
                                                    <option value="{{ $hari }}" @selected($hari === 7)>+{{ $hari }} hari</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn--xs btn--primary">Perpanjang</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endif

{{-- Antrean Global: Persetujuan Mobile & Reservasi --}}
@php
    $totalAntreanGlobal = $pengajuanPinjamCount + ($semuaReservasiSiapCount ?? 0) + ($antreanReservasiCount ?? 0);
@endphp

@if ($anggota)
    <details class="global-queue-details" id="global-queue-details">
        <summary>
            <span>Antrean Meja Lainnya: Persetujuan Mobile ({{ $pengajuanPinjamCount }}) &amp; Reservasi ({{ ($semuaReservasiSiapCount ?? 0) + ($antreanReservasiCount ?? 0) }})</span>
            <span class="tag tag--info">Lihat / Tutup</span>
        </summary>
        <div class="global-queue-details__body">
@else
    <div class="queue-switcher" role="tablist" aria-label="Pilih antrean layanan">
        <button type="button" class="filter-btn is-active" data-sirkulasi-tab="persetujuan">
            Persetujuan Mobile ({{ $pengajuanPinjamCount }})
        </button>
        <button type="button" class="filter-btn" data-sirkulasi-tab="reservasi">
            Reservasi &amp; Hold Shelf ({{ ($semuaReservasiSiapCount ?? 0) + ($antreanReservasiCount ?? 0) }})
        </button>
    </div>
@endif

<section class="panel" id="panel-persetujuan" data-sirkulasi-panel="persetujuan" aria-labelledby="approval-title">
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
                        <td class="cell-time">{{ $pengajuan->details->map(fn ($detail) => $detail->buku?->judul_buku)->filter()->join(', ') ?: '-' }}</td>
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
                                <span>Pengajuan dari aplikasi mobile akan muncul di sini.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel" id="panel-reservasi" data-sirkulasi-panel="reservasi" aria-labelledby="reservasi-global-title" @if(!$anggota) hidden @endif>
    <div class="panel__head">
        <div>
            <h2 id="reservasi-global-title">Reservasi Siap &amp; Antrean Buku</h2>
            <p>Buku di hold shelf siap diserahkan serta daftar tunggu anggota</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="tag {{ ($semuaReservasiSiapCount ?? 0) > 0 ? 'tag--ok' : 'tag--info' }}">{{ $semuaReservasiSiapCount ?? 0 }} siap</span>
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

@if ($anggota)
        </div>
    </details>
@endif

<dialog id="sirkulasi-camera-dialog" aria-labelledby="sirkulasi-camera-title" style="width:min(92vw,520px);border:0;border-radius:16px;padding:20px;box-shadow:0 20px 60px #0f172a55;">
    <h2 id="sirkulasi-camera-title" style="margin:0 0 8px;font-size:18px;">Scan barcode</h2>
    <p id="sirkulasi-camera-status" role="status" style="margin:0 0 12px;color:var(--color-text-muted);font-size:13px;">Arahkan kamera ke barcode.</p>
    <video id="sirkulasi-camera-video" playsinline muted style="display:block;width:100%;max-height:55vh;object-fit:cover;border-radius:10px;background:#0f172a;"></video>
    <div style="display:flex;justify-content:flex-end;margin-top:14px;">
        <button type="button" id="sirkulasi-camera-close" class="btn btn--secondary">Tutup Kamera</button>
    </div>
</dialog>

@push('scripts')
@vite('resources/js/sirkulasi-scanner.js')
<script>
(function () {
    var input = document.getElementById('sirkulasi-scan-q');
    if (input && !input.value) input.focus();
    var bookScanInput = document.getElementById('sirkulasi-book-scan');
    if (bookScanInput && !bookScanInput.value && document.getElementById('member-title')) bookScanInput.focus();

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

    var tabBtns = document.querySelectorAll('[data-sirkulasi-tab]');
    var tabPanels = document.querySelectorAll('[data-sirkulasi-panel]');

    function activateTab(key) {
        tabBtns.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-sirkulasi-tab') === key); });
        tabPanels.forEach(function (p) {
            if (tabBtns.length > 0) {
                p.hidden = p.getAttribute('data-sirkulasi-panel') !== key;
            }
        });
    }

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-sirkulasi-tab'));
        });
    });

    function syncHash() {
        var h = window.location.hash;
        var details = document.getElementById('global-queue-details');
        if (h === '#panel-persetujuan') {
            if (details) details.open = true;
            activateTab('persetujuan');
        } else if (h === '#panel-reservasi') {
            if (details) details.open = true;
            activateTab('reservasi');
        }
    }

    syncHash();
    window.addEventListener('hashchange', syncHash);
})();
</script>
@endpush
@endsection
