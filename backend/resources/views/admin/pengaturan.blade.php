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
            <span class="status-inline"><span class="dot"></span>Konfigurasi valid</span>
        </p>
    </div>
    <div class="page-actions">
        <button type="reset" form="settings-form" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/>
            </svg>
            Reset Default
        </button>
        <button type="submit" form="settings-form" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/>
            </svg>
            Simpan Perubahan
        </button>
    </div>
</section>

<form id="settings-form" method="GET" action="{{ route('admin.pengaturan') }}" class="settings-layout">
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
                            <input type="number" value="7" min="1" max="30">
                            <span class="field-control__suffix">hari</span>
                        </div>
                        <small>Masa pinjam standar untuk mahasiswa S1.</small>
                    </label>
                    <label class="field">
                        <span>Maksimal Buku per Anggota</span>
                        <div class="field-control">
                            <input type="number" value="3" min="1" max="10">
                            <span class="field-control__suffix">judul</span>
                        </div>
                        <small>Berlaku untuk jenjang S1 / Sarjana.</small>
                    </label>
                    <label class="field">
                        <span>Batas Perpanjangan</span>
                        <div class="field-control">
                            <input type="number" value="1" min="0" max="5">
                            <span class="field-control__suffix">kali</span>
                        </div>
                        <small>Perpanjangan dapat dilakukan sebelum jatuh tempo.</small>
                    </label>
                    <label class="field">
                        <span>Toleransi Drop-Box</span>
                        <div class="field-control">
                            <input type="number" value="1" min="0" max="7">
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
                    <p>Tarif keterlambatan dan metode pembayaran</p>
                </div>
                <span class="tag tag--warn">Keuangan</span>
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Tarif Denda per Hari</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" value="1000" min="0" step="500">
                        </div>
                        <small>Dihitung per hari keterlambatan per buku.</small>
                    </label>
                    <label class="field">
                        <span>Plafon Denda Maksimum</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" value="31000" min="0" step="1000">
                        </div>
                        <small>Batas pemblokiran pinjam baru.</small>
                    </label>
                    <label class="field">
                        <span>Metode Pembayaran</span>
                        <select class="field-select">
                            <option selected>QRIS &amp; Tunai</option>
                            <option>QRIS saja</option>
                            <option>Tunai saja</option>
                            <option>Transfer bank</option>
                        </select>
                        <small>Gateway utama: Midtrans.</small>
                    </label>
                    <label class="field">
                        <span>Denda Kerusakan</span>
                        <div class="field-control">
                            <span class="field-control__prefix">Rp</span>
                            <input type="number" value="25000" min="0" step="5000">
                        </div>
                        <small>Biaya penggantian kondisi buku rusak.</small>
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
                <span class="tag tag--ok">SSL A+</span>
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Batas Idle Sesi</span>
                        <select class="field-select">
                            <option>15 menit</option>
                            <option selected>30 menit</option>
                            <option>60 menit</option>
                            <option>120 menit</option>
                        </select>
                        <small>Sesi otomatis berakhir saat tidak aktif.</small>
                    </label>
                    <label class="field">
                        <span>IP Whitelist</span>
                        <div class="field-control">
                            <input type="text" value="192.168.10.0/24">
                        </div>
                        <small>Jaringan yang diizinkan mengakses portal admin.</small>
                    </label>
                </div>

                <div class="switch-list">
                    <label class="switch-row">
                        <span><strong>Autentikasi Dua Faktor</strong><small>Wajib untuk seluruh akun admin dan petugas.</small></span>
                        <span class="switch"><input type="checkbox" checked><span class="switch__track"></span></span>
                    </label>
                    <label class="switch-row">
                        <span><strong>Paksa Logout Sesi Lain</strong><small>Cabut sesi lama setiap kali password berubah.</small></span>
                        <span class="switch"><input type="checkbox" checked><span class="switch__track"></span></span>
                    </label>
                    <label class="switch-row">
                        <span><strong>Percobaan Login Terbatas</strong><small>Blokir sementara setelah 5 percobaan gagal.</small></span>
                        <span class="switch"><input type="checkbox" checked><span class="switch__track"></span></span>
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
                <span class="tag">cluster-pustaka-01</span>
            </div>
            <div class="settings-card__body">
                <div class="field-grid">
                    <label class="field">
                        <span>Nama Perpustakaan</span>
                        <div class="field-control">
                            <input type="text" value="SiPustaka — Perpustakaan Universitas">
                        </div>
                    </label>
                    <label class="field">
                        <span>Node ID</span>
                        <div class="field-control">
                            <input type="text" value="cluster-pustaka-01">
                        </div>
                    </label>
                    <label class="field">
                        <span>Zona Waktu</span>
                        <select class="field-select">
                            <option selected>UTC+7 (WIB)</option>
                            <option>UTC+8 (WITA)</option>
                            <option>UTC+9 (WIT)</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Kontak Bantuan</span>
                        <div class="field-control">
                            <input type="text" value="Ext. 3120 — Divisi IT">
                        </div>
                    </label>
                </div>

                <div class="switch-list">
                    <label class="switch-row">
                        <span><strong>Mode Maintenance</strong><small>Tampilkan halaman pemeliharaan untuk pengguna umum.</small></span>
                        <span class="switch"><input type="checkbox"><span class="switch__track"></span></span>
                    </label>
                    <label class="switch-row">
                        <span><strong>Sinkronisasi SIAKAD Otomatis</strong><small>Perbarui data sivitas akademika setiap 6 jam.</small></span>
                        <span class="switch"><input type="checkbox" checked><span class="switch__track"></span></span>
                    </label>
                </div>
            </div>
        </section>
    </div>

    <div class="settings-actions">
        <span>Perubahan akan dicatat pada audit trail sistem.</span>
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
                <p>Ringkasan parameter yang sedang berlaku</p>
            </div>
            <span class="tag tag--ok">Valid</span>
        </div>
        <div class="config-list config-list--wide">
            <div class="config-row">
                <div><span>Plafon Denda Maksimum</span><small>Batas pemblokiran pinjam baru</small></div>
                <strong>Rp 31.000</strong>
            </div>
            <div class="config-row">
                <div><span>Durasi Pinjam Reguler</span><small>Maksimal perpanjangan 1x</small></div>
                <strong>7 Hari</strong>
            </div>
            <div class="config-row">
                <div><span>Toleransi Drop-Box</span><small>Grace period pengembalian</small></div>
                <strong>Aktif (+1 Hari)</strong>
            </div>
            <div class="config-row">
                <div><span>Maksimal Buku per Mahasiswa</span><small>Jenjang S1 / Sarjana</small></div>
                <strong>3 Judul</strong>
            </div>
            <div class="config-row">
                <div><span>Enkripsi &amp; SSL</span><small>Sertifikat valid hingga 28 Feb 2026</small></div>
                <strong>A+ Grade</strong>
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
                <li class="activity-item">
                    <span class="activity-icon activity-icon--ok" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head"><strong>Plafon denda diperbarui</strong><span>2 jam lalu</span></div>
                        <p>Admin Sistem IT mengubah plafon dari Rp 25.000 menjadi Rp 31.000.</p>
                    </div>
                </li>
                <li class="activity-item">
                    <span class="activity-icon activity-icon--info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head"><strong>Batas idle sesi diubah</strong><span>Kemarin</span></div>
                        <p>Durasi sesi diperpanjang dari 15 menit menjadi 30 menit.</p>
                    </div>
                </li>
                <li class="activity-item">
                    <span class="activity-icon activity-icon--purple" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head"><strong>2FA diaktifkan</strong><span>3 hari lalu</span></div>
                        <p>Seluruh akun admin dan petugas wajib menggunakan 2FA.</p>
                    </div>
                </li>
            </ol>
        </section>

        <section class="integrity-card">
            <span class="integrity-card__badge">SiPustaka Integritas</span>
            <strong>Konfigurasi tersinkron</strong>
            <p>Parameter aktif telah direplikasi ke node standby dan sesuai dengan kebijakan perpustakaan.</p>
        </section>
    </aside>
</div>
@endsection
