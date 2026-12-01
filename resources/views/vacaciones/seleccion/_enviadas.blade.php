{{-- Estaciones que ya mandaron su selección. Edificio da el visto bueno o las devuelve. --}}
@php
    $etiquetasEnvio = ['en_edificio' => __('Por revisar'), 'devuelta' => __('Devuelta'), 'visto_bueno' => __('Visto bueno')];
    $chipsEnvio = ['en_edificio' => 'ins-chip-info', 'devuelta' => 'ins-chip-error', 'visto_bueno' => 'ins-chip-ok'];
@endphp

<section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-heading text-lg font-semibold text-gray-900">{{ __('Estaciones enviadas') }}</h2>
        @if ($puedeVistoBueno && $envios->contains(fn ($fila) => $fila['envio']->estado === 'visto_bueno'))
            <a href="{{ route('vacaciones.seleccion.excel') }}" class="ins-btn-neutro">{{ __('Descargar Excel para Coordinación') }}</a>
        @endif
    </div>

    @forelse ($envios as $fila)
        @php
            $enviada = $fila['envio'];
            $nombre = $enviada->estacion?->nombre;
        @endphp
        <article class="ins-card ins-card-pad space-y-3" x-data="{ devolviendo: false }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold text-gray-900">{{ $nombre }}</h3>
                <span class="{{ $chipsEnvio[$enviada->estado] }}">{{ $etiquetasEnvio[$enviada->estado] }}</span>
            </div>
            @if ($enviada->comentario)
                <p class="text-sm text-gray-700"><span class="font-semibold">{{ __('Comentario:') }}</span> {{ $enviada->comentario }}</p>
            @endif

            @if ($enviada->estado === 'en_edificio')
                @include('vacaciones.seleccion._padron', ['padron' => $fila['padron'], 'nombreTabla' => __('Vacaciones del personal de :estacion', ['estacion' => $nombre]), 'conAcciones' => false])

                @if ($puedeVistoBueno)
                    <div class="flex flex-wrap items-start gap-2">
                        <form method="POST" action="{{ route('vacaciones.seleccion.visto-bueno', $enviada->estacion_id) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="comentario" maxlength="500" class="ins-campo w-56" placeholder="{{ __('Comentario (opcional)') }}" aria-label="{{ __('Comentario del visto bueno de :estacion', ['estacion' => $nombre]) }}">
                            <button type="submit" class="ins-btn-primario">{{ __('Dar visto bueno') }}</button>
                        </form>
                        <button type="button" class="ins-btn-peligro" @click="devolviendo = ! devolviendo" :aria-expanded="devolviendo">{{ __('Devolver') }}</button>
                        <form method="POST" action="{{ route('vacaciones.seleccion.devolver', $enviada->estacion_id) }}" x-show="devolviendo" x-cloak class="flex w-full flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="comentario" maxlength="500" required class="ins-campo w-full sm:w-auto sm:flex-1" placeholder="{{ __('Qué debe corregir el jefe') }}" aria-label="{{ __('Motivo de la devolución de :estacion', ['estacion' => $nombre]) }}">
                            <button type="submit" class="ins-btn-peligro">{{ __('Confirmar devolución') }}</button>
                        </form>
                    </div>
                @endif
            @endif
        </article>
    @empty
        <p class="ins-card ins-card-pad text-sm text-gray-600">{{ __('Ninguna estación ha enviado su selección.') }}</p>
    @endforelse
</section>
