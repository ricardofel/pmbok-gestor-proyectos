<x-layout titulo="Usuarios">
    <x-slot:acciones>
        <x-boton :href="route('usuarios.create')">Dar de alta</x-boton>
    </x-slot:acciones>

    <x-tabla titulo="Usuarios del sistema" :columnas="['Nombre', 'Correo', 'Rol global', 'Estado', 'Acciones']">
        @foreach ($usuarios as $usuario)
            <tr @class(['text-neutro-500' => ! $usuario->activo])>
                <td>{{ $usuario->nombre }}</td>
                <td>{{ $usuario->correo }}</td>
                <td>{{ $usuario->rol?->etiqueta() ?? 'Sin rol global' }}</td>
                <td>
                    <x-insignia :tipo="$usuario->activo ? 'exito' : 'neutro'">{{ $usuario->activo ? 'Activo' : 'De baja' }}</x-insignia>
                </td>
                <td>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-boton variante="enlace" :href="route('usuarios.edit', $usuario)" aria-label="Editar a {{ $usuario->nombre }}">Editar</x-boton>

                        @if ($usuario->activo)
                            @can('desactivar', $usuario)
                                <form method="POST" action="{{ route('usuarios.desactivar', $usuario) }}">
                                    @csrf
                                    <x-boton tipo="submit" variante="peligro" aria-label="Dar de baja a {{ $usuario->nombre }}">Dar de baja</x-boton>
                                </form>
                            @endcan
                        @else
                            <form method="POST" action="{{ route('usuarios.reactivar', $usuario) }}">
                                @csrf
                                <x-boton tipo="submit" variante="secundario" aria-label="Reactivar a {{ $usuario->nombre }}">Reactivar</x-boton>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-tabla>

    {{ $usuarios->links('partials.paginacion') }}
</x-layout>
