<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="$definicion['nombre']" :seccion="__('Equipamiento')" :grupo="__('Mantenimiento')" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('mantenimiento.partials.pestanas', ['activo' => ''])
            <x-insumos.avisos />

            @if ($estacion)
                <section class="space-y-3" aria-labelledby="captura-titulo">
                    <h2 id="captura-titulo" class="ins-titulo">{{ __('Captura de :estacion', ['estacion' => $estacion->nombre]) }}</h2>
                    <form method="POST" action="{{ route('mantenimiento.guardar', [$estacion, $grupo]) }}" class="space-y-3" data-aviso-cambios="{{ $errors->any() ? '1' : '' }}">
                        @csrf
                        @method('PUT')
                        {{-- Un renglón por equipo; en celular los campos se apilan sin deslizar de lado. --}}
                        <ul class="ins-card divide-y divide-gray-100">
                            @foreach ($definicion['equipos'] as $clave => $equipo)
                                @php $estado = $estados->get($clave); @endphp
                                <li class="grid grid-cols-3 items-end gap-3 p-4 lg:grid-cols-12">
                                    <div class="col-span-3 self-center lg:col-span-4">
                                        <p class="font-semibold text-gray-900">{{ $equipo['nombre'] }}</p>
                                        @if (($equipo['modulo'] ?? null) !== 'ptar')
                                            <p class="text-xs text-gray-500">{{ __('Última actualización') }}: {{ $estado?->updated_at?->timezone('America/Cancun')->format('d/m/Y') ?? '—' }}</p>
                                        @endif
                                    </div>
                                    @if (($equipo['modulo'] ?? null) === 'ptar')
                                        <div class="col-span-3 lg:col-span-8"><a href="{{ route('ptar.index') }}" class="ins-enlace !px-0">{{ __('Se captura en el Reporte de Estatus PTAR') }}</a></div>
                                    @else
                                        <div class="col-span-1 lg:col-span-2">
                                            <label class="ins-etiqueta" for="cant-{{ $clave }}">{{ __('Cantidad') }}<span class="sr-only"> {{ __('de :e', ['e' => $equipo['nombre']]) }}</span></label>
                                            <input id="cant-{{ $clave }}" name="equipos[{{ $clave }}][cantidad]" type="number" min="0" max="9999" inputmode="numeric" class="ins-campo mt-1 w-full" value="{{ old('equipos.'.$clave.'.cantidad', $estado?->cantidad) }}">
                                        </div>
                                        <div class="col-span-2 lg:col-span-4">
                                            <label class="ins-etiqueta" for="est-{{ $clave }}">{{ __('Estatus') }}<span class="sr-only"> {{ __('de :e', ['e' => $equipo['nombre']]) }}</span></label>
                                            <select id="est-{{ $clave }}" name="equipos[{{ $clave }}][estatus]" class="ins-campo mt-1 w-full">
                                                @foreach (\App\Models\MantenimientoEstado::ETIQUETAS as $valor => $texto)
                                                    <option value="{{ $valor }}" @selected(old('equipos.'.$clave.'.estatus', $estado?->estatus ?? 'sin_dato') === $valor)>{{ __($texto) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-span-3 lg:col-span-2 lg:text-right">
                                            <a href="{{ route('mantenimiento.reportes.create', ['equipo' => $clave]) }}" class="ins-enlace !px-0"><span>{{ __('Reportar falla') }}<span class="sr-only"> {{ __('en :e', ['e' => $equipo['nombre']]) }}</span></span></a>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <div class="ins-barra-acciones">
                            <p class="text-sm text-gray-500">{{ __('La fecha cambia solo en los equipos que modifiques.') }}</p>
                            <button type="submit" class="ins-btn-primario">{{ __('Guardar') }}</button>
                        </div>
                    </form>
                </section>
            @endif

            @if ($esZona)
                <section class="space-y-3" aria-labelledby="todas-titulo">
                    <h2 id="todas-titulo" class="ins-titulo">{{ __('Todas las estaciones') }}</h2>
                    @include('mantenimiento.partials.matriz', [
                        'equiposDeMatriz' => collect(\App\Services\Mantenimiento\Catalogo::equipos())->where('grupo', $grupo),
                        'nombreTabla' => __(':grupo por estación', ['grupo' => $definicion['nombre']]),
                    ])
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
