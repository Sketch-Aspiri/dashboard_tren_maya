{{-- La estación a cargo de la cuenta: cargar a quien falte y enviar a Edificio. --}}
@php
    $abierta = $envio === null || $envio->abierta();
    $faltan = $padron->where('lista', false)->count();
    $estados = ['en_edificio' => __('En Edificio'), 'visto_bueno' => __('Con visto bueno')];
@endphp

<section class="ins-card ins-card-pad space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-heading text-lg font-semibold text-gray-900">{{ __('Personal de :estacion', ['estacion' => $aCargo->nombre]) }}</h2>
            <p class="text-sm text-gray-600">
                @if (! $abierta)
                    {{ __('La estación ya se envió; no se puede cambiar.') }}
                @elseif ($faltan > 0)
                    {{ __('Faltan :n de :total. Carga sus vacaciones o márcalos sin vacaciones para poder enviar.', ['n' => $faltan, 'total' => $padron->count()]) }}
                @else
                    {{ __('Revisa las selecciones y envía la estación.') }}
                @endif
            </p>
        </div>
        @if (! $abierta)
            <span class="{{ $envio->estado === 'visto_bueno' ? 'ins-chip-ok' : 'ins-chip-info' }}">{{ $estados[$envio->estado] }}</span>
        @elseif ($faltan === 0 && $padron->isNotEmpty())
            <form method="POST" action="{{ route('vacaciones.seleccion.enviar') }}"
                  onsubmit="return confirm('{{ __('Después de enviar ya no se podrá cambiar, salvo que Edificio la devuelva. ¿Enviar?') }}')">
                @csrf
                <button type="submit" class="ins-btn-primario">{{ __('Enviar a Edificio') }}</button>
            </form>
        @endif
    </div>
    @if ($envio?->estado === 'devuelta' && $envio->comentario)
        <p class="ins-aviso-error"><span class="font-semibold">{{ __('Edificio la devolvió:') }}</span> {{ $envio->comentario }}</p>
    @endif

    @include('vacaciones.seleccion._padron', ['nombreTabla' => __('Vacaciones del personal de :estacion', ['estacion' => $aCargo->nombre]), 'conAcciones' => $abierta])
</section>
