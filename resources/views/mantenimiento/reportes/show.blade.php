@php
    use App\Models\MantenimientoReporte;
    $fecha = fn ($momento) => $momento?->timezone('America/Cancun')->format('d/m/Y H:i');
    $datos = [
        __('Anomalía') => $reporte->anomalia, __('Área') => $reporte->area,
        __('Requerimiento') => $reporte->requerimiento, __('Objetivo') => $reporte->objetivo,
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-insumos.titulo :titulo="$reporte->nombreEquipo().' — '.$reporte->estacion->nombre"
                          :volver="route('mantenimiento.reportes.index')" :volver-texto="__('Reportes de falla')" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-insumos.avisos />

            <section class="ins-card ins-card-pad space-y-3" aria-labelledby="datos-titulo">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="datos-titulo" class="ins-titulo">{{ __('Reporte :n', ['n' => $reporte->id]) }}</h2>
                    <div class="flex flex-wrap gap-2">
                        <span class="{{ MantenimientoReporte::CHIPS_PRIORIDAD[$reporte->prioridad] }}">{{ __(MantenimientoReporte::PRIORIDADES[$reporte->prioridad]) }}</span>
                        <span class="{{ MantenimientoReporte::CHIPS_ESTADO[$reporte->estado] }}">{{ __(MantenimientoReporte::ESTADOS[$reporte->estado]) }}</span>
                    </div>
                </div>
                <dl class="space-y-3 text-sm">
                    @foreach ($datos as $etiqueta => $valor)
                        <div><dt class="text-gray-500">{{ $etiqueta }}</dt><dd class="whitespace-pre-line break-words font-medium text-gray-900">{{ $valor }}</dd></div>
                    @endforeach
                </dl>
                <p class="text-xs text-gray-500">
                    {{ __('Reportado el :f', ['f' => $fecha($reporte->created_at)]) }}@if ($reporte->reportadoPor) · {{ $reporte->reportadoPor->name }}@endif
                    @if ($reporte->cerrado_at) · {{ __('Cerrado el :f', ['f' => $fecha($reporte->cerrado_at)]) }} @endif
                </p>
                @if ($grupo)
                    <a href="{{ route('mantenimiento.grupo', $grupo) }}" class="ins-enlace">{{ __('Ver o actualizar el estatus del equipo') }}</a>
                @endif
            </section>

            <x-seguimiento-tickets :modelo="$reporte" />

            @if ($puedeTickets && $reporte->estaAbierto() && $reporte->vinculosTickets->isEmpty())
                @if ($reporte->tickets_enviado_at && $reporte->tickets_enviado_at->gt(now()->subHour()))
                    <p class="text-sm text-gray-500">{{ __('Mandado a Tickets el :f; el folio aparecerá en unos momentos.', ['f' => $fecha($reporte->tickets_enviado_at)]) }}</p>
                @else
                    <form method="POST" action="{{ route('mantenimiento.reportes.tickets', $reporte) }}">
                        @csrf
                        <button type="submit" class="ins-btn-secundario">{{ $reporte->tickets_enviado_at ? __('Reintentar envío a Tickets (sin folio)') : __('Crear actividad en Tickets') }}</button>
                    </form>
                @endif
            @endif

            <section class="space-y-3" aria-labelledby="avances-titulo">
                <h2 id="avances-titulo" class="ins-titulo">{{ __('Seguimiento') }}</h2>
                <ol class="space-y-2">
                    @forelse ($reporte->avances as $avance)
                        <li class="ins-card ins-card-pad space-y-1 text-sm">
                            <p class="text-xs text-gray-500">{{ $fecha($avance->created_at) }}@if ($avance->autor) · {{ $avance->autor->name }}@endif</p>
                            @if ($avance->estado)
                                <p class="font-semibold text-gray-900">{{ __('Estado: :e', ['e' => __(MantenimientoReporte::ESTADOS[$avance->estado])]) }}</p>
                            @endif
                            @if ($avance->prioridad)
                                <p class="font-semibold text-gray-900">{{ __('Prioridad: :p', ['p' => __(MantenimientoReporte::PRIORIDADES[$avance->prioridad])]) }}</p>
                            @endif
                            @if ($avance->texto)
                                <p class="whitespace-pre-line break-words text-gray-800">{{ $avance->texto }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="ins-card ins-card-pad text-sm text-gray-600">{{ __('Aún no hay avances.') }}</li>
                    @endforelse
                </ol>

                @if ($puedeSeguir)
                    <form method="POST" action="{{ route('mantenimiento.reportes.seguir', $reporte) }}" class="ins-card ins-card-pad space-y-3">
                        @csrf
                        <div>
                            <label for="texto" class="ins-etiqueta">{{ __('Avance o comentario') }}</label>
                            <textarea id="texto" name="texto" rows="3" maxlength="2000" class="ins-campo mt-1">{{ old('texto') }}</textarea>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="estado" class="ins-etiqueta">{{ __('Cambiar estado') }}</label>
                                <select id="estado" name="estado" class="ins-campo mt-1">
                                    <option value="">{{ __('Sin cambio') }}</option>
                                    @foreach ($transiciones as $valor => $texto)
                                        <option value="{{ $valor }}" @selected(old('estado') === $valor)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="prioridad" class="ins-etiqueta">{{ __('Prioridad') }}</label>
                                <select id="prioridad" name="prioridad" class="ins-campo mt-1">
                                    @foreach (MantenimientoReporte::PRIORIDADES as $valor => $texto)
                                        <option value="{{ $valor }}" @selected(old('prioridad', $reporte->prioridad) === $valor)>{{ __($texto) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="ins-btn-primario">{{ __('Guardar seguimiento') }}</button>
                    </form>
                @endif
            </section>

            <section class="space-y-3" aria-labelledby="fotos-titulo">
                <h2 id="fotos-titulo" class="ins-titulo">{{ __('Fotos') }} ({{ $reporte->evidencias->count() }} / {{ $maxEvidencias }})</h2>
                @if ($reporte->evidencias->isEmpty())
                    <p class="text-sm text-gray-500">{{ __('Aún no hay fotos.') }}</p>
                @else
                    <ul class="grid grid-cols-2 gap-4 lg:grid-cols-3">
                        @foreach ($reporte->evidencias as $foto)
                            <li class="ins-card overflow-hidden">
                                <a href="{{ route('mantenimiento.evidencia', [$reporte, $foto]) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('mantenimiento.evidencia', [$reporte, $foto]) }}" alt="{{ $foto->pie ?: $foto->nombre }}" loading="lazy" class="h-40 w-full object-cover">
                                </a>
                                <div class="flex items-center justify-between gap-2 p-2 text-sm">
                                    <span class="min-w-0 break-words text-gray-600">{{ $foto->pie ?: $foto->nombre }}</span>
                                    @if ($puedeSeguir)
                                        <form method="POST" action="{{ route('mantenimiento.evidencias.destroy', [$reporte, $foto]) }}" onsubmit="return confirm('{{ __('¿Quitar esta foto?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ins-enlace-peligro !min-h-[36px]"><span>{{ __('Quitar') }}<span class="sr-only"> {{ __('la foto :f', ['f' => $foto->pie ?: $foto->nombre]) }}</span></span></button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($puedeSeguir && $reporte->evidencias->count() < $maxEvidencias)
                    <form method="POST" action="{{ route('mantenimiento.evidencias.store', $reporte) }}" enctype="multipart/form-data" class="ins-card ins-card-pad grid grid-cols-1 gap-3 lg:grid-cols-12">
                        @csrf
                        <div class="lg:col-span-5">
                            <label for="foto" class="ins-etiqueta">{{ __('Foto (JPG o PNG)') }}</label>
                            <input id="foto" name="foto" type="file" required accept=".jpg,.jpeg,.png" class="ins-campo mt-1">
                        </div>
                        <div class="lg:col-span-5">
                            <label for="pie" class="ins-etiqueta">{{ __('Pie de foto (opcional)') }}</label>
                            <input id="pie" name="pie" type="text" maxlength="255" class="ins-campo mt-1" value="{{ old('pie') }}">
                        </div>
                        <div class="flex items-end lg:col-span-2">
                            <button type="submit" class="ins-btn-secundario w-full">{{ __('Subir foto') }}</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
