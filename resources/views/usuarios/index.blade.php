@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <div class="acciones">
        <h1>Usuarios</h1>
        <a class="boton" href="{{ route('usuarios.create') }}">Dar de alta</a>
    </div>

    <table>
        <thead>
            <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Correo</th>
                <th scope="col">Rol global</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($usuarios as $usuario)
                <tr @class(['inactivo' => ! $usuario->activo])>
                    <td>{{ $usuario->nombre }}</td>
                    <td>{{ $usuario->correo }}</td>
                    <td>{{ $usuario->rol?->etiqueta() ?? 'Sin rol global' }}</td>
                    <td>{{ $usuario->activo ? 'Activo' : 'De baja' }}</td>
                    <td>
                        <div class="acciones">
                            <a href="{{ route('usuarios.edit', $usuario) }}" aria-label="Editar a {{ $usuario->nombre }}">Editar</a>

                            @if ($usuario->activo)
                                @can('desactivar', $usuario)
                                    <form method="POST" action="{{ route('usuarios.desactivar', $usuario) }}">
                                        @csrf
                                        <button type="submit" class="boton boton--peligro" aria-label="Dar de baja a {{ $usuario->nombre }}">Dar de baja</button>
                                    </form>
                                @endcan
                            @else
                                <form method="POST" action="{{ route('usuarios.reactivar', $usuario) }}">
                                    @csrf
                                    <button type="submit" class="boton boton--secundario" aria-label="Reactivar a {{ $usuario->nombre }}">Reactivar</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $usuarios->links('partials.paginacion') }}
@endsection
