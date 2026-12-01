@php
    use App\Models\MantenimientoEstado;
    use App\Models\MantenimientoReporte;
    $campos = [
        'anomalia' => [__('Anomalía, incidencia, percance o afectación (clara y precisa)'), 4, 3000],
        'requerimiento' => [__('Requerimiento o trabajo de mantenimiento (preventivo o correctivo)'), 3, 3000],
        'objetivo' => [__('Objetivo final de los trabajos'), 2, 2000],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="__('Reportar una falla')" :detalle="$estacion->nombre"
                          :volver="route('mantenimiento.reportes.index')" :volver-texto="__('Reportes de falla')" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-insumos.avisos />

            <form method="POST" action="{{ route('mantenimiento.reportes.store') }}" enctype="multipart/form-data" class="ins-card ins-card-pad space-y-4">
                @csrf
                <div>
                    <label for="equipo" class="ins-etiqueta">{{ __('Equipo') }}</label>
                    <select id="equipo" name="equipo" required class="ins-campo mt-1">
                        <option value="">{{ __('Elige un equipo') }}</option>
                        @foreach ($grupos as $grupo)
                            <optgroup label="{{ $grupo['nombre'] }}">
                                @foreach ($grupo['equipos'] as $clave => $opcion)
                                    @if (! isset($opcion['modulo']))
                                        <option value="{{ $clave }}" @selected(old('equipo', $equipo) === $clave)>{{ $opcion['nombre'] }}</option>
                                    @endif
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Las fallas de la planta de tratamiento se registran en el Reporte de Estatus PTAR.') }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="estatus_equipo" class="ins-etiqueta">{{ __('¿Cómo queda el equipo?') }}</label>
                        <select id="estatus_equipo" name="estatus_equipo" required class="ins-campo mt-1">
                            @foreach ([MantenimientoEstado::CON_FALLAS, MantenimientoEstado::FUERA_SERVICIO, MantenimientoEstado::OPERATIVO] as $valor)
                                <option value="{{ $valor }}" @selected(old('estatus_equipo') === $valor)>{{ __(MantenimientoEstado::ETIQUETAS[$valor]) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="prioridad" class="ins-etiqueta">{{ __('Prioridad') }}</label>
                        <select id="prioridad" name="prioridad" required class="ins-campo mt-1">
                            @foreach (MantenimientoReporte::PRIORIDADES as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('prioridad', MantenimientoReporte::ORDINARIO) === $valor)>{{ __($texto) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="area" class="ins-etiqueta">{{ __('Área específica de la estación') }}</label>
                    <input id="area" name="area" type="text" required maxlength="160" class="ins-campo mt-1" value="{{ old('area') }}">
                </div>

                @foreach ($campos as $nombre => [$etiqueta, $renglones, $maximo])
                    <div>
                        <label for="{{ $nombre }}" class="ins-etiqueta">{{ $etiqueta }}</label>
                        <textarea id="{{ $nombre }}" name="{{ $nombre }}" required rows="{{ $renglones }}" maxlength="{{ $maximo }}" class="ins-campo mt-1">{{ old($nombre) }}</textarea>
                    </div>
                @endforeach

                <div>
                    <label for="fotos" class="ins-etiqueta">{{ __('Fotos (opcional, JPG o PNG, hasta :n)', ['n' => config('mantenimiento.max_evidencias')]) }}</label>
                    <input id="fotos" name="fotos[]" type="file" multiple accept=".jpg,.jpeg,.png" class="ins-campo mt-1">
                </div>

                <button type="submit" class="ins-btn-primario">{{ __('Enviar reporte') }}</button>
            </form>
        </div>
    </div>
</x-app-layout>
