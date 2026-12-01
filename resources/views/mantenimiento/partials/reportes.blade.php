{{-- Lista de reportes de falla. Recibe $reportes y $conEstacion. --}}
@forelse ($reportes as $reporte)
    <article class="ins-card ins-card-pad space-y-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <h3 class="font-semibold text-gray-900">
                <a href="{{ route('mantenimiento.reportes.show', $reporte) }}" class="ins-enlace"><span>{{ $reporte->nombreEquipo() }}{{ $conEstacion ? ' · '.$reporte->estacion?->nombre : '' }}<span class="sr-only"> {{ __('reporte :n', ['n' => $reporte->id]) }}</span></span></a>
            </h3>
            <div class="flex flex-wrap gap-2">
                <span class="{{ \App\Models\MantenimientoReporte::CHIPS_PRIORIDAD[$reporte->prioridad] }}">{{ __(\App\Models\MantenimientoReporte::PRIORIDADES[$reporte->prioridad]) }}</span>
                <span class="{{ \App\Models\MantenimientoReporte::CHIPS_ESTADO[$reporte->estado] }}">{{ __(\App\Models\MantenimientoReporte::ESTADOS[$reporte->estado]) }}</span>
            </div>
        </div>
        <p class="whitespace-pre-line break-words text-sm text-gray-800">{{ \Illuminate\Support\Str::limit($reporte->anomalia, 240) }}</p>
        <p class="text-xs text-gray-500">
            {{ __('Área') }}: {{ $reporte->area }} · {{ __('Reportado') }}: {{ $reporte->created_at->timezone('America/Cancun')->format('d/m/Y') }}
            @if ($reporte->evidencias_count) · {{ trans_choice(':n foto|:n fotos', $reporte->evidencias_count, ['n' => $reporte->evidencias_count]) }} @endif
        </p>
    </article>
@empty
    <p class="ins-card ins-card-pad text-sm text-gray-600">{{ __('No hay reportes que mostrar.') }}</p>
@endforelse
