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
            <span class="status-inline"><span class="dot"></span>{{ $pending->count() }} pengajuan menunggu</span>
        </p>
    </div>
</section>

@if (session('status'))
    <div class="crud-flash" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="crud-flash crud-flash--error" role="alert">{{ session('error') }}</div>
@endif

<section class="kpi-grid admin-kpi-grid" aria-label="Ringkasan pengajuan anggota">
    <article class="kpi">
        <div class="kpi__head"><span class="kpi__label">Menunggu Verifikasi</span></div>
        <div class="kpi__value">{{ $pending->count() }} <small>pengajuan</small></div>
        <div class="kpi__meta kpi__meta--warn">Perlu tindakan admin</div>
    </article>
    <article class="kpi">
        <div class="kpi__head"><span class="kpi__label">Total Anggota Aktif</span></div>
        <div class="kpi__value">{{ $totalAktif }} <small>sivitas</small></div>
        <div class="kpi__meta">Akun aktif di sistem</div>
    </article>
</section>

<div class="dashboard-grid admin-page-grid">
    <section class="panel" aria-labelledby="submission-table-title">
        <div class="panel__head">
            <div>
                <h2 id="submission-table-title">Daftar Pengajuan</h2>
                <p>Anggota dengan status menunggu ACC</p>
            </div>
            <span class="tag tag--warn">{{ $pending->count() }} Menunggu</span>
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
                        <th>Status</th>
                        <th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pending as $i => $a)
                        <tr>
                            <td class="cell-no">{{ $i + 1 }}</td>
                            <td>
                                <div class="person">
                                    <span class="avatar" aria-hidden="true">{{ strtoupper(substr($a->nama_lengkap, 0, 2)) }}</span>
                                    <div><strong>{{ $a->nama_lengkap }}</strong><span>{{ $a->email ?: '-' }}</span></div>
                                </div>
                            </td>
                            <td>{{ $a->nim_nidn }}</td>
                            <td>{{ $a->program_studi ?: '-' }}</td>
                            <td>{{ $a->fakultas ?: '-' }}</td>
                            <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                            <td class="cell-right">
                                <div class="cell-actions">
                                    <form method="POST" action="{{ route('admin.pengajuan.approve', $a) }}" style="display:inline">
                                        @csrf
                                        <button type="submit" class="btn btn--primary btn--xs">ACC</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pengajuan.reject', $a) }}" style="display:inline" onsubmit="return confirm('Tolak dan hapus pengajuan ini?')">
                                        @csrf
                                        <button type="submit" class="btn btn--secondary btn--xs crud-danger">Tolak</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="crud-empty"><strong>Tidak ada pengajuan menunggu.</strong></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="panel__foot"><span>Menampilkan {{ $pending->count() }} pengajuan</span></div>
    </section>
</div>
@endsection
