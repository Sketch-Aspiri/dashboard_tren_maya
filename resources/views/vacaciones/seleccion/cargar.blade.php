@php
    $editable = $abierta && $plan->estado !== 'autorizada';
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-vacaciones.titulo :titulo="__('Cargar vacaciones :anio', ['anio' => $anio])"
                             :detalle="$empleado->nombre_completo.' · '.$empleado->no_empleado" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-vacaciones.nav activo="seleccion" />
            <x-insumos.avisos />
            @error('plan') <p class="ins-aviso-error">{{ $message }}</p> @enderror

            <section class="ins-card ins-card-pad space-y-2">
                <p class="font-heading text-base font-semibold text-gray-900">{{ __('Le corresponden :n días hábiles', ['n' => $plan->dias_correspondientes]) }}</p>
                <p class="text-sm text-gray-600">
                    {{ __('Elige como máximo un periodo por trimestre, hasta completar exactamente sus días. En la estación pueden coincidir :t personas a la vez; los periodos llenos aparecen bloqueados.', ['t' => $tope]) }}
                </p>
                @if ($plan->sin_vacaciones)
                    <p class="text-sm text-gray-900">{{ __('Está marcada sin vacaciones este año. Si guardas periodos, la marca se quita.') }}</p>
                @endif
                @if (! $editable)
                    <p class="ins-aviso-error">{{ __('La estación ya se envió a Edificio o la selección tiene visto bueno: no se puede cambiar.') }}</p>
                @endif
                @if ($plan->dias_correspondientes === 0)
                    <p class="ins-aviso-error">{{ __('No le corresponden días. Márcala “Sin vacaciones” o pide a Edificio que ajuste sus días.') }}</p>
                @endif
            </section>

            @if ($catalogo->isEmpty())
                <p class="ins-card ins-card-pad text-sm text-gray-600">{{ __('La Zona aún no publica los periodos de :anio.', ['anio' => $anio]) }}</p>
            @else
                <form method="POST" action="{{ route('vacaciones.seleccion.cargar.guardar', $empleado) }}" class="space-y-4">
                    @csrf
                    @include('vacaciones.seleccion._periodos')

                    <div class="flex flex-wrap gap-3">
                        @if ($editable && $plan->dias_correspondientes > 0)
                            <button type="submit" class="ins-btn-primario">{{ __('Guardar selección') }}</button>
                        @endif
                        <a href="{{ route('vacaciones.seleccion.revision') }}" class="ins-btn-neutro">{{ __('Volver al personal') }}</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
