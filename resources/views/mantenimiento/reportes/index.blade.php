@php
    use App\Models\MantenimientoReporte;
    $estados = ['abiertos' => __('Sin atender'), 'todos' => __('Todos')] + array_map(fn ($t) => __($t), MantenimientoReporte::ESTADOS);
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="__('Reportes de falla')" :seccion="__('Equipamiento')" :grupo="__('Mantenimiento')"
                          :detalle="trans_choice(':n reporte|:n reportes', $reportes->count(), ['n' => $reportes->count()])" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-insumos.avisos />

            @if ($puedeReportar)
                <div class="flex justify-end">
                    <a href="{{ route('mantenimiento.reportes.create') }}" class="ins-btn-primario">{{ __('Reportar una falla') }}</a>
                </div>
            @endif

            <form method="GET" action="{{ route('mantenimiento.reportes.index') }}" class="ins-card ins-card-pad grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @if (! empty($filtros['equipo']))
                    <input type="hidden" name="equipo" value="{{ $filtros['equipo'] }}">
                    <p class="text-sm text-gray-700 sm:col-span-2 lg:col-span-3">
                        {{ __('Equipo: :e', ['e' => \App\Services\Mantenimiento\Catalogo::nombre($filtros['equipo'])]) }}
                        <a href="{{ route('mantenimiento.reportes.index') }}" class="ins-enlace">{{ __('Quitar filtro') }}</a>
                    </p>
                @endif
                @if ($esZona)
                    <div>
                        <label for="estacion" class="ins-etiqueta">{{ __('Estación') }}</label>
                        <select id="estacion" name="estacion" class="ins-campo mt-1">
                            <option value="">{{ __('Todas') }}</option>
                            @foreach ($estaciones as $estacion)
                                <option value="{{ $estacion->id }}" @selected((int) ($filtros['estacion'] ?? 0) === $estacion->id)>{{ $estacion->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="grupo" class="ins-etiqueta">{{ __('Grupo') }}</label>
                    <select id="grupo" name="grupo" class="ins-campo mt-1">
                        <option value="">{{ __('Todos') }}</option>
                        @foreach ($grupos as $clave => $grupo)
                            <option value="{{ $clave }}" @selected(($filtros['grupo'] ?? null) === $clave)>{{ $grupo['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="coordinacion" class="ins-etiqueta">{{ __('Coordinación') }}</label>
                    <select id="coordinacion" name="coordinacion" class="ins-campo mt-1">
                        <option value="">{{ __('Todas') }}</option>
                        @foreach (config('mantenimiento.coordinaciones') as $coordinacion)
                            <option value="{{ $coordinacion }}" @selected(($filtros['coordinacion'] ?? null) === $coordinacion)>{{ $coordinacion }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prioridad" class="ins-etiqueta">{{ __('Prioridad') }}</label>
                    <select id="prioridad" name="prioridad" class="ins-campo mt-1">
                        <option value="">{{ __('Todas') }}</option>
                        @foreach (MantenimientoReporte::PRIORIDADES as $valor => $texto)
                            <option value="{{ $valor }}" @selected(($filtros['prioridad'] ?? null) === $valor)>{{ __($texto) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="estado" class="ins-etiqueta">{{ __('Estado') }}</label>
                    <select id="estado" name="estado" class="ins-campo mt-1">
                        @foreach ($estados as $valor => $texto)
                            <option value="{{ $valor }}" @selected(($filtros['estado'] ?? 'abiertos') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="ins-btn-secundario">{{ __('Filtrar') }}</button>
                </div>
            </form>

            <section class="space-y-3" aria-labelledby="lista-titulo">
                <h2 id="lista-titulo" class="sr-only">{{ __('Lista de reportes') }}</h2>
                @include('mantenimiento.partials.reportes', ['conEstacion' => $esZona])
            </section>
        </div>
    </div>
</x-app-layout>
