<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="$equipo['nombre']" :seccion="$definicionGrupo['nombre']" :grupo="__('Mantenimiento')"
                          :detalle="__('Coordinación: :c', ['c' => implode(' · ', $equipo['coordinaciones'])])" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('mantenimiento.partials.pestanas', ['definicion' => $definicionGrupo, 'activo' => $equipo['clave']])
            <x-insumos.avisos />

            <section class="space-y-3" aria-labelledby="estatus-titulo">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="estatus-titulo" class="ins-titulo">{{ __('Estatus') }}</h2>
                    @if ($puedeReportar)
                        <a href="{{ route('mantenimiento.reportes.create', ['equipo' => $equipo['clave']]) }}" class="ins-btn-primario">{{ __('Reportar una falla') }}</a>
                    @endif
                </div>
                <div class="ins-tabla-marco">
                    <table class="ins-tabla">
                        <caption class="sr-only">{{ __(':equipo por estación', ['equipo' => $equipo['nombre']]) }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Estación') }}</th>
                                <th scope="col" class="!text-right">{{ __('Cantidad') }}</th>
                                <th scope="col">{{ __('Estatus') }}</th>
                                <th scope="col" class="!text-right">{{ __('Reportes abiertos') }}</th>
                                <th scope="col">{{ __('Última actualización') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($estaciones as $estacion)
                                @php
                                    $estado = $estados->get($estacion->id);
                                    $valor = $estado?->estatus ?? 'sin_dato';
                                @endphp
                                <tr>
                                    <th scope="row" class="px-3 py-2.5 text-left font-medium text-gray-900 sm:px-4"><a href="{{ route('mantenimiento.estacion', $estacion) }}" class="ins-enlace !px-0">{{ $estacion->nombre }}</a></th>
                                    <td class="!text-right">{{ $estado?->cantidad ?? '—' }}</td>
                                    <td><span class="{{ \App\Models\MantenimientoEstado::CHIPS[$valor] }}">{{ __(\App\Models\MantenimientoEstado::ETIQUETAS[$valor]) }}</span></td>
                                    <td class="!text-right">{{ $reportes->where('estacion_id', $estacion->id)->count() }}</td>
                                    <td class="whitespace-nowrap">{{ $estado?->updated_at?->timezone('America/Cancun')->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="space-y-3" aria-labelledby="reportes-titulo">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="reportes-titulo" class="ins-titulo">{{ __('Reportes abiertos') }}</h2>
                    <a href="{{ route('mantenimiento.reportes.index', ['equipo' => $equipo['clave'], 'estado' => 'todos']) }}" class="ins-enlace">{{ __('Ver historial') }}</a>
                </div>
                @include('mantenimiento.partials.reportes', ['conEstacion' => $estaciones->count() > 1])
            </section>
        </div>
    </div>
</x-app-layout>
