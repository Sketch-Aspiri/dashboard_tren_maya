{{-- Un grupo de opciones por trimestre. Recibe $plan, $catalogo, $tope, $picos, $elegidos y $editable. --}}
@php
    $trimestres = [1 => __('Enero a marzo'), 2 => __('Abril a junio'), 3 => __('Julio a septiembre'), 4 => __('Octubre a diciembre')];
@endphp

@foreach ($trimestres as $t => $nombreTrimestre)
    <fieldset class="ins-card ins-card-pad" @disabled(! $editable)>
        <legend class="px-1 font-heading text-base font-semibold text-gray-900">{{ $t }}º {{ __('trimestre') }} · {{ $nombreTrimestre }}</legend>
        <div class="mt-2 grid gap-2 sm:grid-cols-2">
            <label class="flex min-h-[44px] items-center gap-2 rounded border border-gray-200 px-3 py-2 text-sm">
                <input type="radio" name="periodos[{{ $t }}]" value="" @checked(! isset($elegidos[$t])) class="text-brand-green focus:ring-brand-teal">
                <span>{{ __('Ninguno en este trimestre') }}</span>
            </label>
            @foreach ($catalogo[$t] ?? [] as $p)
                @php
                    $lleno = ($picos[$p->id] ?? 0) >= $tope;
                    $marcado = ($elegidos[$t] ?? null) === $p->id;
                    $bloqueado = ! $p->autorizado || ($lleno && ! $marcado);
                @endphp
                <label class="flex min-h-[44px] items-center gap-2 rounded border px-3 py-2 text-sm {{ $bloqueado ? 'border-gray-100 text-gray-400' : 'border-gray-200' }}">
                    <input type="radio" name="periodos[{{ $t }}]" value="{{ $p->id }}" @checked($marcado) @disabled($bloqueado) class="text-brand-green focus:ring-brand-teal">
                    <span class="flex-1">{{ $p->etiqueta() }}</span>
                    <span class="text-xs">{{ $p->dias }} {{ __('días') }}</span>
                    @if (! $p->autorizado)
                        <span class="ins-chip-neutro">{{ $p->nota ?? __('No autorizado') }}</span>
                    @elseif ($lleno && ! $marcado)
                        <span class="ins-chip-error">{{ __('Lleno') }}</span>
                    @endif
                </label>
            @endforeach
        </div>
    </fieldset>
@endforeach
