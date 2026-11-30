@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\VacacionConsolidado> $consolidados */
    $lunes = $semana['lunes'];
    $dia = fn ($f) => ucfirst($f->locale('es')->translatedFormat('D j M'));
    $marcas = [
        'sale' => [__('Sale'), 'ins-chip-info'],
        'vacaciones' => [__('Vacaciones'), 'ins-chip-ok'],
        'entra' => [__('Entra'), 'ins-chip-neutro'],
    ];
    $movimientos = [
        ['salen', __('Salen de vacaciones'), __('Nadie sale de vacaciones esta semana.')],
        ['entran', __('Entran (se presentan)'), __('Nadie regresa de vacaciones esta semana.')],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-vacaciones.titulo :titulo="__('Semana de vacaciones')"
                             :detalle="__('Del :a al :b', ['a' => $lunes->format('d/m/Y'), 'b' => $semana['domingo']->format('d/m/Y')])" />
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <x-vacaciones.nav activo="semana" />

            <x-insumos.avisos />

            <div class="ins-card ins-card-pad flex flex-wrap items-end justify-between gap-3">
                <form method="GET" action="{{ route('vacaciones.semana.index') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="semana" class="ins-etiqueta">{{ __('Semana que incluye el día') }}</label>
                        <input id="semana" name="semana" type="date" value="{{ $lunes->toDateString() }}" class="ins-campo mt-1">
                    </div>
                    <button type="submit" class="ins-btn-neutro">{{ __('Ver') }}</button>
                </form>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('vacaciones.semana.index', ['semana' => $lunes->subWeek()->toDateString()]) }}" class="ins-btn-neutro">{{ __('Semana anterior') }}</a>
                    @unless ($lunes->isSameDay($actual))
                        <a href="{{ route('vacaciones.semana.index') }}" class="ins-btn-neutro">{{ __('Semana actual') }}</a>
                    @endunless
                    <a href="{{ route('vacaciones.semana.index', ['semana' => $lunes->addWeek()->toDateString()]) }}" class="ins-btn-neutro">{{ __('Semana siguiente') }}</a>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ($movimientos as [$clave, $titulo, $vacio])
                    <section class="ins-card ins-card-pad space-y-2" aria-labelledby="mov-{{ $clave }}">
                        <h3 id="mov-{{ $clave }}" class="ins-titulo">{{ $titulo }} ({{ $semana[$clave]->count() }})</h3>
                        <ul class="divide-y divide-gray-100">
                            @forelse ($semana[$clave] as $p)
                                <li class="py-2 text-sm">
                                    <span class="font-medium text-gray-900">{{ $p['nombre'] }}</span>
                                    <span class="block text-xs text-gray-600">{{ $p['estacion'] }}@if ($p['no_empleado'] !== '') · {{ $p['no_empleado'] }}@endif</span>
                                    <span class="block text-gray-700">{{ __('Sale :a · se presenta :b', ['a' => $dia($p['sale']), 'b' => $dia($p['entra'])]) }} ({{ trans_choice(':n día hábil|:n días hábiles', $p['dias'], ['n' => $p['dias']]) }})</span>
                                </li>
                            @empty
                                <li class="py-2 text-sm text-gray-600">{{ $vacio }}</li>
                            @endforelse
                        </ul>
                    </section>
                @endforeach
            </div>

            <section class="space-y-2" aria-labelledby="calendario-semana">
                <h3 id="calendario-semana" class="ins-titulo">{{ __('Calendario de la semana') }}</h3>
                @if ($semana['personas']->isEmpty())
                    <div class="ins-card ins-card-pad text-sm text-gray-600">{{ __('Nadie está de vacaciones esta semana.') }}</div>
                @else
                    <div class="ins-tabla-marco">
                        <table class="ins-tabla">
                            <caption class="sr-only">{{ __('Vacaciones por persona y día') }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Persona') }}</th>
                                    @foreach ($semana['dias'] as $d)
                                        <th scope="col">{{ $dia($d['fecha']) }}@if ($d['inhabil'] !== null)<span class="block text-xs font-normal">{{ __('Inhábil') }}</span>@endif</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($semana['personas'] as $p)
                                    <tr>
                                        <th scope="row" class="px-3 py-2.5 text-left align-top font-medium text-gray-900 sm:px-4">{{ $p['nombre'] }}<span class="block text-xs font-normal text-gray-500">{{ $p['estacion'] }}</span></th>
                                        @foreach ($p['marcas'] as $marca)
                                            <td>
                                                @if ($marca !== null)
                                                    <span class="{{ $marcas[$marca][1] }}">{{ $marcas[$marca][0] }}</span>
                                                @else
                                                    <span class="text-gray-400" aria-hidden="true">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($esZona)
                <section class="space-y-3" aria-labelledby="consolidados-semana">
                    <h3 id="consolidados-semana" class="ins-titulo">{{ __('Consolidado semanal') }}</h3>
                    <div class="ins-card ins-card-pad flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-gray-600">{{ __('Cada lunes a las :hora (hora de Cancún) se genera solo el Excel de la semana que empieza: quién sale, quién entra y el calendario por estación.', ['hora' => config('vacaciones.consolidado_hora')]) }}</p>
                        <form method="POST" action="{{ route('vacaciones.semana.generar') }}">
                            @csrf
                            <input type="hidden" name="semana" value="{{ $lunes->toDateString() }}">
                            <button type="submit" class="ins-btn-secundario">{{ __('Generar el de la semana en pantalla') }}</button>
                        </form>
                    </div>
                    @if ($consolidados->isEmpty())
                        <div class="ins-card ins-card-pad text-center text-sm text-gray-600">{{ __('Aún no hay consolidados generados.') }}</div>
                    @else
                        <div class="ins-tabla-marco">
                            <table class="ins-tabla">
                                <caption class="sr-only">{{ __('Consolidados generados') }}</caption>
                                <thead><tr><th scope="col">{{ __('Semana') }}</th><th scope="col" class="!text-right">{{ __('Salen') }}</th><th scope="col" class="!text-right">{{ __('Entran') }}</th><th scope="col">{{ __('Generado') }}</th><th scope="col"><span class="sr-only">{{ __('Descargar') }}</span></th></tr></thead>
                                <tbody>
                                    @foreach ($consolidados as $c)
                                        <tr>
                                            <th scope="row" class="px-3 py-2.5 text-left font-medium text-gray-900 sm:px-4">{{ $c->semana_inicio->format('d/m/Y') }} – {{ $c->semana_inicio->addDays(6)->format('d/m/Y') }}</th>
                                            <td class="num">{{ $c->salen }}</td>
                                            <td class="num">{{ $c->entran }}</td>
                                            <td>{{ $c->updated_at->setTimezone('America/Cancun')->format('d/m/Y H:i') }} · {{ $c->generadoPor?->name ?? __('Automático') }}</td>
                                            <td class="num"><a href="{{ route('vacaciones.semana.descargar', $c) }}" class="ins-btn-secundario !min-h-[36px] !px-3">{{ __('Descargar Excel') }}<span class="sr-only">, {{ __('semana del :f', ['f' => $c->semana_inicio->format('d/m/Y')]) }}</span></a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
