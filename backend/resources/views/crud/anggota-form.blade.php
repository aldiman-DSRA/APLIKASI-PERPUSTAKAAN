@extends($layout)

@section('title', $pageTitle)
@section('breadcrumb', $breadcrumb)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-crud.css') }}?v=1">
@endpush

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">{{ $eyebrow }}</span>
        <h1>{{ $title }}</h1>
        <p class="page-sub">{{ $subtitle }}</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ $cancelUrl }}">Kembali</a>
    </div>
</section>

<form method="POST" action="{{ $action }}" class="crud-form" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div class="crud-flash crud-flash--error" role="alert">
            <strong>Periksa kembali data berikut.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel crud-panel">
        <div class="panel__head">
            <div>
                <h2>Profil Anggota</h2>
                <p>Identitas akademik dan kontak pemustaka.</p>
            </div>
        </div>

        <div class="crud-panel__body">
            <div class="crud-grid">
                <label class="crud-field">
                    <span>NIM / NIDN <em>*</em></span>
                    <input class="crud-input @error('nim_nidn') is-invalid @enderror" type="text" name="nim_nidn" value="{{ old('nim_nidn', $anggota->nim_nidn) }}" maxlength="20" required>
                    @error('nim_nidn')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Nama Lengkap <em>*</em></span>
                    <input class="crud-input @error('nama_lengkap') is-invalid @enderror" type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $anggota->nama_lengkap) }}" maxlength="100" required>
                    @error('nama_lengkap')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Jenis Anggota <em>*</em></span>
                    <select class="crud-input @error('jenis_anggota') is-invalid @enderror" name="jenis_anggota" required>
                        @foreach (['Mahasiswa', 'Dosen', 'Tendik'] as $jenis)
                            <option value="{{ $jenis }}" @selected(old('jenis_anggota', $anggota->jenis_anggota) === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                    @error('jenis_anggota')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Program Studi</span>
                    <input class="crud-input @error('program_studi') is-invalid @enderror" type="text" name="program_studi" value="{{ old('program_studi', $anggota->program_studi) }}" maxlength="50">
                    @error('program_studi')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Fakultas</span>
                    <input class="crud-input @error('fakultas') is-invalid @enderror" type="text" name="fakultas" value="{{ old('fakultas', $anggota->fakultas) }}" maxlength="50">
                    @error('fakultas')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Email</span>
                    <input class="crud-input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $anggota->email) }}" maxlength="100">
                    @error('email')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>No. Telepon</span>
                    <input class="crud-input @error('no_telepon') is-invalid @enderror" type="text" name="no_telepon" value="{{ old('no_telepon', $anggota->no_telepon) }}" maxlength="15">
                    @error('no_telepon')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Kata Sandi {{ $anggota->exists ? '' : '*' }}</span>
                    <input class="crud-input @error('password') is-invalid @enderror" type="password" name="password" autocomplete="new-password" @required(! $anggota->exists)>
                    <small class="crud-hint">{{ $anggota->exists ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</small>
                    @error('password')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field crud-field--full">
                    <span>Foto Anggota</span>
                    <input class="crud-input @error('foto') is-invalid @enderror" type="file" name="foto" accept="image/*">
                    <small class="crud-hint">
                        {{ $anggota->foto ? 'Foto saat ini: '.$anggota->foto : 'Format gambar, maksimal 2 MB.' }}
                    </small>
                    @error('foto')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <div class="crud-field crud-field--full">
                    <span>Status Keanggotaan</span>
                    <input type="hidden" name="status_aktif" value="0">
                    <label class="crud-check">
                        <input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', $anggota->exists ? $anggota->status_aktif : true))>
                        <span>Anggota aktif dan dapat bertransaksi</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="crud-form__actions">
            <a class="btn btn--secondary" href="{{ $cancelUrl }}">Batal</a>
            <button class="btn btn--primary" type="submit">{{ $submitLabel }}</button>
        </div>
    </section>
</form>
@endsection
