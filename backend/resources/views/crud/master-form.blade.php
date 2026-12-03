@extends($layout)

@section('title', $pageTitle)
@section('breadcrumb', $breadcrumb)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-crud.css') }}?v=2">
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

@include('crud.master-tabs')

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
                <h2>Informasi {{ $label }}</h2>
                <p>Isi data master dengan lengkap agar mudah digunakan pada koleksi buku.</p>
            </div>
        </div>

        <div class="crud-panel__body">
            <div class="crud-grid">
                @foreach ($fields as $field)
                    @php($fieldName = $field['name'])
                    @php($fieldType = $field['type'] ?? 'text')
                    <label class="crud-field {{ ! empty($field['full']) ? 'crud-field--full' : '' }}">
                        <span>
                            {{ $field['label'] }}
                            @if (! empty($field['required']))<em>*</em>@endif
                        </span>

                        @if ($fieldType === 'textarea')
                            <textarea class="crud-input @error($fieldName) is-invalid @enderror" name="{{ $fieldName }}" rows="4" @if (! empty($field['max'])) maxlength="{{ $field['max'] }}" @endif @if (! empty($field['required'])) required @endif>{{ old($fieldName, $record->{$fieldName}) }}</textarea>
                        @else
                            <input class="crud-input @error($fieldName) is-invalid @enderror" type="{{ $fieldType }}" name="{{ $fieldName }}" value="{{ old($fieldName, $record->{$fieldName}) }}" @if (! empty($field['max'])) maxlength="{{ $field['max'] }}" @endif @if (! empty($field['required'])) required @endif>
                        @endif

                        @error($fieldName)<small class="crud-error">{{ $message }}</small>@enderror
                    </label>
                @endforeach
            </div>
        </div>

        <div class="crud-form__actions">
            <a class="btn btn--secondary" href="{{ $cancelUrl }}">Batal</a>
            <button class="btn btn--primary" type="submit">{{ $submitLabel }}</button>
        </div>
    </section>
</form>
@endsection
