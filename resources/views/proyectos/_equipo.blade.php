{{-- Equipo del proyecto: Aprobadores y Miembros (spec 003, CU-39). --}}
<section class="tarjeta" aria-labelledby="titulo-equipo">
    <h2 id="titulo-equipo">Equipo</h2>

    @unless ($miembros->contains(fn ($membresia) => $membresia->rol === \App\Enums\RolProyecto::Aprobador))
        <p class="ayuda">El proyecto no tiene ningún Aprobador: sin él no se puede proponer el avance de fase.</p>
    @endunless

    @if ($miembros->isEmpty())
        <p>Todavía no hay nadie en el equipo.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Persona</th>
                    <th scope="col">Papel</th>
                    @can('update', $proyecto)
                        <th scope="col">Acciones</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @foreach ($miembros as $membresia)
                    <tr @class(['inactivo' => ! ($membresia->usuario?->activo ?? false)])>
                        <td>{{ $membresia->usuario?->nombre ?? 'Persona eliminada' }}</td>
                        <td>{{ $membresia->rol->etiqueta() }}</td>
                        @can('update', $proyecto)
                            <td>
                                <div class="acciones">
                                    <form method="POST" action="{{ route('proyectos.miembros.update', [$proyecto, $membresia]) }}">
                                        @csrf
                                        @method('PUT')
                                        <label for="papel-{{ $membresia->id }}">Papel de {{ $membresia->usuario?->nombre }}</label>
                                        <select id="papel-{{ $membresia->id }}" name="rol">
                                            @foreach ($papeles as $papel)
                                                <option value="{{ $papel->value }}" @selected($membresia->rol === $papel)>{{ $papel->etiqueta() }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="boton boton--secundario">Cambiar</button>
                                    </form>
                                    <form method="POST" action="{{ route('proyectos.miembros.destroy', [$proyecto, $membresia]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="boton boton--peligro" aria-label="Quitar a {{ $membresia->usuario?->nombre }} del equipo">Quitar</button>
                                    </form>
                                </div>
                            </td>
                        @endcan
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @can('update', $proyecto)
        <h3>Añadir al equipo</h3>
        @if ($candidatos->isEmpty())
            <p>No hay más personas activas que se puedan añadir.</p>
        @else
            <form class="filtros" method="POST" action="{{ route('proyectos.miembros.store', $proyecto) }}" novalidate>
                @csrf
                <div class="campo">
                    <label for="usuario_id">Persona</label>
                    <select id="usuario_id" name="usuario_id" required @error('usuario_id') aria-invalid="true" aria-describedby="usuario-error" @enderror>
                        <option value="">Elige a una persona</option>
                        @foreach ($candidatos as $candidato)
                            <option value="{{ $candidato->id }}" @selected(old('usuario_id') === $candidato->id)>{{ $candidato->nombre }} ({{ $candidato->correo }})</option>
                        @endforeach
                    </select>
                    @error('usuario_id')
                        <p class="error" id="usuario-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="campo">
                    <label for="rol">Papel</label>
                    <select id="rol" name="rol" required @error('rol') aria-invalid="true" aria-describedby="rol-error" @enderror>
                        @foreach ($papeles as $papel)
                            <option value="{{ $papel->value }}" @selected(old('rol') === $papel->value)>{{ $papel->etiqueta() }}</option>
                        @endforeach
                    </select>
                    @error('rol')
                        <p class="error" id="rol-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="acciones">
                    <button type="submit" class="boton">Añadir</button>
                </div>
            </form>
        @endif
    @endcan
</section>
