@extends('petugas.layouts.app')
@section('title', 'Dashboard Petugas')
@section('breadcrumb', 'Dashboard')

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-pages.css' }}?v=1">
<style>
    .dash-simple { display:flex; flex-direction:column; gap:20px; }
    .dash-hero { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:20px 22px; background:linear-gradient(135deg,#1d4ed8 0%,#2563eb 60%,#3b82f6 100%); border-radius:16px; color:#fff; }
    .dash-hero h1 { margin:4px 0 6px; font-size:24px; line-height:1.2; font-weight:700; color:#fff; }
    .dash-hero p { margin:0; font-size:13px; color:rgba(255,255,255,.88); max-width:680px; }
    .dash-hero .eyebrow { display:inline-flex; align-items:center; gap:8px; font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:rgba(255,255,255,.9); }
    .dash-hero .eyebrow::before { content:''; width:8px; height:8px; border-radius:50%; background:#86efac; box-shadow:0 0 0 4px rgba(134,239,172,.2); }
    .dash-hero__actions { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .btn-light { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:10px; background:#fff; color:#1d4ed8; font-size:12px; font-weight:700; text-decoration:none; border:1px solid rgba(255,255,255,.6); }
    .btn-light:hover { background:#eff6ff; }
    .btn-ghost { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:10px; background:rgba(255,255,255,.14); color:#fff; font-size:12px; font-weight:700; text-decoration:none; border:1px solid rgba(255,255,255,.28); }
    .btn-ghost:hover { background:rgba(255,255,255,.22); }
    .kpi-simple { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:14px; }
    .kpi-s { background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:16px 18px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .kpi-s__label { display:block; font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.04em; margin-bottom:8px; }
    .kpi-s__value { display:flex; align-items:baseline; gap:6px; font-size:30px; line-height:1; font-weight:800; color:#0f172a; }
    .kpi-s__value small { font-size:12px; font-weight:600; color:#64748b; }
    .kpi-s__meta { margin-top:10px; font-size:11px; color:#64748b; line-height:1.5; }
    .kpi-s--warn { border-color:#fde68a; background:#fffbeb; }
    .kpi-s--danger { border-color:#fecaca; background:#fef2f2; }
    .kpi-s--ok { border-color:#bbf7d0; background:#f0fdf4; }
    .dash-grid { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(0,1fr); gap:18px; align-items:start; }
    .panel-s { background:#fff; border:1px solid #e5e7eb; border-radius:14px; overflow:hidden; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .panel-s__head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 18px; border-bottom:1px solid #eef2f7; }
    .panel-s__head h2 { margin:0; font-size:15px; font-weight:700; color:#0f172a; }
    .panel-s__head p { margin:4px 0 0; font-size:11px; color:#64748b; }
    .panel-s__body { padding:14px 18px; }
    .badge-count { display:inline-flex; align-items:center; justify-content:center; min-width:28px; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:800; background:#eff6ff; color:#1d4ed8; }
    .badge-count--warn { background:#fef3c7; color:#b45309; }
    .badge-count--danger { background:#fee2e2; color:#b91c1c; }
    .badge-count--ok { background:#dcfce7; color:#15803d; }
    .action-list { list-style:none; margin:0; padding:0; }
    .action-list li { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; padding:13px 0; border-bottom:1px solid #f1f5f9; }
    .action-list li:last-child { border-bottom:0; padding-bottom:2px; }
    .action-list__main { min-width:0; }
    .action-list__main strong { display:block; font-size:13px; color:#0f172a; margin-bottom:3px; }
    .action-list__main span { display:block; font-size:11px; color:#64748b; line-height:1.55; }
    .action-list__side { display:flex; flex-direction:column; align-items:flex-end; gap:8px; flex-shrink:0; }
    .pill { display:inline-flex; align-items:center; gap:6px; padding:5px 10px; border-radius:999px; font-size:10px; font-weight:700; white-space:nowrap; }
    .pill--danger { background:#fee2e2; color:#b91c1c; }
    .pill--warn { background:#fef3c7; color:#b45309; }
    .pill--info { background:#dbeafe; color:#1d4ed8; }
    .pill--ok { background:#dcfce7; color:#15803d; }
    .link-mini { font-size:11px; font-weight:700; color:#2563eb; text-decoration:none; }
    .link-mini:hover { text-decoration:underline; }
    .stack { display:flex; flex-direction:column; gap:18px; }
    .simple-table { width:100%; border-collapse:collapse; font-size:12px; }
    .simple-table th { text-align:left; padding:10px 12px; font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.04em; background:#f8fafc; border-bottom:1px solid #e5e7eb; }
    .simple-table td { padding:12px; border-bottom:1px solid #f1f5f9; vertical-align:top; color:#334155; }
    .simple-table tr:last-child td { border-bottom:0; }
    .empty-mini { padding:18px 10px; text-align:center; color:#64748b; font-size:12px; }
    .empty-mini strong { display:block; color:#0f172a; margin-bottom:4px; font-size:13px; }
    .quick-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; }
    .quick-card { display:flex; gap:12px; align-items:flex-start; padding:14px; border:1px solid #e5e7eb; border-radius:12px; text-decoration:none; background:#fff; }
    .quick-card:hover { border-color:#bfdbfe; background:#f8fbff; }
    .quick-card__icon { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#eff6ff; color:#2563eb; flex-shrink:0; font-weight:800; }
    .quick-card strong { display:block; font-size:13px; color:#0f172a; margin-bottom:3px; }
    .quick-card span { display:block; font-size:11px; color:#64748b; line-height:1.5; }
    @media (max-width: 1100px) { .kpi-simple { grid-template-columns:repeat(2,minmax(0,1fr)); } .dash-grid { grid-template-columns:1fr; } }
    @media (max-width: 700px) { .kpi-simple,.quick-grid { grid-template-columns:1fr; } .dash-hero { padding:18px; } .dash-hero h1{font-size:20px;} .action-list li{flex-direction:column;} .action-list__side{align-items:flex-start;} }
</style>
@endpush

@section('content')
<div class="dash-simple">
    <section class="dash-hero" aria-labelledby="page-title">
        <div>
            <span class="eyebrow">Mode Pantau</span>
            <h1 id="page-title">Dashboard Petugas</h1>
            <p>Pantau kondisi layanan hari ini dengan cepat. Untuk proses pinjam, kembali, ACC pengajuan, dan pembayaran denda, buka Meja Sirkulasi.</p>
        </div>
        <div class="dash-hero__actions">
            <a class="btn-light" href="{{ route('petugas.sirkulasi') }}">Buka Meja Sirkulasi</a>
            <a class="btn-ghost" href="{{ route('petugas.ringkasan') }}">Lihat Ringkasan Lengkap</a>
        </div>
    </section>

    @if (session('status') || session('error'))
        <div style="padding:12px 16px;border:1px solid {{ session('error') ? '#fecaca' : '#bbf7d0' }};border-radius:10px;background:{{ session('error') ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
            {{ session('status') ?? session('error') }}
        </div>
    @endif

    <section class="kpi-simple" aria-label="Ringkasan KPI">
        <article class="kpi-s {{ ($tindakanCount ?? 0) > 0 ? 'kpi-s--warn' : 'kpi-s--ok' }}">
            <span class="kpi-s__label">Perlu Tindakan</span>
            <div class="kpi-s__value">{{ $tindakanCount ?? 0 }} <small>item</small></div>
            <div class="kpi-s__meta">Pengembalian, denda, dan reservasi yang perlu diproses.</div>
        </article>
        <article class="kpi-s {{ ($pengajuanPinjamCount ?? 0) > 0 ? 'kpi-s--warn' : '' }}">
            <span class="kpi-s__label">Menunggu ACC</span>
            <div class="kpi-s__value">{{ $pengajuanPinjamCount ?? 0 }} <small>pengajuan</small></div>
            <div class="kpi-s__meta">Pengajuan pinjam langsung dari aplikasi mobile.</div>
        </article>
        <article class="kpi-s">
            <span class="kpi-s__label">Transaksi Hari Ini</span>
            <div class="kpi-s__value">{{ $transaksiHariIni ?? 0 }} <small>transaksi</small></div>
            <div class="kpi-s__meta">{{ $pinjamHariIni ?? 0 }} pinjam ? {{ $kembaliHariIni ?? 0 }} kembali.</div>
        </article>
        <article class="kpi-s {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'kpi-s--danger' : 'kpi-s--ok' }}">
            <span class="kpi-s__label">Denda Belum Lunas</span>
            <div class="kpi-s__value">{{ $dendaBelumLunasAnggotaCount ?? 0 }} <small>anggota</small></div>
            <div class="kpi-s__meta">Total Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}.</div>
        </article>
    </section>

    <section class="quick-grid" aria-label="Aksi cepat">
        <a class="quick-card" href="{{ route('petugas.sirkulasi') }}">
            <div class="quick-card__icon">1</div>
            <div><strong>Layani Sirkulasi</strong><span>Scan anggota, proses pinjam/kembali, dan selesaikan tindakan.</span></div>
        </a>
        <a class="quick-card" href="{{ route('petugas.sirkulasi') }}#panel-persetujuan">
            <div class="quick-card__icon">2</div>
            <div><strong>Persetujuan Mobile</strong><span>Cek dan proses pengajuan peminjaman yang masuk dari aplikasi.</span></div>
        </a>
        <a class="quick-card" href="{{ route('petugas.transaksi') }}">
            <div class="quick-card__icon">3</div>
            <div><strong>Riwayat Transaksi</strong><span>Lihat transaksi shift dan riwayat peminjaman/pengembalian.</span></div>
        </a>
    </section>

    <div class="dash-grid">
        <section class="panel-s" aria-labelledby="tindakan-title">
            <div class="panel-s__head">
                <div>
                    <h2 id="tindakan-title">Perlu Tindakan</h2>
                    <p>Prioritas layanan yang sebaiknya diproses lebih dulu.</p>
                </div>
                <span class="badge-count {{ ($tindakanCount ?? 0) > 0 ? 'badge-count--warn' : 'badge-count--ok' }}">{{ $tindakanCount ?? 0 }}</span>
            </div>
            <div class="panel-s__body">
                @if (($tindakan ?? collect())->isEmpty())
                    <div class="empty-mini">
                        <strong>Tidak ada tindakan mendesak</strong>
                        <span>Semua antrian utama sudah aman untuk saat ini.</span>
                    </div>
                @else
                    <ul class="action-list">
                        @foreach ($tindakan as $item)
                            <li>
                                <div class="action-list__main">
                                    <strong>{{ $item['nama'] }}</strong>
                                    <span>{{ $item['layanan'] }} ? {{ $item['detail'] }}</span>
                                    <span>{{ $item['identitas'] }}</span>
                                </div>
                                <div class="action-list__side">
                                    <span class="pill {{ $item['status_class'] === 'status--danger' ? 'pill--danger' : ($item['status_class'] === 'status--warn' ? 'pill--warn' : ($item['status_class'] === 'status--ok' ? 'pill--ok' : 'pill--info')) }}">{{ $item['status'] }}</span>
                                    <a class="link-mini" href="{{ $item['url'] }}">Proses</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <div class="stack">
            <section class="panel-s" aria-labelledby="approval-title">
                <div class="panel-s__head">
                    <div>
                        <h2 id="approval-title">Pengajuan Menunggu Persetujuan</h2>
                        <p>Pinjam langsung dari aplikasi yang menunggu ACC petugas.</p>
                    </div>
                    <span class="badge-count {{ ($pengajuanPinjamCount ?? 0) > 0 ? 'badge-count--warn' : '' }}">{{ $pengajuanPinjamCount ?? 0 }}</span>
                </div>
                <div class="panel-s__body">
                    @forelse (($pengajuanPinjam ?? collect())->take(5) as $p)
                        @php($anggotaNama = $p->anggota?->nama_lengkap ?? 'Anggota')
                        <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;">
                            <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;">
                                <div>
                                    <strong style="display:block;font-size:13px;color:#0f172a;">{{ $anggotaNama }}</strong>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:3px;">{{ $p->details->map(fn($d) => $d->buku?->judul_buku)->filter()->join(', ') ?: 'Buku tidak tersedia' }}</span>
                                </div>
                                <span class="pill pill--warn">{{ (int)($p->durasi_hari ?? 7) }} hari</span>
                            </div>
                        </div>
                    @empty
                        <div class="empty-mini">
                            <strong>Tidak ada pengajuan menunggu</strong>
                            <span>Pengajuan mobile baru akan muncul di sini.</span>
                        </div>
                    @endforelse
                    @if (($pengajuanPinjamCount ?? 0) > 0)
                        <div style="margin-top:12px;"><a class="link-mini" href="{{ route('petugas.sirkulasi') }}#panel-persetujuan">Lihat semua pengajuan ?</a></div>
                    @endif
                </div>
            </section>

            <section class="panel-s" aria-labelledby="hold-title">
                <div class="panel-s__head">
                    <div>
                        <h2 id="hold-title">Hold Shelf</h2>
                        <p>Buku siap diambil anggota di meja sirkulasi.</p>
                    </div>
                    <span class="badge-count {{ ($reservasiSiapCount ?? 0) > 0 ? 'badge-count--ok' : '' }}">{{ $reservasiSiapCount ?? 0 }}</span>
                </div>
                <div class="panel-s__body">
                    @forelse (($holdShelf ?? collect()) as $r)
                        <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;">
                            <strong style="display:block;font-size:13px;color:#0f172a;">{{ $r->buku?->judul_buku ?? 'Buku' }}</strong>
                            <span style="display:block;font-size:11px;color:#64748b;margin-top:3px;">{{ $r->anggota?->nama_lengkap ?? '-' }} ? batas ambil {{ $r->batas_ambil?->format('d M Y H:i') ?? '-' }}</span>
                        </div>
                    @empty
                        <div class="empty-mini">
                            <strong>Tidak ada buku di hold shelf</strong>
                            <span>Reservasi siap ambil akan tampil di sini.</span>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <div class="dash-grid">
        <section class="panel-s" aria-labelledby="denda-title">
            <div class="panel-s__head">
                <div>
                    <h2 id="denda-title">Denda Belum Lunas</h2>
                    <p>Anggota dengan tagihan yang perlu ditindaklanjuti.</p>
                </div>
                <span class="badge-count {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'badge-count--danger' : 'badge-count--ok' }}">{{ $dendaBelumLunasAnggotaCount ?? 0 }}</span>
            </div>
            <div class="panel-s__body" style="padding:0;">
                @if (($dendaPerAnggota ?? collect())->isEmpty())
                    <div class="empty-mini" style="padding:22px 18px;">
                        <strong>Tidak ada denda tertunggak</strong>
                        <span>Semua pembayaran denda sudah lunas.</span>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="simple-table">
                            <thead>
                                <tr><th>Anggota</th><th>Tagihan</th><th>Total</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach (($dendaPerAnggota ?? collect())->take(6) as $tagihan)
                                    <tr>
                                        <td>
                                            <strong style="display:block;color:#0f172a;">{{ $tagihan['anggota']->nama_lengkap }}</strong>
                                            <span style="font-size:11px;color:#64748b;">{{ $tagihan['anggota']->nim_nidn }}</span>
                                        </td>
                                        <td>{{ $tagihan['jumlah'] }} tagihan</td>
                                        <td style="font-weight:700;color:#b91c1c;">Rp{{ number_format($tagihan['total'], 0, ',', '.') }}</td>
                                        <td><a class="link-mini" href="{{ route('petugas.sirkulasi', ['q' => $tagihan['anggota']->nim_nidn]) }}#panel-denda-anggota">Tangani</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section class="panel-s" aria-labelledby="kas-title">
            <div class="panel-s__head">
                <div>
                    <h2 id="kas-title">Kas Denda Hari Ini</h2>
                    <p>Ringkasan penerimaan denda pada hari ini.</p>
                </div>
                <span class="badge-count">{{ $dendaHariIniCount ?? 0 }}</span>
            </div>
            <div class="panel-s__body">
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;"><span style="color:#64748b;">Total diterima</span><strong style="color:#0f172a;">Rp{{ number_format($dendaHariIniTotal ?? 0, 0, ',', '.') }}</strong></div>
                    <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;"><span style="color:#64748b;">Tunai</span><strong style="color:#0f172a;">Rp{{ number_format($dendaHariIniTunai ?? 0, 0, ',', '.') }}</strong></div>
                    <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;"><span style="color:#64748b;">QRIS</span><strong style="color:#0f172a;">Rp{{ number_format($dendaHariIniQris ?? 0, 0, ',', '.') }}</strong></div>
                    <div style="margin-top:6px;padding-top:12px;border-top:1px solid #eef2f7;font-size:11px;color:#64748b;line-height:1.6;">
                        {{ $terlambatCount ?? 0 }} pinjaman terlambat ? {{ $peminjamanAktifCount ?? 0 }} pinjaman aktif ? {{ $reservasiSiapCount ?? 0 }} hold shelf.
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
