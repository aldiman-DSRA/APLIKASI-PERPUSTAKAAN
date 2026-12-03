@extends('admin.layouts.app')

@section('title', 'Pengajuan Anggota')
@section('breadcrumb', 'Pengajuan Anggota')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Admin Panel</span>
        <h1>Pengajuan Anggota Baru</h1>
        <p class="page-sub">
            Verifikasi data sivitas akademika sebelum akun perpustakaan diaktifkan.
            <span class="status-inline"><span class="dot"></span>5 pengajuan menunggu</span>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
            </svg>
            Unduh Daftar
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 6 9 17l-5-5"/>
            </svg>
            Setujui Terpilih
        </button>
    </div>
</section>

<section class="kpi-grid admin-kpi-grid" aria-label="Ringkasan pengajuan anggota">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Menunggu Verifikasi</span>
            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">5 <small>pengajuan</small></div>
        <div class="kpi__meta kpi__meta--warn">Perlu tindakan hari ini</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Disetujui 30 Hari</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="m16 11 2 2 4-4"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">18 <small>akun</small></div>
        <div class="kpi__meta">Rata-rata 1,4 hari verifikasi</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Ditolak</span>
            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">2 <small>pengajuan</small></div>
        <div class="kpi__meta">Data NIM tidak valid</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Total Anggota Aktif</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">3.428 <small>sivitas</small></div>
        <div class="kpi__meta">Sinkronisasi SIAKAD aktif</div>
    </article>
</section>

<div class="dashboard-grid admin-page-grid">
    <section class="panel" aria-labelledby="submission-table-title">
        <div class="panel__head">
            <div>
                <h2 id="submission-table-title">Daftar Pengajuan Terbaru</h2>
                <p>Urut berdasarkan tanggal pengajuan terbaru</p>
            </div>
            <span class="tag tag--warn">5 Menunggu</span>
        </div>

        <div class="queue-tools">
            <label class="search-field">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <span class="visually-hidden">Cari pengajuan</span>
                <input type="search" placeholder="Cari nama, NIM, atau program studi..." autocomplete="off">
            </label>
            <select class="admin-select" aria-label="Filter status">
                <option>Semua status</option>
                <option selected>Menunggu</option>
                <option>Disetujui</option>
                <option>Ditolak</option>
            </select>
            <span class="queue-tools__hint">Diperbarui 2 menit lalu</span>
        </div>

        <div class="table-wrap">
            <table class="data-table data-table--wide">
                <thead>
                    <tr>
                        <th class="cell-no">No</th>
                        <th>Pemohon</th>
                        <th>NIM / NIDN</th>
                        <th>Program Studi</th>
                        <th>Fakultas</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="cell-no">1</td>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">MF</span>
                                <div><strong>M. Fadhil</strong><span>fadhil@mhs.upb.ac.id</span></div>
                            </div>
                        </td>
                        <td>2108561022</td>
                        <td>S1 Sains Data</td>
                        <td>Sains dan Teknologi</td>
                        <td class="cell-time">03 Des 2026</td>
                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Tinjau</button>
                                <button type="button" class="btn btn--primary btn--xs">Setujui</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-no">2</td>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">AZ</span>
                                <div><strong>Aulia Zahra Fatmawati</strong><span>aulia@mhs.upb.ac.id</span></div>
                            </div>
                        </td>
                        <td>250320580</td>
                        <td>S1 Sains Data</td>
                        <td>Sains dan Teknologi</td>
                        <td class="cell-time">03 Des 2026</td>
                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Tinjau</button>
                                <button type="button" class="btn btn--primary btn--xs">Setujui</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-no">3</td>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">AN</span>
                                <div><strong>Alfan Nur Fadzilah</strong><span>alfan@mhs.upb.ac.id</span></div>
                            </div>
                        </td>
                        <td>250320575</td>
                        <td>S1 Sains Data</td>
                        <td>Sains dan Teknologi</td>
                        <td class="cell-time">02 Des 2026</td>
                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Tinjau</button>
                                <button type="button" class="btn btn--primary btn--xs">Setujui</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-no">4</td>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">AI</span>
                                <div><strong>Ayu Ida Nuraini</strong><span>ayu@mhs.upb.ac.id</span></div>
                            </div>
                        </td>
                        <td>250320588</td>
                        <td>S1 Sains Data</td>
                        <td>Sains dan Teknologi</td>
                        <td class="cell-time">02 Des 2026</td>
                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Tinjau</button>
                                <button type="button" class="btn btn--primary btn--xs">Setujui</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-no">5</td>
                        <td>
                            <div class="person">
                                <span class="avatar" aria-hidden="true">DL</span>
                                <div><strong>Dewi Lestari</strong><span>dewi@mhs.upb.ac.id</span></div>
                            </div>
                        </td>
                        <td>2108561031</td>
                        <td>S1 Teknik Informatika</td>
                        <td>Teknik</td>
                        <td class="cell-time">02 Des 2026</td>
                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                        <td class="cell-right">
                            <div class="cell-actions">
                                <button type="button" class="btn btn--secondary btn--xs">Tinjau</button>
                                <button type="button" class="btn btn--primary btn--xs">Setujui</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span>Menampilkan 1&ndash;5 dari 5 pengajuan</span>
            <div class="panel__links">
                <a href="{{ route('admin.pengajuan') }}">Muat ulang</a>
                <a href="{{ route('admin.akun') }}">Lihat akun aktif</a>
            </div>
        </div>
    </section>

    <aside class="side-stack" aria-label="Ringkasan validasi">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Ringkasan Antrean</h2>
                    <p>Distribusi pengajuan berdasarkan program studi</p>
                </div>
                <span class="tag">5 total</span>
            </div>
            <div class="queue-summary">
                <div class="queue-summary__row">
                    <div class="queue-summary__meta"><span>S1 Sains Data</span><strong>3</strong></div>
                    <div class="meter"><span class="meter__fill meter__fill--primary" style="width: 60%"></span></div>
                </div>
                <div class="queue-summary__row">
                    <div class="queue-summary__meta"><span>S1 Teknik Informatika</span><strong>1</strong></div>
                    <div class="meter"><span class="meter__fill meter__fill--info" style="width: 20%"></span></div>
                </div>
                <div class="queue-summary__row">
                    <div class="queue-summary__meta"><span>S1 Manajemen</span><strong>1</strong></div>
                    <div class="meter"><span class="meter__fill meter__fill--accent" style="width: 20%"></span></div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Panduan Validasi</h2>
                    <p>Checklist sebelum menyetujui akun</p>
                </div>
            </div>
            <ul class="check-list">
                <li><span class="check-list__mark">1</span><span>NIM/NIDN aktif pada data SIAKAD.</span></li>
                <li><span class="check-list__mark">2</span><span>Nama dan program studi sesuai KTM.</span></li>
                <li><span class="check-list__mark">3</span><span>Email kampus terverifikasi.</span></li>
                <li><span class="check-list__mark">4</span><span>Status sivitas akademika tidak diblokir.</span></li>
            </ul>
            <div class="panel__foot">
                <span>Ambang batas validasi otomatis: 3 dari 4</span>
            </div>
        </section>
    </aside>
</div>
@endsection
