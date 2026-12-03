@props(['variante' => 'barra'])

{{-- Selector de sistema del ecosistema Zona Oriente (Dashboard | Tickets | Oficios).
     Mismo componente en Dashboard, Tickets y Oficios (resources/views/components/ecosistema-selector.blade.php):
     si cambia aquí, cambia en los otros dos (docs/ECOSISTEMA.md). Sin JavaScript (CSP).
     variante "barra": en línea, para la barra superior. "bloque": tres mosaicos con el icono sobre el nombre,
     para el menú lateral y el móvil (no se aprieta). La dirección de Oficios es independiente de
     `ecosistema.urls` (que usa el inicio único) porque este enlace no participa en él. --}}
@php
    $actual = config('ecosistema.sistema');
    $sistemas = [
        'dashboard' => ['texto' => __('Dashboard'), 'url' => config('ecosistema.urls.dashboard').'/dashboard',
            'trazo' => 'M3 4a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H4a1 1 0 01-1-1V4zm8 0a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V4zM3 13a1 1 0 011-1h5a1 1 0 011 1v3a1 1 0 01-1 1H4a1 1 0 01-1-1v-3zm8-3a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z'],
        'tickets' => ['texto' => __('Tickets'), 'url' => config('ecosistema.urls.tickets').'/dashboard',
            'trazo' => 'M2 6a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 000 4v2a2 2 0 01-2 2H4a2 2 0 01-2-2v-2a2 2 0 000-4V6zm9 0a1 1 0 10-2 0v1a1 1 0 102 0V6zm0 4a1 1 0 10-2 0v1a1 1 0 102 0v-1zm0 4a1 1 0 10-2 0v1a1 1 0 102 0v-1z'],
        'oficios' => ['texto' => __('Oficios'), 'url' => rtrim((string) config('ecosistema.oficios_enlace', 'https://oficios.zonaorientetm.tech'), '/').'/oficios',
            'trazo' => 'M4 3a1 1 0 011-1h7l4 4v11a1 1 0 01-1 1H5a1 1 0 01-1-1V3zm8 1.5V7h2.5L12 4.5zM7 10h6v1.5H7V10zm0 3h6v1.5H7V13z'],
    ];
    $bloque = $variante === 'bloque';
@endphp

<nav aria-label="{{ __('Sistemas de la Zona Oriente') }}"
     {{ $attributes->merge(['class' => $bloque ? 'flex w-full gap-1 rounded-lg border border-brand-green/15 bg-white p-1' : 'inline-flex rounded-lg border border-brand-green/15 bg-white p-0.5']) }}>
    @foreach ($sistemas as $clave => $sistema)
        <a href="{{ $sistema['url'] }}" @if ($clave === $actual) aria-current="page" @endif
           class="{{ $clave === $actual ? 'bg-brand-green text-white' : 'text-gray-600 hover:bg-brand-mist hover:text-brand-green' }} {{ $bloque ? 'min-h-[44px] min-w-0 flex-1 flex-col justify-center gap-1 px-1 py-2 text-xs' : 'min-h-[40px] gap-1.5 px-3 text-sm' }} inline-flex items-center rounded-md font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal">
            <svg class="{{ $bloque ? 'h-5 w-5' : 'h-4 w-4' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $sistema['trazo'] }}" /></svg>
            {{ $sistema['texto'] }}
        </a>
    @endforeach
</nav>
