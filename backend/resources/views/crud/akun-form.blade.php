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

<form method="POST" action="{{ $action }}" class="crud-form">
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
                <h2>Kredensial Staf</h2>
                <p>Akun ini digunakan untuk masuk ke portal admin atau petugas.</p>
            </div>
        </div>

        <div class="crud-panel__body">
            <div class="crud-grid">
                <label class="crud-field">
                    <span>Username <em>*</em></span>
                    <input class="crud-input @error('username') is-invalid @enderror" type="text" name="username" value="{{ old('username', $petugas->username) }}" maxlength="30" required>
                    @error('username')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Nama Petugas <em>*</em></span>
                    <input class="crud-input @error('nama_petugas') is-invalid @enderror" type="text" name="nama_petugas" value="{{ old('nama_petugas', $petugas->nama_petugas) }}" maxlength="100" required>
                    @error('nama_petugas')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Peran <em>*</em></span>
                    <select class="crud-input @error('peran') is-invalid @enderror" name="peran" required>
                        @foreach (['Admin', 'Petugas', 'Kepala'] as $peran)
                            <option value="{{ $peran }}" @selected(old('peran', $petugas->peran ?? 'Petugas') === $peran)>{{ $peran }}</option>
                        @endforeach
                    </select>
                    <small class="crud-hint">Admin dapat membuka seluruh menu admin.</small>
                    @error('peran')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>No. Telepon</span>
                    <input class="crud-input @error('no_telepon') is-invalid @enderror" type="text" name="no_telepon" value="{{ old('no_telepon', $petugas->no_telepon) }}" maxlength="15">
                    @error('no_telepon')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field crud-field--full">
                    <span>Kata Sandi {{ $petugas->exists ? '' : '*' }}</span>
                    <input class="crud-input @error('password') is-invalid @enderror" type="password" name="password" autocomplete="new-password" @required(! $petugas->exists)>
                    <small class="crud-hint">{{ $petugas->exists ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</small>
                    @error('password')<small class="crud-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </div>

        <div class="crud-form__actions">
            <a class="btn btn--secondary" href="{{ $cancelUrl }}">Batal</a>
            <button class="btn btn--primary" type="submit">{{ $submitLabel }}</button>
        </div>
    </section>
</form>
@endsection
