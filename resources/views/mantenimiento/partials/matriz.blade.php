{{-- Equipo × estación. Recibe $equiposDeMatriz (clave => equipo), $estaciones, $celdas y $nombreTabla. --}}
<div class="ins-tabla-marco">
    <table class="ins-tabla">
        <caption class="sr-only">{{ $nombreTabla }}</caption>
        <thead>
            <tr>
                <th scope="col" class="sticky left-0 z-10 bg-gray-50">{{ __('Equipo') }}</th>
                @foreach ($estaciones as $estacion)
                    <th scope="col" class="min-w-[5.5rem] !whitespace-normal !px-1 !text-center"><a href="{{ route('mantenimiento.estacion', $estacion) }}" class="ins-enlace !px-0">{{ $estacion->nombre }}</a></th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($equiposDeMatriz as $clave => $equipo)
                <tr>
                    <th scope="row" class="sticky left-0 z-10 min-w-[9rem] max-w-[11rem] bg-white px-3 py-2.5 text-left font-medium text-gray-900 sm:px-4">
                        <a href="{{ route('mantenimiento.equipo', [$equipo['grupo'], $clave]) }}" class="ins-enlace !px-0">{{ $equipo['nombre'] }}</a>
                        <span class="block text-xs font-normal text-gray-500">{{ implode(' · ', $equipo['coordinaciones']) }}</span>
                    </th>
                    @foreach ($estaciones as $estacion)
                        @php $celda = $celdas[$clave][$estacion->id]; @endphp
                        <td class="!px-1 !text-center">
                            <span class="{{ \App\Models\MantenimientoEstado::CHIPS[$celda['estatus']] }}" title="{{ __(\App\Models\MantenimientoEstado::ETIQUETAS[$celda['estatus']]) }}">
                                <span aria-hidden="true">{{ __(\App\Models\MantenimientoEstado::CORTAS[$celda['estatus']]) }}</span>
                                <span class="sr-only">{{ __(\App\Models\MantenimientoEstado::ETIQUETAS[$celda['estatus']]) }}</span>
                            </span>
                            @if ($celda['abiertos'] > 0)
                                <span class="mt-1 block text-xs font-semibold text-gray-700">{{ trans_choice(':n abierto|:n abiertos', $celda['abiertos'], ['n' => $celda['abiertos']]) }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
