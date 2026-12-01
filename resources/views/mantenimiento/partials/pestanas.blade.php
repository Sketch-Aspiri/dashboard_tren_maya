{{-- Pestañas de un grupo: el resumen y un módulo por equipo. Recibe $grupo, $definicion y $activo. --}}
<nav aria-label="{{ __('Equipos de :grupo', ['grupo' => $definicion['nombre']]) }}" class="ins-card overflow-x-auto">
    <ul class="flex min-w-max items-stretch gap-1 px-2">
        @foreach (['' => ['nombre' => __('Resumen')]] + $definicion['equipos'] as $clave => $opcion)
            <li>
                <a href="{{ $clave === '' ? route('mantenimiento.grupo', $grupo) : route('mantenimiento.equipo', [$grupo, $clave]) }}"
                   @if ($activo === $clave) aria-current="page" @endif
                   class="inline-flex min-h-[48px] items-center border-b-2 px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-teal {{ $activo === $clave ? 'border-brand-green text-brand-green' : 'border-transparent text-gray-600 hover:border-brand-mint hover:text-brand-green' }}">
                    {{ $opcion['nombre'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
