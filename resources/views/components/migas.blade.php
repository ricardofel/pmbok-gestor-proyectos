{{-- Migas de pan (spec 017): la última, sin url, es la página actual. --}}
@props(['migas' => []])

<nav aria-label="Migas de pan" class="mb-4 text-sm">
    <ol class="flex flex-wrap items-center gap-2 text-neutro-600">
        @foreach ($migas as $miga)
            <li class="flex items-center gap-2">
                @if (! $loop->first)
                    <span aria-hidden="true" class="text-neutro-400">/</span>
                @endif

                @if (! empty($miga['url']) && ! $loop->last)
                    <a href="{{ $miga['url'] }}" class="text-marca-700 underline-offset-2 hover:underline">{{ $miga['texto'] }}</a>
                @else
                    <span aria-current="page" class="font-medium text-neutro-900">{{ $miga['texto'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
