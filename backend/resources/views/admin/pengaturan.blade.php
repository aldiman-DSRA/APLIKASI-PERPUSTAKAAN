@extends('admin.layouts.app')

@section('title', 'Pengaturan Sistem')
@section('breadcrumb', 'Pengaturan Sistem')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Admin Panel</span>
        <h1>Pengaturan Sistem</h1>
        <p class="page-sub">
            Konfigurasi kebijakan sirkulasi, denda, keamanan, dan identitas layanan perpustakaan.
            <span class="status-inline"><span class="dot"></span>Tersimpan di database</span>
        </p>
    </div>
    <div class="page-actions">
        <form method="POST" action="{{ route('admin.pengaturan.reset') }}" onsubmit="return confirm('Kembalikan semua pengaturan ke nilai default?')">
            @csrf
            <button type="submit" class="btn btn--secondary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/>
                </svg>
                Reset Default
            </button>
        </form>
        <button type="submit" form="settings-form" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/>
            </svg>
            Simpan Perubahan
        </button>
    </div>
</section>

@if (session('status'))
    <div style="margin-bottom:18px;padding:12px 16px;border:1px solid #bbf7d0;border-radius:10px;background:#f0fdf4;color:#15803d;font-size:12px;font-weight:600;" role="status">
        {{ session('status') }}
    </div>
@endif
@if (session('error') || $errors->any())
    <div style="margin-bottom:18px;padding:12px 16px;border:1px solid #fecaca;border-radius:10px;background:#fef2f2;color:#b91c1c;font-size:12px;font-weight:600;" role="alert">
        {{ $errors->any() ? $errors->first() : session('error') }}
    </div>
@endif

<form id="settings-form" method="POST" action="{{ route('admin.pengaturan.update') }}" class="settings-layout">
    @csrf
    @method('PUT')

    <div class="settings-grid">
        <section class="panel settings-card" id="kebijakan" aria-labelledby="policy-title">
            <div class="panel__head">
                <div>
                    <h2 id="policy-title">Kebijakan Sirkulasi</h2>
                    <p>Aturan peminjaman dan pengembalian koleksi</p>
                </div>
                <span class="tag tag--info">Sirkulasi</span>
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Durasi Pinjam Reguler</span>
                        <div class="field-control">
                            <input type="number" name="durasi_pinjam_reguler" value="{{ old('durasi_pinjam_reguler', $settings['durasi_pinjam_reguler']) }}" min="1" max="30" required>
                            <span class="field-control__suffix">hari</span>
                        </div>
                        <small>Masa pinjam default saat petugas mencatat peminjaman.</small>
                    </label>
                    <label class="field">
                        <span>Maksimal Buku per Anggota</span>
                        <div class="field-control">
                            <input type="number" name="maksimal_buku_per_anggota" value="{{ old('maksimal_buku_per_anggota', $settings['maksimal_buku_per_anggota']) }}" min="1" max="10" required>
                            <span class="field-control__suffix">judul</span>
                        </div>
                        <small>Berlaku di meja sirkulasi maupun aplikasi mobile.</small>
                    </label>
                    <label class="field">
                        <span>Batas Perpanjangan</span>
                        <div class="field-control">
                            <input type="number" name="batas_perpanjangan" value="{{ old('batas_perpanjangan', $settings['batas_perpanjangan']) }}" min="0" max="5" required>
                            <span class="field-control__suffix">kali</span>
                        </div>
                        <small>Maksimal perpanjangan per transaksi sebelum jatuh tempo.</small>
                    </label>
                    <label class="field">
                        <span>Toleransi Drop-Box</span>
                        <div class="field-control">
                            <input type="number" name="toleransi_drop_box" value="{{ old('toleransi_drop_box', $settings['toleransi_drop_box']) }}" min="0" max="7" required>
                            <span class="field-control__suffix">hari</span>
                        </div>
                        <small>Grace period pengembalian mandiri.</small>
                    </label>
                </div>
            </div>
        </section>

        <section class="panel settings-card" id="denda" aria-labelledby="fine-title">
            <div class="panel__head">
                <div>
                    <h2 id="fine-title">Denda &amp; Pembayaran</h2>
                    <p>Tarif keterlambatan, kerusakan, kehilangan, dan metode pembayaran</p>
                </div>
                <span class="tag tag--warn">Keuangan</span>
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Tarif Denda per Hari</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" name="tarif_denda_per_hari" value="{{ old('tarif_denda_per_hari', $settings['tarif_denda_per_hari']) }}" min="0" step="500" required>
                        </div>
                        <small>Dihitung per hari keterlambatan per buku.</small>
                    </label>
                    <label class="field">
                        <span>Plafon Denda Maksimum</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" name="plafon_denda_maksimum" value="{{ old('plafon_denda_maksimum', $settings['plafon_denda_maksimum']) }}" min="0" step="1000" required>
                        </div>
                        <small>Referensi batas denda peminjaman.</small>
                    </label>
                    <label class="field">
                        <span>Metode Pembayaran</span>
                        @php($metode = old('metode_pembayaran', $settings['metode_pembayaran']))
                        <select class="field-select" name="metode_pembayaran">
                            @foreach (['QRIS & Tunai', 'QRIS saja', 'Tunai saja', 'Transfer bank'] as $opt)
                                <option value="{{ $opt }}" @selected($metode === $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <small>Metode pelunasan di meja sirkulasi.</small>
                    </label>
                    <label class="field">
                        <span>Denda Kerusakan</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" name="denda_kerusakan" value="{{ old('denda_kerusakan', $settings['denda_kerusakan']) }}" min="0" step="1000" required>
                        </div>
                        <small>Default biaya penggantian buku kondisi Rusak.</small>
                    </label>
                    <label class="field">
                        <span>Denda Kehilangan</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" name="denda_kehilangan" value="{{ old('denda_kehilangan', $settings['denda_kehilangan']) }}" min="0" step="1000" required>
                        </div>
                        <small>Default biaya penggantian buku kondisi Hilang.</small>
                    </label>
                </div>
            </div>
        </section>

        <section class="panel settings-card" aria-labelledby="security-title">
            <div class="panel__head">
                <div>
                    <h2 id="security-title">Keamanan &amp; Sesi</h2>
                    <p>Perlindungan akun dan kontrol akses portal</p>
                </div>
                <span class="tag tag--warn">Sebagian belum aktif</span>
            </div>
            <div style="padding:12px 20px;border-bottom:1px solid var(--line);background:#fffbeb;color:#92400e;font-size:11px;font-weight:600;">
                Catatan: nilai disimpan, namun beberapa opsi belum diterapkan ke perilaku sistem (lihat label "Belum aktif"). Jangan anggap sebagai kontrol keamanan aktif.
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Batas Idle Sesi</span>
                        @php($idle = (int) old('batas_idle_sesi', $settings['batas_idle_sesi']))
                        <select class="field-select" name="batas_idle_sesi">
                            @foreach ([15, 30, 60, 120] as $menit)
                                <option value="{{ $menit }}" @selected($idle === $menit)>{{ $menit }} menit</option>
                            @endforeach
                        </select>
                        <small>Sesi otomatis berakhir saat tidak aktif.</small>
                    </label>
                    <label class="field">
                        <span>IP Whitelist <span class="tag" style="margin-left:6px;">Belum aktif</span></span>
                        <div class="field-control">
                            <input type="text" name="ip_whitelist" value="{{ old('ip_whitelist', $settings['ip_whitelist']) }}">
                        </div>
                        <small>Disimpan sebagai referensi konfigurasi. Pembatasan IP belum diterapkan oleh middleware.</small>
                    </label>
                </div>

                <div class="switch-list">
                    <label class="switch-row">
                        <span><strong>Autentikasi Dua Faktor <span class="tag" style="margin-left:6px;">Belum aktif</span></strong><small>Disimpan sebagai preferensi. Alur 2FA belum diimplementasikan.</small></span>
                        <span class="switch">
                            <input type="hidden" name="two_factor_enabled" value="0">
                            <input type="checkbox" name="two_factor_enabled" value="1" @checked(old('two_factor_enabled', $settings['two_factor_enabled']) == '1')>
                            <span class="switch__track"></span>
                        </span>
                    </label>
                    <label class="switch-row">
                        <span><strong>Paksa Logout Sesi Lain <span class="tag" style="margin-left:6px;">Belum aktif</span></strong><small>Disimpan sebagai preferensi. Pencabutan sesi lama belum diimplementasikan.</small></span>
                        <span class="switch">
                            <input type="hidden" name="force_logout_other_sessions" value="0">
                            <input type="checkbox" name="force_logout_other_sessions" value="1" @checked(old('force_logout_other_sessions', $settings['force_logout_other_sessions']) == '1')>
                            <span class="switch__track"></span>
                        </span>
                    </label>
                    <label class="switch-row">
                        <span><strong>Percobaan Login Terbatas <span class="tag" style="margin-left:6px;">Belum aktif</span></strong><small>Disimpan sebagai preferensi. Batas percobaan login belum membaca pengaturan ini.</small></span>
                        <span class="switch">
                            <input type="hidden" name="limit_login_attempts" value="0">
                            <input type="checkbox" name="limit_login_attempts" value="1" @checked(old('limit_login_attempts', $settings['limit_login_attempts']) == '1')>
                            <span class="switch__track"></span>
                        </span>
                    </label>
                </div>
            </div>
        </section>

        <section class="panel settings-card" aria-labelledby="identity-title">
            <div class="panel__head">
                <div>
                    <h2 id="identity-title">Identitas &amp; Node Layanan</h2>
                    <p>Informasi instance dan zona waktu sistem</p>
                </div>
                <span class="tag">{{ $settings['node_id'] }}</span>
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Nama Perpustakaan</span>
                        <div class="field-control">
                            <input type="text" name="nama_perpustakaan" value="{{ old('nama_perpustakaan', $settings['nama_perpustakaan']) }}" required>
                        </div>
                    </label>
                    <label class="field">
                        <span>Node ID</span>
                        <div class="field-control">
                            <input type="text" name="node_id" value="{{ old('node_id', $settings['node_id']) }}" required>
                        </div>
                    </label>
                    <label class="field">
                        <span>Zona Waktu</span>
                        @php($zona = old('zona_waktu', $settings['zona_waktu']))
                        <select class="field-select" name="zona_waktu">
                            @foreach (['UTC+7 (WIB)', 'UTC+8 (WITA)', 'UTC+9 (WIT)'] as $z)
                                <option value="{{ $z }}" @selected($zona === $z)>{{ $z }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span>Kontak Bantuan</span>
                        <div class="field-control">
                            <input type="text" name="kontak_bantuan" value="{{ old('kontak_bantuan', $settings['kontak_bantuan']) }}">
                        </div>
                    </label>
                </div>

                <div class="switch-list">
                    <label class="switch-row">
                        <span><strong>Mode Maintenance <span class="tag" style="margin-left:6px;">Belum aktif</span></strong><small>Disimpan sebagai status. Belum mengunci akses layanan.</small></span>
                        <span class="switch">
                            <input type="hidden" name="maintenance_mode" value="0">
                            <input type="checkbox" name="maintenance_mode" value="1" @checked(old('maintenance_mode', $settings['maintenance_mode']) == '1')>
                            <span class="switch__track"></span>
                        </span>
                    </label>
                    <label class="switch-row">
                        <span><strong>Sinkronisasi SIAKAD Otomatis <span class="tag" style="margin-left:6px;">Belum aktif</span></strong><small>Disimpan sebagai preferensi. Sinkronisasi otomatis belum dijalankan.</small></span>
                        <span class="switch">
                            <input type="hidden" name="siakad_sync_auto" value="0">
                            <input type="checkbox" name="siakad_sync_auto" value="1" @checked(old('siakad_sync_auto', $settings['siakad_sync_auto']) == '1')>
                            <span class="switch__track"></span>
                        </span>
                    </label>
                </div>
            </div>
        </section>
    </div>

    <div class="settings-actions">
        <span>Perubahan disimpan ke database dan dicatat pada audit trail sistem.</span>
        <div>
            <button type="reset" class="btn btn--secondary">Batalkan</button>
            <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
        </div>
    </div>
</form>

<div class="dashboard-grid admin-page-grid">
    <section class="panel" aria-labelledby="config-summary-title">
        <div class="panel__head">
            <div>
                <h2 id="config-summary-title">Status Konfigurasi Aktif</h2>
                <p>Ringkasan parameter yang sedang berlaku di sistem</p>
            </div>
            <span class="tag tag--ok">Valid</span>
        </div>
        <div class="config-list config-list--wide">
            <div class="config-row">
                <div><span>Tarif Denda Harian</span><small>Denda keterlambatan per buku per hari</small></div>
                <strong>Rp {{ number_format((float) $settings['tarif_denda_per_hari'], 0, ',', '.') }}</strong>
            </div>
            <div class="config-row">
                <div><span>Denda Kerusakan / Hilang</span><small>Default inspeksi pengembalian</small></div>
                <strong>Rp {{ number_format((float) $settings['denda_kerusakan'], 0, ',', '.') }} / Rp {{ number_format((float) $settings['denda_kehilangan'], 0, ',', '.') }}</strong>
            </div>
            <div class="config-row">
                <div><span>Durasi Pinjam Reguler</span><small>Maksimal perpanjangan {{ $settings['batas_perpanjangan'] }}x</small></div>
                <strong>{{ $settings['durasi_pinjam_reguler'] }} Hari</strong>
            </div>
            <div class="config-row">
                <div><span>Maksimal Buku per Anggota</span><small>Pinjaman aktif + pengajuan + reservasi</small></div>
                <strong>{{ $settings['maksimal_buku_per_anggota'] }} Judul</strong>
            </div>
            <div class="config-row">
                <div><span>Plafon Denda Maksimum</span><small>Parameter pembatasan pinjam</small></div>
                <strong>Rp {{ number_format((float) $settings['plafon_denda_maksimum'], 0, ',', '.') }}</strong>
            </div>
        </div>
    </section>

    <aside class="side-stack" aria-label="Riwayat konfigurasi">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Riwayat Perubahan</h2>
                    <p>Audit perubahan konfigurasi terakhir</p>
                </div>
            </div>
            <ol class="activity-list activity-list--compact">
                @forelse ($riwayat as $item)
                    <li class="activity-item">
                        <span class="activity-icon activity-icon--ok" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 6 9 17l-5-5"/>
                            </svg>
                        </span>
                        <div class="activity-item__body">
                            <div class="activity-item__head">
                                <strong>{{ $item->judul }}</strong>
                                <span>{{ $item->created_at ? $item->created_at->diffForHumans() : 'Baru saja' }}</span>
                            </div>
                            <p>{{ $item->deskripsi ?: '-' }}</p>
                        </div>
                    </li>
                @empty
                    <li class="activity-item">
                        <div class="activity-item__body">
                            <div class="activity-item__head"><strong>Belum ada perubahan</strong><span>-</span></div>
                            <p>Riwayat perubahan pengaturan akan tercatat otomatis setelah Anda menyimpan.</p>
                        </div>
                    </li>
                @endforelse
            </ol>
        </section>

        <section class="integrity-card">
            <span class="integrity-card__badge">SiPustaka Integritas</span>
            <strong>Konfigurasi tersinkron</strong>
            <p>Parameter yang disimpan langsung diterapkan ke Meja Sirkulasi dan API Aplikasi Mobile.</p>
        </section>
    </aside>
</div>
@endsection
