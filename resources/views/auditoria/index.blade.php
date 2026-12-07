@extends('layouts.app')

@section('titulo', 'Bitácora')

@section('contenido')
    <h1>Bitácora</h1>

    <form class="filtros" method="GET" action="{{ route('auditoria.index') }}" novalidate>
        <div class="campo">
            <label for="autor">Autor</label>
            <select id="autor" name="autor">
                <option value="">Todos</option>
                <option value="{{ $autorSistema }}" @selected($filtros['autor'] === $autorSistema)>Sistema</option>
                @foreach ($autores as $autor)
                    <option value="{{ $autor->id }}" @selected($filtros['autor'] === $autor->id)>{{ $autor->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="campo">
            <label for="accion">Acción</label>
            <select id="accion" name="accion" @error('accion') aria-invalid="true" aria-describedby="accion-error" @enderror>
                <option value="">Todas</option>
                @foreach ($acciones as $accion)
                    <option value="{{ $accion->value }}" @selected($filtros['accion'] === $accion->value)>{{ $accion->etiqueta() }}</option>
                @endforeach
            </select>
            @error('accion')
                <p class="error" id="accion-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="campo">
            <label for="entidad">Tipo de registro</label>
            <select id="entidad" name="entidad">
                <option value="">Todos</option>
                @foreach ($entidades as $entidad)
                    <option value="{{ $entidad }}" @selected($filtros['entidad'] === $entidad)>{{ $entidad }}</option>
                @endforeach
            </select>
        </div>

        <div class="campo">
            <label for="desde">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ old('desde', $filtros['desde']) }}"
                @error('desde') aria-invalid="true" aria-describedby="desde-error" @enderror>
            @error('desde')
                <p class="error" id="desde-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="campo">
            <label for="hasta">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ old('hasta', $filtros['hasta']) }}"
                @error('hasta') aria-invalid="true" aria-describedby="hasta-error" @enderror>
            @error('hasta')
                <p class="error" id="hasta-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="acciones">
            <button type="submit" class="boton">Filtrar</button>
            <a href="{{ route('auditoria.index') }}">Quitar los filtros</a>
        </div>
    </form>

    @if ($registros->isEmpty())
        <p class="tarjeta">No hay registros que cumplan estos filtros.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Fecha y hora</th>
                    <th scope="col">Autor</th>
                    <th scope="col">Acción</th>
                    <th scope="col">Registro</th>
                    <th scope="col">Valor anterior</th>
                    <th scope="col">Valor nuevo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($registros as $registro)
                    <tr>
                        <td><time datetime="{{ $registro->fecha->toIso8601String() }}">{{ $registro->fecha->format('d/m/Y H:i:s') }}</time></td>
                        <td>{{ $registro->autor?->nombre ?? 'Sistema' }}</td>
                        <td>{{ $registro->accion->etiqueta() }}</td>
                        <td>{{ $registro->entidad }} <span class="ayuda">{{ $registro->entidad_id }}</span></td>
                        <td>@include('auditoria._valores', ['valores' => $registro->valor_anterior])</td>
                        <td>@include('auditoria._valores', ['valores' => $registro->valor_nuevo])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $registros->links('partials.paginacion') }}
    @endif
@endsection
