@extends('admin.layouts.app')

@section('title', 'Akun & Hak Akses')
@section('breadcrumb', 'Akun & Hak Akses')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Admin Panel</span>
        <h1>Akun &amp; Hak Akses</h1>
        <p class="page-sub">
            Kelola kredensial staf, peran pengguna, dan izin akses modul perpustakaan.
            <span class="status-inline"><span class="dot"></span>Semua akun staf aktif</span>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
            </svg>
            Audit Akses
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Tambah Akun
        </button>
    </div>
</section>

<section class="kpi-grid admin-kpi-grid" aria-label="Ringkasan akun dan hak akses">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Akun Staf</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">3 <small>akun</small></div>
        <div class="kpi__meta">Admin, petugas, dan kepala</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Peran Aktif</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">3 <small>peran</small></div>
        <div class="kpi__meta">RBAC terpusat</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Login 24 Jam</span>
            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">18 <small>sesi</small></div>
        <div class="kpi__meta">Tidak ada percobaan gagal</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">2FA Aktif</span>
            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path d="M12 15h.01"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">100% <small>staf</small></div>
        <div class="kpi__meta">Wajib untuk akses admin</div>
    </article>
</section>

<div class="dashboard-grid admin-page-grid">
    <section class="panel" aria-labelledby="account-table-title">
        <div class="panel__head">
            <div>
                <h2 id="account-table-title">Akun Petugas &amp; Administrator</h2>
                <p>Kredensial internal portal SiPustaka</p>
            </div>
            <span class="tag tag--ok">3 Aktif</span>
        </div>

        <div class="queue-tools">
            <label class="search-field">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <span class="visually-hidden">Cari akun</span>
                <input type="search" placeholder="Cari nama, username, atau peran..." autocomplete="off">
            </label>
            <select class="admin-select" aria-label="Filter peran">
                <option>Semua peran</option>
                <option>Admin</option>
                <option>Petugas</option>
                <option>Kepala</option>
            </select>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Akun</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Login Terakhir</th>
                        <th>2FA</th>
                        <th>Status</th>
                        <th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">AS</span>
                                <div><strong>Admin Sistem IT</strong><span>NIP. 19880412</span></div>
                            </div>
                        </td>
                        <td class="admin-mono">admin</td>
                        <td><span class="admin-role admin-role--admin">Superadmin</span></td>
                        <td class="cell-time">03 Des 2026, 08:42</td>
                        <td><span class="status status--ok"><span class="dot"></span>Aktif</span></td>
                        <td><span class="status status--ok"><span class="dot"></span>Aktif</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Edit</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">PS</span>
                                <div><strong>Petugas Sirkulasi</strong><span>NIP. 19920715</span></div>
                            </div>
                        </td>
                        <td class="admin-mono">petugas</td>
                        <td><span class="admin-role admin-role--petugas">Petugas</span></td>
                        <td class="cell-time">03 Des 2026, 07:15</td>
                        <td><span class="status status--ok"><span class="dot"></span>Aktif</span></td>
                        <td><span class="status status--ok"><span class="dot"></span>Aktif</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Edit</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">KP</span>
                                <div><strong>Kepala Perpustakaan</strong><span>NIP. 19780520</span></div>
                            </div>
                        </td>
                        <td class="admin-mono">kepala</td>
                        <td><span class="admin-role admin-role--kepala">Kepala</span></td>
                        <td class="cell-time">02 Des 2026, 16:10</td>
                        <td><span class="status status--ok"><span class="dot"></span>Aktif</span></td>
                        <td><span class="status status--ok"><span class="dot"></span>Aktif</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Edit</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span>Password seluruh akun dikelola melalui kebijakan keamanan pusat.</span>
            <div class="panel__links">
                <a href="{{ route('admin.pengaturan') }}">Pengaturan keamanan</a>
            </div>
        </div>
    </section>

    <aside class="side-stack" aria-label="Hak akses dan keamanan">
        <section class="panel" aria-labelledby="permission-title">
            <div class="panel__head">
                <div>
                    <h2 id="permission-title">Matriks Hak Akses</h2>
                    <p>Izin modul berdasarkan peran</p>
                </div>
                <span class="tag tag--info">RBAC</span>
            </div>
            <div class="permission-matrix">
                <div class="permission-matrix__head">
                    <span>Modul</span>
                    <span>Admin</span>
                    <span>Petugas</span>
                    <span>Kepala</span>
                </div>
                <div class="permission-matrix__row">
                    <span>Sirkulasi</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark">-</span>
                </div>
                <div class="permission-matrix__row">
                    <span>Validasi Anggota</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark">-</span>
                </div>
                <div class="permission-matrix__row">
                    <span>Laporan Eksekutif</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark">-</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                </div>
                <div class="permission-matrix__row">
                    <span>Pengaturan Sistem</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark">-</span>
                    <span class="permission-mark">-</span>
                </div>
                <div class="permission-matrix__row">
                    <span>Backup Database</span>
                    <span class="permission-mark permission-mark--yes">Ya</span>
                    <span class="permission-mark">-</span>
                    <span class="permission-mark">-</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Kebijakan Keamanan</h2>
                    <p>Kontrol akses yang sedang berlaku</p>
                </div>
                <span class="tag tag--ok">Patuh</span>
            </div>
            <ul class="check-list">
                <li><span class="check-list__mark">1</span><span>Password minimal 12 karakter dan wajib rotasi 90 hari.</span></li>
                <li><span class="check-list__mark">2</span><span>Autentikasi dua faktor untuk seluruh akun admin.</span></li>
                <li><span class="check-list__mark">3</span><span>Sesi otomatis berakhir setelah 30 menit idle.</span></li>
                <li><span class="check-list__mark">4</span><span>Akses portal dibatasi pada IP jaringan perpustakaan.</span></li>
            </ul>
        </section>
    </aside>
</div>
@endsection
