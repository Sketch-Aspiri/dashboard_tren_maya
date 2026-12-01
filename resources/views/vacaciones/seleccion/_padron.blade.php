{{-- Personal de una estación con lo que eligió cada quien. Recibe $padron, $nombreTabla y $conAcciones. --}}
<div class="ins-tabla-marco">
    <table class="ins-tabla">
        <caption class="sr-only">{{ $nombreTabla }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('Persona') }}</th>
                <th scope="col">{{ __('Selección') }}</th>
                @if ($conAcciones)
                    <th scope="col">{{ __('Acciones') }}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($padron as $fila)
                @php
                    $persona = $fila['empleado'];
                    $plan = $fila['plan'];
                    $autorizada = $plan?->estado === 'autorizada';
                @endphp
                <tr>
                    <td class="fuerte">{{ $persona->nombre_completo }}<span class="block text-xs font-normal text-gray-500">{{ $persona->no_empleado }}</span></td>
                    <td>
                        @if (! $fila['lista'])
                            <span class="ins-chip-error">{{ __('Falta') }}</span>
                            @if ($plan?->selecciones->isNotEmpty())
                                <span class="text-xs text-gray-500">{{ __('Tiene un borrador sin enviar') }}</span>
                            @endif
                        @elseif ($plan->sin_vacaciones)
                            <span class="ins-chip-neutro">{{ __('Sin vacaciones este año') }}</span>
                        @else
                            <span class="{{ $autorizada ? 'ins-chip-ok' : 'ins-chip-info' }}">
                                {{ $autorizada ? __('Con visto bueno') : ($plan->cargada_por ? __('Cargada por el jefe') : __('La pidió la persona')) }}
                            </span>
                        @endif
                        @if ($plan?->selecciones->isNotEmpty())
                            <ul class="mt-1 space-y-0.5 text-sm">
                                @foreach ($plan->selecciones->sortBy('trimestre') as $s)
                                    <li>{{ $s->trimestre }}º · {{ $s->periodo->etiqueta() }} <span class="text-xs text-gray-500">({{ $s->periodo->dias }} {{ __('días') }})</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    @if ($conAcciones)
                        <td>
                            @if (! $autorizada)
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('vacaciones.seleccion.cargar', $persona) }}" class="ins-btn-neutro">
                                        <span>{{ $fila['lista'] && ! $plan->sin_vacaciones ? __('Corregir') : __('Cargar') }}<span class="sr-only"> {{ $persona->nombre_completo }}</span></span>
                                    </a>
                                    @if ($plan?->sin_vacaciones)
                                        <form method="POST" action="{{ route('vacaciones.seleccion.sin.quitar', $persona) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="ins-btn-neutro"><span>{{ __('Sí toma vacaciones') }}<span class="sr-only"> {{ $persona->nombre_completo }}</span></span></button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('vacaciones.seleccion.sin', $persona) }}"
                                              @if ($plan?->selecciones->isNotEmpty()) onsubmit="return confirm('{{ __('Se borrarán los periodos elegidos. ¿Marcar sin vacaciones?') }}')" @endif>
                                            @csrf
                                            <button type="submit" class="ins-btn-neutro"><span>{{ __('Sin vacaciones') }}<span class="sr-only"> {{ $persona->nombre_completo }}</span></span></button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $conAcciones ? 3 : 2 }}">{{ __('No hay personal activo en la estación.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
