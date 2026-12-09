@extends('petugas.layouts.app')
@section('title', 'Ringkasan Operasional')
@section('breadcrumb', 'Ringkasan Operasional')

@push('styles')
<style>
    .ringkasan-subnav {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }

    .ringkasan-kpi-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .serving-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        padding: 18px 21px;
    }

    .serving-loan-list {
        list-style: none;
        margin: 0;
        padding: 0 21px 18px;
    }

    .serving-loan-list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0;
        border-top: 1px solid color-mix(in srgb, var(--color-border) 70%, transparent);
    }

    .serving-loan-list li:first-child {
        border-top: 0;
        padding-top: 0;
    }

    .serving-loan-list strong {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--color-text);
    }

    .serving-loan-list span {
        display: block;
        margin-top: 2px;
        font-size: 11px;
        color: var(--color-text-muted);
    }

    .queue-tools {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 0 21px 14px;
    }

    .queue-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    @media (max-width: 1100px) {
        .ringkasan-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .ringkasan-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Ringkasan Operasional</span>
        <h1 id="page-title">Ringkasan Operasional Petugas</h1>
        <p class="page-sub">
            Pantau seluruh KPI, antrean sirkulasi, persetujuan mobile, denda, dan hold shelf
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi') }}">Riwayat Transaksi</a>
        <a class="btn btn--primary" href="{{ route('petugas.sirkulasi') }}">Buka Meja Sirkulasi</a>
    </div>
</section>

<nav class="ringkasan-subnav" aria-label="Lompat ke bagian ringkasan">
    <a class="filter-btn is-active" href="#ringkasan-kpi">Ringkasan KPI</a>
    <a class="filter-btn" href="#serving-title">Sedang Dilayani</a>
    <a class="filter-btn" href="#approval-title">Persetujuan Mobile ({{ $pengajuanPinjamCount ?? 0 }})</a>
    <a class="filter-btn" href="#queue-title">Perlu Tindakan ({{ $tindakanCount ?? 0 }})</a>
    <a class="filter-btn" href="#denda-title">Denda ({{ $dendaBelumLunasAnggotaCount ?? 0 }})</a>
    <a class="filter-btn" href="#hold-title">Hold Shelf ({{ $reservasiSiapCount ?? 0 }})</a>
</nav>

@if (session('status') || session('error'))
    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') ? '#fecaca' : '#bbf7d0' }};border-radius:12px;background:{{ session('error') ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
        {{ session('status') ?? session('error') }}
    </div>
@endif

<section id="ringkasan-kpi" class="kpi-grid ringkasan-kpi-grid" aria-label="Ringkasan KPI">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Perlu Tindakan</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
            </span>
        </div>
        <div class="kpi__value">{{ $tindakanCount ?? 0 }} <small>item</small></div>
        <div class="kpi__meta">{{ $peminjamanAktifCount ?? 0 }} pinjaman ({{ $terlambatCount ?? 0 }} terlambat) &bull; {{ $reservasiSiapCount ?? 0 }} hold shelf</div>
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
            <span class="kpi__label">Sedang Dilayani</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
        </div>
        <div class="kpi__value">{{ $anggota ? 1 : 0 }} <small>meja</small></div>
        <div class="kpi__meta">{{ $anggota->nama_lengkap ?? 'Belum ada anggota di meja' }}</div>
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
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2z"/><path d="M9 8h6"/><path d="M9 12h6"/></svg>
            </span>
        </div>
        <div class="kpi__value" style="font-size:24px;">Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}</div>
        <div class="kpi__meta {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'kpi__meta--warn' : '' }}">{{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota belum lunas</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Denda Diterima Hari Ini</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
            </span>
        </div>
        <div class="kpi__value" style="font-size:24px;">Rp{{ number_format($dendaHariIniTotal ?? 0, 0, ',', '.') }}</div>
        <div class="kpi__meta">Tunai Rp{{ number_format($dendaHariIniTunai ?? 0, 0, ',', '.') }} &bull; QRIS Rp{{ number_format($dendaHariIniQris ?? 0, 0, ',', '.') }}</div>
    </article>
</section>

<div class="dashboard-grid">
    {{-- Kolom kiri --}}
    <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
        <section class="panel" aria-labelledby="serving-title">
            <div class="panel__head">
                <div>
                    <h2 id="serving-title">Sedang Dilayani</h2>
                    <p>Sesi anggota aktif di Meja Sirkulasi</p>
                </div>
                <span class="tag {{ $anggota ? 'tag--info' : 'tag--warn' }}">{{ $anggota ? 'Berjalan' : 'Kosong' }}</span>
            </div>

            @if ($anggota)
                @php
                    $pinjamanAktifList = $pinjamanAktifAnggota ?? collect();
                    $pengajuanMejaList = $pengajuanAnggotaDiMeja ?? collect();
                @endphp
                <div class="serving-strip">
                    <div class="serving-person">
                        <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                        <div>
                            <strong>{{ $anggota->nama_lengkap }}</strong>
                            <span>{{ $anggota->nim_nidn }} &bull; {{ $anggota->program_studi ?: '-' }} &bull; {{ $anggota->jenis_anggota }}</span>
                        </div>
                    </div>
                    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                        <div class="serving-detail">
                            <span>Kuota</span>
                            <strong>{{ $aktifCountAnggota ?? 0 }} / {{ $maxBuku ?? 3 }} buku</strong>
                        </div>
                        <div class="serving-detail">
                            <span>Denda</span>
                            <strong class="{{ ($dendaAnggota ?? 0) > 0 ? '' : 'is-ok' }}">Rp{{ number_format($dendaAnggota ?? 0, 0, ',', '.') }}</strong>
                        </div>
                        <a class="btn btn--xs btn--primary" href="{{ route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]) }}">Buka Meja</a>
                    </div>
                </div>

                @if ($pinjamanAktifList->isNotEmpty() || $pengajuanMejaList->isNotEmpty())
                    <ul class="serving-loan-list">
                        @foreach ($pinjamanAktifList as $pinjamanItem)
                            @php
                                $judulAktif = $pinjamanItem->details->filter(fn ($d) => $d->detailPengembalian === null)->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ');
                            @endphp
                            <li>
                                <div>
                                    <strong>{{ $judulAktif ?: '-' }}</strong>
                                    <span>{{ $pinjamanItem->id_peminjaman }} &bull; Jatuh tempo {{ optional($pinjamanItem->tanggal_jatuh_tempo)->format('d M Y') ?? '-' }}</span>
                                </div>
                                <span class="status {{ $pinjamanItem->isOverdue() ? 'status--danger' : 'status--ok' }}">
                                    <span class="dot"></span>{{ $pinjamanItem->isOverdue() ? 'Terlambat' : 'Dipinjam' }}
                                </span>
                            </li>
                        @endforeach
                        @foreach ($pengajuanMejaList as $pengajuanItem)
                            <li>
                                <div>
                                    <strong>{{ $pengajuanItem->details->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ') ?: '-' }}</strong>
                                    <span>{{ $pengajuanItem->id_peminjaman }} &bull; {{ (int) ($pengajuanItem->durasi_hari ?? 7) }} hari</span>
                                </div>
                                <span class="status status--warn"><span class="dot"></span>Menunggu ACC</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @else
                <div class="empty-state">
                    <strong>Belum ada anggota di meja</strong>
                    <span>Buka Meja Sirkulasi untuk mencari NIM/NIDN dan mulai melayani anggota.</span>
                </div>
            @endif
        </section>

        <section class="panel" aria-labelledby="approval-title">
            <div class="panel__head">
                <div>
                    <h2 id="approval-title">Pengajuan Menunggu Persetujuan</h2>
                    <p>Pengajuan pinjam langsung dari aplikasi mobile</p>
                </div>
                <span class="tag {{ ($pengajuanPinjamCount ?? 0) > 0 ? 'tag--warn' : 'tag--info' }}">{{ $pengajuanPinjamCount ?? 0 }} pengajuan</span>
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
                            @php
                                $daftarBukuMobile = $pengajuan->details->map(fn ($detail) => $detail->buku?->judul_buku)->filter();
                            @endphp
                            <tr>
                                <td>
                                    <div class="person">
                                        <span class="avatar avatar--row" aria-hidden="true">{{ strtoupper(substr($pengajuan->anggota?->nama_lengkap ?? '?', 0, 2)) }}</span>
                                        <div>
                                            <strong>{{ $pengajuan->anggota?->nama_lengkap ?? '-' }}</strong>
                                            <span>{{ $pengajuan->anggota?->nim_nidn ?? '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $daftarBukuMobile->join(', ') ?: '-' }}</strong><br>
                                    <span style="font-size:10.5px;color:var(--color-text-muted);">{{ $pengajuan->id_peminjaman }}</span>
                                </td>
                                <td class="cell-time">{{ $pengajuan->tanggal_pinjam->format('d M Y') }} &bull; {{ (int) ($pengajuan->durasi_hari ?? 7) }} hari</td>
                                <td class="cell-actions">
                                    <a href="{{ route('petugas.sirkulasi', array_filter(['q' => $pengajuan->anggota?->nim_nidn])) }}#panel-persetujuan" class="btn btn--xs btn--soft">Proses</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        <strong>Tidak ada pengajuan menunggu</strong>
                                        <span>Pengajuan pinjam langsung dari aplikasi mobile akan muncul di sini.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" aria-labelledby="queue-title">
            <div class="panel__head">
                <div>
                    <h2 id="queue-title">Perlu Tindakan</h2>
                    <p>Antrean pengembalian, denda, dan reservasi</p>
                </div>
                <span class="tag tag--info">{{ $tindakanCount ?? 0 }} item</span>
            </div>

            <div class="queue-tools">
                <div class="queue-tabs" role="tablist" aria-label="Filter tindakan">
                    <button type="button" class="filter-btn is-active" data-queue-filter="all">Semua</button>
                    <button type="button" class="filter-btn" data-queue-filter="kembali">Kembali</button>
                    <button type="button" class="filter-btn" data-queue-filter="denda">Denda</button>
                    <button type="button" class="filter-btn" data-queue-filter="reservasi">Reservasi</button>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table data-table--compact" aria-label="Daftar tindakan meja sirkulasi">
                    <thead>
                        <tr>
                            <th scope="col">Pemustaka</th>
                            <th scope="col">Layanan</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cell-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tindakan as $row)
                            <tr data-queue-row data-queue-type="{{ $row['jenis'] }}">
                                <td>
                                    <div class="person">
                                        <span class="avatar avatar--row" aria-hidden="true">{{ $row['inisial'] }}</span>
                                        <div>
                                            <strong>{{ $row['nama'] }}</strong>
                                            <span>{{ $row['identitas'] }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="service-pill service-pill--{{ $row['jenis'] }}">{{ $row['layanan'] }}</span></td>
                                <td class="cell-time">{{ $row['detail'] }}</td>
                                <td><span class="status {{ $row['status_class'] }}"><span class="dot"></span>{{ $row['status'] }}</span></td>
                                <td class="cell-actions"><a href="{{ $row['url'] }}" class="btn btn--xs btn--primary">Layani</a></td>
                            </tr>
                        @endforeach
                        <tr data-queue-empty @if($tindakan->isNotEmpty()) hidden @endif>
                            <td colspan="5">
                                <div class="empty-state">
                                    <strong>Tidak ada item pada filter ini</strong>
                                    <span>Semua pengembalian, denda, dan reservasi sudah tertangani.</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Kolom kanan --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="kas-title">
            <div class="panel__head">
                <div>
                    <h2 id="kas-title">Kas Denda Hari Ini</h2>
                    <p>{{ now()->format('d M Y') }}</p>
                </div>
                <span class="tag {{ ($dendaHariIniTotal ?? 0) > 0 ? 'tag--ok' : 'tag--info' }}">Rp{{ number_format($dendaHariIniTotal ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="kas-bar">
                <div class="kas-item">
                    <span class="kas-item__label"><span class="kas-item__label-dot kas-item__label-dot--tunai"></span>Tunai</span>
                    <span class="kas-item__value">Rp{{ number_format($dendaHariIniTunai ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="kas-item">
                    <span class="kas-item__label"><span class="kas-item__label-dot kas-item__label-dot--qris"></span>QRIS</span>
                    <span class="kas-item__value">Rp{{ number_format($dendaHariIniQris ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        </section>

        <section class="panel" aria-labelledby="denda-title">
            <div class="panel__head">
                <div>
                    <h2 id="denda-title">Denda Belum Lunas</h2>
                    <p>{{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota &bull; Total Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}</p>
                </div>
                <span class="tag {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'tag--warn' : 'tag--ok' }}">{{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota</span>
            </div>

            @if (($dendaPerAnggota ?? collect())->isEmpty())
                <div class="empty-state">
                    <strong>Tidak ada denda tertunggak</strong>
                    <span>Semua tagihan anggota sudah lunas.</span>
                </div>
            @else
                <ul class="denda-list">
                    @foreach (($dendaPerAnggota ?? collect())->take(6) as $tagihanDenda)
                        <li>
                            <span class="denda-mark" aria-hidden="true">{{ strtoupper(substr($tagihanDenda['anggota']->nama_lengkap, 0, 2)) }}</span>
                            <div class="denda-list__body">
                                <strong>{{ $tagihanDenda['anggota']->nama_lengkap }}</strong>
                                <span>{{ $tagihanDenda['anggota']->nim_nidn }} &bull; {{ $tagihanDenda['jumlah'] }} tagihan</span>
                            </div>
                            <div class="denda-list__amount">
                                <strong>Rp{{ number_format($tagihanDenda['total'], 0, ',', '.') }}</strong>
                                <a href="{{ route('petugas.sirkulasi', ['q' => $tagihanDenda['anggota']->nim_nidn]) }}#panel-denda-anggota">Tangani</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel" aria-labelledby="hold-title">
            <div class="panel__head">
                <div>
                    <h2 id="hold-title">Hold Shelf</h2>
                    <p>Buku siap diambil di meja</p>
                </div>
                <span class="tag {{ ($reservasiSiapCount ?? 0) > 0 ? 'tag--ok' : 'tag--info' }}">{{ $reservasiSiapCount ?? 0 }} siap</span>
            </div>

            @if ($holdShelf->isEmpty())
                <div class="empty-state">
                    <strong>Hold shelf kosong</strong>
                    <span>Reservasi siap diambil akan tampil di sini.</span>
                </div>
            @else
                <ul class="hold-list">
                    @foreach ($holdShelf as $reservasi)
                        <li>
                            <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($reservasi->buku->judul_buku, 0, 2)) }}</span>
                            <div class="hold-list__body">
                                <strong>{{ $reservasi->buku->judul_buku }}</strong>
                                <span>{{ $reservasi->anggota->nama_lengkap }} &bull; Batas {{ $reservasi->batas_ambil ? $reservasi->batas_ambil->format('d M, H:i') : '-' }}</span>
                            </div>
                            <a href="{{ route('petugas.sirkulasi', ['q' => $reservasi->anggota->nim_nidn, 'reservasi' => $reservasi->id_reservasi]) }}" class="btn btn--xs btn--soft">Serahkan</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var btns = document.querySelectorAll('[data-queue-filter]');
    var rows = document.querySelectorAll('[data-queue-row]');
    var emptyRow = document.querySelector('[data-queue-empty]');

    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var filter = btn.getAttribute('data-queue-filter');
            btns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });

            var visible = 0;
            rows.forEach(function (row) {
                var match = filter === 'all' || row.getAttribute('data-queue-type') === filter;
                row.hidden = !match;
                if (match) visible++;
            });

            if (emptyRow) emptyRow.hidden = visible > 0;
        });
    });
})();
</script>
@endpush
@endsection
