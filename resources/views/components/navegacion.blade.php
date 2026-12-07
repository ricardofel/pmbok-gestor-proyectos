{{-- Navegación principal por rol (spec 017). La lógica está en App\View\Components\Navegacion. --}}
@if ($opciones !== [])
    <nav aria-label="Principal">
        <ul class="flex flex-wrap gap-1">
            @foreach ($opciones as $opcion)
                <li>
                    <a href="{{ $opcion['url'] }}"
                       @if ($opcion['actual']) aria-current="page" @endif
                       @class([
                           'block rounded-control px-3 py-2 text-sm font-medium',
                           'bg-marca-50 text-marca-700' => $opcion['actual'],
                           'text-neutro-700 hover:bg-neutro-100 hover:text-neutro-900' => ! $opcion['actual'],
                       ])>
                        {{ $opcion['texto'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
