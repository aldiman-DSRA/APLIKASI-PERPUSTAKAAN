@extends('petugas.layouts.app')
@section('title', 'Dashboard Petugas')
@section('breadcrumb', 'Dashboard')

@push('styles')
<style>
    .petugas-kpi-4 {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .desk-active-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px 18px;
        margin-bottom: 20px;
        padding: 14px 18px;
        border: 1px solid color-mix(in srgb, var(--color-primary) 26%, var(--color-border));
        border-radius: var(--radius-card);
        background: linear-gradient(110deg, color-mix(in srgb, var(--color-primary) 7%, var(--color-surface)), var(--color-surface));
        box-shadow: var(--shadow-soft);
    }

    .desk-active-banner__info {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .desk-active-banner__info strong {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: var(--color-text);
    }

    .desk-active-banner__info span {
        display: block;
        margin-top: 2px;
        font-size: 11.5px;
        color: var(--color-text-muted);
    }

    .clean-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .clean-list__item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 13px 21px;
        border-top: 1px solid color-mix(in srgb, var(--color-border) 75%, transparent);
    }

    .clean-list__item:first-child {
        border-top: 0;
    }

    .clean-list__main {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }

    .clean-list__text {
        min-width: 0;
    }

    .clean-list__text strong {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--color-text);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .clean-list__text span {
        display: block;
        margin-top: 2px;
        font-size: 11px;
        color: var(--color-text-muted);
        line-height: 1.45;
    }

    .clean-list__side {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .kas-summary-rows {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 16px 21px 18px;
    }

    .kas-summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        font-size: 12.5px;
    }

    .kas-summary-row span {
        color: var(--color-text-muted);
    }

    .kas-summary-row strong {
        color: var(--color-text);
        font-weight: 700;
    }

    .kas-summary-meta {
        margin-top: 4px;
        padding-top: 10px;
        border-top: 1px solid color-mix(in srgb, var(--color-border) 75%, transparent);
        font-size: 11px;
        color: var(--color-text-muted);
        line-height: 1.5;
    }

    @media (max-width: 1120px) {
        .petugas-kpi-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .petugas-kpi-4 {
            grid-template-columns: 1fr;
        }

        .clean-list__item {
            flex-direction: column;
            align-items: flex-start;
        }

        .clean-list__side {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>
@endpush

@section('content')
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Mode Pantau</span>
        <h1 id="page-title">Dashboard Petugas</h1>
        <p class="page-sub">
            Pantau antrean layanan hari ini
            <span class="page-sub__sep">&bull;</span>
            Proses transaksi di Meja Sirkulasi
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.ringkasan') }}">Ringkasan Lengkap</a>
        <a class="btn btn--primary" href="{{ route('petugas.sirkulasi') }}">Buka Meja Sirkulasi</a>
    </div>
</section>

@if (session('status') || session('error'))
    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') ? '#fecaca' : '#bbf7d0' }};border-radius:12px;background:{{ session('error') ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
        {{ session('status') ?? session('error') }}
    </div>
@endif

@if ($anggota)
    <section class="desk-active-banner" aria-label="Anggota sedang dilayani di meja">
        <div class="desk-active-banner__info">
            <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
            <div>
                <strong>Sedang di meja: {{ $anggota->nama_lengkap }} ({{ $anggota->nim_nidn }})</strong>
                <span>
                    {{ $pinjamanAnggota ?? 0 }} pinjaman aktif &bull;
                    Kuota {{ $aktifCountAnggota ?? 0 }}/{{ $maxBuku ?? 3 }} buku &bull;
                    Denda Rp{{ number_format($dendaAnggota ?? 0, 0, ',', '.') }}
                </span>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn--xs btn--primary" href="{{ route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]) }}">Lanjutkan di Meja</a>
            <form method="POST" action="{{ route('petugas.sirkulasi.selesai') }}">
                @csrf
                <button type="submit" class="btn btn--xs btn--secondary">Selesai</button>
            </form>
        </div>
    </section>
@endif

<section class="kpi-grid petugas-kpi-4" aria-label="Ringkasan KPI">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Perlu Tindakan</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
            </span>
        </div>
        <div class="kpi__value">{{ $tindakanCount ?? 0 }} <small>item</small></div>
        <div class="kpi__meta">{{ $terlambatCount ?? 0 }} terlambat &bull; {{ $reservasiSiapCount ?? 0 }} hold shelf</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Menunggu ACC</span>
            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </span>
        </div>
        <div class="kpi__value">{{ $pengajuanPinjamCount ?? 0 }} <small>pengajuan</small></div>
        <div class="kpi__meta">Pinjam langsung dari aplikasi mobile</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Transaksi Hari Ini</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h13"/><path d="m13 3 4 4-4 4"/><path d="M20 17H7"/><path d="m11 13-4 4 4 4"/></svg>
            </span>
        </div>
        <div class="kpi__value">{{ $transaksiHariIni ?? 0 }} <small>transaksi</small></div>
        <div class="kpi__meta">{{ $pinjamHariIni ?? 0 }} pinjam &bull; {{ $kembaliHariIni ?? 0 }} kembali</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Denda Belum Lunas</span>
            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
            </span>
        </div>
        <div class="kpi__value">{{ $dendaBelumLunasAnggotaCount ?? 0 }} <small>anggota</small></div>
        <div class="kpi__meta {{ ($dendaBelumLunasTotal ?? 0) > 0 ? 'kpi__meta--warn' : '' }}">Total Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}</div>
    </article>
</section>

<div class="dashboard-grid">
    {{-- Kolom kiri: Tindakan & Pengajuan Mobile --}}
    <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
        <section class="panel" aria-labelledby="tindakan-title">
            <div class="panel__head">
                <div>
                    <h2 id="tindakan-title">Perlu Tindakan</h2>
                    <p>Antrean pengembalian, denda, dan reservasi prioritas</p>
                </div>
                <span class="tag {{ ($tindakanCount ?? 0) > 0 ? 'tag--warn' : 'tag--ok' }}">{{ $tindakanCount ?? 0 }} item</span>
            </div>

            @if (($tindakan ?? collect())->isEmpty())
                <div class="empty-state">
                    <strong>Tidak ada tindakan mendesak</strong>
                    <span>Semua antrean utama sudah tertangani dengan baik.</span>
                </div>
            @else
                <ul class="clean-list">
                    @foreach ($tindakan as $item)
                        <li class="clean-list__item">
                            <div class="clean-list__main">
                                <span class="avatar avatar--row" aria-hidden="true">{{ $item['inisial'] }}</span>
                                <div class="clean-list__text">
                                    <strong>{{ $item['nama'] }}</strong>
                                    <span>{{ $item['layanan'] }} &bull; {{ $item['detail'] }}</span>
                                </div>
                            </div>
                            <div class="clean-list__side">
                                <span class="status {{ $item['status_class'] }}"><span class="dot"></span>{{ $item['status'] }}</span>
                                <a class="btn btn--xs btn--soft" href="{{ $item['url'] }}">Proses</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel" aria-labelledby="approval-title">
            <div class="panel__head">
                <div>
                    <h2 id="approval-title">Pengajuan Menunggu Persetujuan</h2>
                    <p>Pinjam langsung dari aplikasi mobile anggota</p>
                </div>
                <span class="tag {{ ($pengajuanPinjamCount ?? 0) > 0 ? 'tag--warn' : 'tag--info' }}">{{ $pengajuanPinjamCount ?? 0 }} pengajuan</span>
            </div>

            @if (($pengajuanPinjam ?? collect())->isEmpty())
                <div class="empty-state">
                    <strong>Tidak ada pengajuan menunggu</strong>
                    <span>Pengajuan peminjaman dari aplikasi mobile akan tampil di sini.</span>
                </div>
            @else
                <ul class="clean-list">
                    @foreach (($pengajuanPinjam ?? collect())->take(5) as $p)
                        @php
                            $anggotaNama = $p->anggota?->nama_lengkap ?? 'Anggota';
                        @endphp
                        <li class="clean-list__item">
                            <div class="clean-list__main">
                                <span class="avatar avatar--row" aria-hidden="true">{{ strtoupper(substr($anggotaNama, 0, 2)) }}</span>
                                <div class="clean-list__text">
                                    <strong>{{ $anggotaNama }}</strong>
                                    <span>{{ $p->details->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ') ?: 'Buku tidak tersedia' }}</span>
                                </div>
                            </div>
                            <div class="clean-list__side">
                                <span class="tag tag--warn">{{ (int) ($p->durasi_hari ?? 7) }} hari</span>
                                <a class="btn btn--xs btn--soft" href="{{ route('petugas.sirkulasi', array_filter(['q' => $p->anggota?->nim_nidn])) }}#panel-persetujuan">Proses</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="panel__foot">
                    <span class="panel__note">ACC atau tolak dilakukan di Meja Sirkulasi</span>
                    <div class="panel__links">
                        <a href="{{ route('petugas.sirkulasi') }}#panel-persetujuan">Buka Persetujuan &rarr;</a>
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- Kolom kanan: Hold Shelf, Denda, Kas --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="hold-title">
            <div class="panel__head">
                <div>
                    <h2 id="hold-title">Hold Shelf</h2>
                    <p>Buku reservasi siap diambil di meja</p>
                </div>
                <span class="tag {{ ($reservasiSiapCount ?? 0) > 0 ? 'tag--ok' : 'tag--info' }}">{{ $reservasiSiapCount ?? 0 }} siap</span>
            </div>

            @if (($holdShelf ?? collect())->isEmpty())
                <div class="empty-state">
                    <strong>Hold shelf kosong</strong>
                    <span>Reservasi yang siap diambil akan muncul di sini.</span>
                </div>
            @else
                <ul class="hold-list">
                    @foreach ($holdShelf as $r)
                        <li>
                            <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($r->buku?->judul_buku ?? 'BK', 0, 2)) }}</span>
                            <div class="hold-list__body">
                                <strong>{{ $r->buku?->judul_buku ?? 'Buku' }}</strong>
                                <span>{{ $r->anggota?->nama_lengkap ?? '-' }} &bull; Batas {{ $r->batas_ambil?->format('d M H:i') ?? '-' }}</span>
                            </div>
                            @if ($r->anggota)
                                <a class="btn btn--xs btn--soft" href="{{ route('petugas.sirkulasi', ['q' => $r->anggota->nim_nidn, 'reservasi' => $r->id_reservasi]) }}">Layani</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel" aria-labelledby="denda-title">
            <div class="panel__head">
                <div>
                    <h2 id="denda-title">Denda Belum Lunas</h2>
                    <p>Anggota dengan tagihan aktif</p>
                </div>
                <span class="tag {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'tag--warn' : 'tag--ok' }}">{{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota</span>
            </div>

            @if (($dendaPerAnggota ?? collect())->isEmpty())
                <div class="empty-state">
                    <strong>Tidak ada denda tertunggak</strong>
                    <span>Semua tagihan denda anggota sudah lunas.</span>
                </div>
            @else
                <ul class="denda-list">
                    @foreach (($dendaPerAnggota ?? collect())->take(5) as $tagihan)
                        <li>
                            <span class="denda-mark" aria-hidden="true">{{ strtoupper(substr($tagihan['anggota']->nama_lengkap, 0, 2)) }}</span>
                            <div class="denda-list__body">
                                <strong>{{ $tagihan['anggota']->nama_lengkap }}</strong>
                                <span>{{ $tagihan['anggota']->nim_nidn }} &bull; {{ $tagihan['jumlah'] }} tagihan</span>
                            </div>
                            <div class="denda-list__amount">
                                <strong>Rp{{ number_format($tagihan['total'], 0, ',', '.') }}</strong>
                                <a href="{{ route('petugas.sirkulasi', ['q' => $tagihan['anggota']->nim_nidn]) }}#panel-denda-anggota">Tangani</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel" aria-labelledby="kas-title">
            <div class="panel__head">
                <div>
                    <h2 id="kas-title">Kas Denda Hari Ini</h2>
                    <p>Penerimaan denda {{ now()->format('d M Y') }}</p>
                </div>
                <span class="tag tag--info">{{ $dendaHariIniCount ?? 0 }} lunas</span>
            </div>
            <div class="kas-summary-rows">
                <div class="kas-summary-row">
                    <span>Total diterima</span>
                    <strong>Rp{{ number_format($dendaHariIniTotal ?? 0, 0, ',', '.') }}</strong>
                </div>
                <div class="kas-summary-row">
                    <span>Tunai</span>
                    <strong>Rp{{ number_format($dendaHariIniTunai ?? 0, 0, ',', '.') }}</strong>
                </div>
                <div class="kas-summary-row">
                    <span>QRIS</span>
                    <strong>Rp{{ number_format($dendaHariIniQris ?? 0, 0, ',', '.') }}</strong>
                </div>
                <div class="kas-summary-meta">
                    {{ $terlambatCount ?? 0 }} terlambat &bull; {{ $peminjamanAktifCount ?? 0 }} pinjaman aktif &bull; {{ $reservasiSiapCount ?? 0 }} hold shelf
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
