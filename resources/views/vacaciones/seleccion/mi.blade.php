@php
    $chips = ['borrador' => 'ins-chip-neutro', 'enviada' => 'ins-chip-info', 'autorizada' => 'ins-chip-ok', 'rechazada' => 'ins-chip-error'];
    $nombres = ['borrador' => __('Borrador'), 'enviada' => __('Enviada a tu jefe'), 'autorizada' => __('Autorizada'), 'rechazada' => __('Requiere cambios')];
    $editable = $plan->editable() && $abierta;
    $elegidosDias = $plan->diasElegidos();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-teal">{{ __('RR.HH.') }}</p>
            <h1 class="mt-0.5 break-words font-heading text-xl font-semibold leading-tight text-brand-green">{{ __('Mis vacaciones :anio', ['anio' => $anio]) }}</h1>
            <p class="mt-0.5 break-words text-sm text-gray-500">{{ $plan->estacion?->nombre }}</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @can('viewAny', \App\Models\VacacionPeriodo::class)
                <x-vacaciones.nav activo="mias" />
            @endcan
            <x-insumos.avisos />
            @error('plan') <p class="ins-aviso-error">{{ $message }}</p> @enderror

            <section class="ins-card ins-card-pad space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-heading text-base font-semibold text-gray-900">{{ __('Te corresponden :n días hábiles', ['n' => $plan->dias_correspondientes]) }}</p>
                    <span class="{{ $chips[$plan->estado] }}">{{ $nombres[$plan->estado] }}</span>
                </div>
                <p class="text-sm text-gray-600">
                    {{ __('Elige como máximo un periodo por trimestre. Los periodos son de 5 o 10 días hábiles (ya sin días inhábiles). Llevas :x de :n días.', ['x' => $elegidosDias, 'n' => $plan->dias_correspondientes]) }}
                    {{ __('En tu estación pueden coincidir :t personas a la vez; los periodos llenos aparecen bloqueados.', ['t' => $tope]) }}
                </p>
                @if ($plan->comentario && in_array($plan->estado, ['rechazada', 'borrador'], true))
                    <p class="text-sm text-gray-900"><span class="font-semibold">{{ __('Comentario:') }}</span> {{ $plan->comentario }}</p>
                @endif
                @if ($plan->sin_vacaciones)
                    <p class="text-sm text-gray-900">{{ __('Tu jefe de estación te marcó sin vacaciones este año.') }}</p>
                @elseif ($plan->cargada_por)
                    <p class="text-sm text-gray-900">{{ __('Esta selección la cargó tu jefe de estación.') }}</p>
                @endif
                @if (! $abierta && $plan->estado !== 'autorizada')
                    <p class="text-sm text-gray-900">{{ __('Tu estación ya se envió a Edificio: la selección no se puede cambiar.') }}</p>
                @endif
                @if ($plan->dias_correspondientes === 0)
                    <p class="ins-aviso-error">{{ __('No te corresponden vacaciones en este año. Si es un error, avisa a la Zona.') }}</p>
                @endif
            </section>

            @if ($catalogo->isEmpty())
                <p class="ins-card ins-card-pad text-sm text-gray-600">{{ __('La Zona aún no publica los periodos de :anio.', ['anio' => $anio]) }}</p>
            @else
                <form method="POST" action="{{ route('vacaciones.mi.guardar') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @include('vacaciones.seleccion._periodos')

                    @if ($editable)
                        <button type="submit" class="ins-btn-primario">{{ __('Guardar borrador') }}</button>
                    @endif
                </form>

                <div class="flex flex-wrap gap-3">
                    @if ($editable)
                        <form method="POST" action="{{ route('vacaciones.mi.enviar') }}">
                            @csrf
                            <button type="submit" class="ins-btn-secundario" @disabled($elegidosDias !== $plan->dias_correspondientes || $plan->dias_correspondientes === 0)>{{ __('Enviar a tu jefe') }}</button>
                        </form>
                    @endif
                    @if ($plan->estado === 'enviada' && $abierta)
                        <form method="POST" action="{{ route('vacaciones.mi.retirar') }}">
                            @csrf
                            <button type="submit" class="ins-btn-secundario">{{ __('Retirar envío para corregir') }}</button>
                        </form>
                    @endif
                </div>
                @if ($editable && $elegidosDias !== $plan->dias_correspondientes)
                    <p class="text-sm text-gray-500">{{ __('Guarda tu borrador y completa los :n días para poder enviarlo.', ['n' => $plan->dias_correspondientes]) }}</p>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
