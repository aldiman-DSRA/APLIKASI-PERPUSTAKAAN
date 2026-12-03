@if (! empty($tabs))
    <nav class="crud-tabs" aria-label="Jenis master data">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['url'] }}" class="crud-tab {{ $tab['active'] ? 'is-active' : '' }}" @if ($tab['active']) aria-current="page" @endif>
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
@endif
