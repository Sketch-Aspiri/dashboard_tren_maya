<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="__('Equipamiento de :estacion', ['estacion' => $estacion->nombre])" :seccion="__('Equipamiento')" :grupo="__('Mantenimiento')"
                          :volver="auth()->user()->hasRole('Estación') ? null : route('mantenimiento.index')" :volver-texto="__('Tablero de mantenimiento')" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-insumos.avisos />

            @if ($puedeCapturar)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-gray-600">{{ __('Captura cantidad y estatus entrando a cada grupo; reporta cada falla por separado.') }}</p>
                    <a href="{{ route('mantenimiento.reportes.create') }}" class="ins-btn-primario">{{ __('Reportar una falla') }}</a>
                </div>
            @endif

            @foreach ($grupos as $grupo => $definicion)
                <section class="space-y-3" aria-labelledby="g-{{ $grupo }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="g-{{ $grupo }}" class="ins-titulo">{{ $definicion['nombre'] }}</h2>
                        @if ($puedeCapturar)
                            <a href="{{ route('mantenimiento.grupo', $grupo) }}" class="ins-btn-neutro"><span>{{ __('Capturar') }}<span class="sr-only"> {{ $definicion['nombre'] }}</span></span></a>
                        @endif
                    </div>
                    <div class="ins-tabla-marco">
                        <table class="ins-tabla">
                            <caption class="sr-only">{{ __(':grupo en :estacion', ['grupo' => $definicion['nombre'], 'estacion' => $estacion->nombre]) }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Equipo') }}</th>
                                    <th scope="col" class="!text-right">{{ __('Cantidad') }}</th>
                                    <th scope="col">{{ __('Estatus') }}</th>
                                    <th scope="col">{{ __('Reportes abiertos') }}</th>
                                    <th scope="col">{{ __('Última actualización') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($definicion['equipos'] as $clave => $equipo)
                                    @php
                                        $estado = $estados->get($clave);
                                        $celda = $celdas[$clave][$estacion->id];
                                        $abiertos = $reportes->get($clave, collect());
                                        $esPtar = ($equipo['modulo'] ?? null) === 'ptar';
                                        $ultima = collect([$estado?->updated_at, $abiertos->max('updated_at')])->filter()->max();
                                    @endphp
                                    <tr>
                                        <th scope="row" class="px-3 py-2.5 text-left font-medium text-gray-900 sm:px-4">
                                            <a href="{{ route('mantenimiento.equipo', [$grupo, $clave]) }}" class="ins-enlace !px-0">{{ $equipo['nombre'] }}</a>
                                            <span class="block text-xs font-normal text-gray-500">{{ implode(' · ', $equipo['coordinaciones']) }}</span>
                                        </th>
                                        <td class="!text-right">{{ $estado?->cantidad ?? '—' }}</td>
                                        <td><span class="{{ \App\Models\MantenimientoEstado::CHIPS[$celda['estatus']] }}">{{ __(\App\Models\MantenimientoEstado::ETIQUETAS[$celda['estatus']]) }}</span></td>
                                        <td>
                                            @if ($esPtar)
                                                <a href="{{ route('ptar.hallazgos.index') }}" class="ins-enlace">{{ trans_choice(':n hallazgo de PTAR|:n hallazgos de PTAR', $celda['abiertos'], ['n' => $celda['abiertos']]) }}</a>
                                            @else
                                                <ul class="space-y-1">
                                                    @forelse ($abiertos as $reporte)
                                                        <li class="flex flex-wrap items-center gap-2">
                                                            <span class="{{ \App\Models\MantenimientoReporte::CHIPS_PRIORIDAD[$reporte->prioridad] }}">{{ __(\App\Models\MantenimientoReporte::PRIORIDADES[$reporte->prioridad]) }}</span>
                                                            <a href="{{ route('mantenimiento.reportes.show', $reporte) }}" class="ins-enlace break-words">{{ \Illuminate\Support\Str::limit($reporte->anomalia, 80) }}</a>
                                                        </li>
                                                    @empty
                                                        <li class="text-gray-500">—</li>
                                                    @endforelse
                                                </ul>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap">{{ $ultima?->timezone('America/Cancun')->format('d/m/Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
