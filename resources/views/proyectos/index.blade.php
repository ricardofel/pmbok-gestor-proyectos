@extends('layouts.app')

@section('titulo', 'Proyectos')

@section('contenido')
    <div class="acciones">
        <h1>Proyectos</h1>
        @can('create', \App\Models\Proyecto::class)
            <a class="boton" href="{{ route('proyectos.create') }}">Registrar proyecto</a>
        @endcan
    </div>

    <form class="filtros" method="GET" action="{{ route('proyectos.index') }}" novalidate>
        <div class="campo">
            <label for="fase">Fase</label>
            <select id="fase" name="fase" @error('fase') aria-invalid="true" aria-describedby="fase-error" @enderror>
                <option value="">Todas</option>
                @foreach ($fases as $fase)
                    <option value="{{ $fase->value }}" @selected($filtros['fase'] === $fase->value)>{{ $fase->etiqueta() }}</option>
                @endforeach
            </select>
            @error('fase')
                <p class="error" id="fase-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="campo">
            <label for="gerente">Gerente</label>
            <select id="gerente" name="gerente">
                <option value="">Todos</option>
                @foreach ($gerentes as $gerente)
                    <option value="{{ $gerente->id }}" @selected($filtros['gerente'] === $gerente->id)>{{ $gerente->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado" @error('estado') aria-invalid="true" aria-describedby="estado-error" @enderror>
                <option value="">Todos</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->value }}" @selected($filtros['estado'] === $estado->value)>{{ $estado->etiqueta() }}</option>
                @endforeach
            </select>
            @error('estado')
                <p class="error" id="estado-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="acciones">
            <button type="submit" class="boton">Filtrar</button>
            <a href="{{ route('proyectos.index') }}">Quitar los filtros</a>
        </div>
    </form>

    @if ($proyectos->isEmpty())
        <p class="tarjeta">No hay proyectos que mostrar con estos filtros.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Proyecto</th>
                    <th scope="col">Gerente</th>
                    <th scope="col">Fase actual</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($proyectos as $proyecto)
                    <tr>
                        <td><a href="{{ route('proyectos.show', $proyecto) }}">{{ $proyecto->nombre }}</a></td>
                        <td>{{ $proyecto->gerente?->nombre ?? 'Sin asignar' }}</td>
                        <td>{{ $proyecto->fase_actual->etiqueta() }}</td>
                        <td>{{ $proyecto->estado->etiqueta() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $proyectos->links('partials.paginacion') }}
    @endif
@endsection
