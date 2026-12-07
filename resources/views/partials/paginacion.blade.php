{{-- Paginación propia en español (spec 002, research R10) con la base visual (spec 017). --}}
@if ($paginator->hasPages())
    <nav class="mt-4 flex flex-wrap items-center gap-4 text-sm" aria-label="Paginación">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="text-neutro-500">Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="text-marca-700 underline underline-offset-2">Anterior</a>
        @endif

        <span class="text-neutro-700">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="text-marca-700 underline underline-offset-2">Siguiente</a>
        @else
            <span aria-disabled="true" class="text-neutro-500">Siguiente</span>
        @endif
    </nav>
@endif
