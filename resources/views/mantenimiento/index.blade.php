<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="__('Tablero de mantenimiento')" :seccion="__('Equipamiento')" :grupo="__('Mantenimiento')"
                          :detalle="__('Estatus de cada equipo por estación y reportes de falla sin atender')" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-insumos.avisos />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-kpi-card :label="__('Reportes abiertos')" :value="$abiertos" :hint="__('Todos los que no están atendidos.')" />
                <x-kpi-card :label="__('Extra urgentes')" :value="$extraUrgentes" :tono="$extraUrgentes > 0 ? 'alerta' : null" :hint="__('Abiertos con la prioridad más alta.')" />
                <x-kpi-card :label="__('Por confirmar')" :value="$porConfirmar" :tono="$porConfirmar > 0 ? 'alerta' : null" :hint="__('La estación dice que ya se atendieron.')" />
            </div>

            <div class="flex flex-wrap items-end justify-between gap-3">
                <form method="GET" action="{{ route('mantenimiento.index') }}" class="flex flex-wrap items-end gap-3">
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
                    <button type="submit" class="ins-btn-secundario">{{ __('Filtrar') }}</button>
                </form>
                <a href="{{ route('mantenimiento.reportes.index') }}" class="ins-btn-primario">{{ __('Ver reportes de falla') }}</a>
            </div>

            @forelse ($equipos as $clave => $delGrupo)
                <section class="space-y-3" aria-labelledby="grupo-{{ $clave }}">
                    <h2 id="grupo-{{ $clave }}" class="ins-titulo">{{ $grupos[$clave]['nombre'] }}</h2>
                    @include('mantenimiento.partials.matriz', ['equiposDeMatriz' => $delGrupo, 'nombreTabla' => __(':grupo por estación', ['grupo' => $grupos[$clave]['nombre']])])
                </section>
            @empty
                <p class="ins-card ins-card-pad text-sm text-gray-600">{{ __('Ningún equipo coincide con el filtro.') }}</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
