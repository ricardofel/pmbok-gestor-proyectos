{{-- Campos comunes del alta y la edición: $usuario (nulo en el alta), $roles y $puedeCambiarRol. --}}
<div class="campo">
    <label for="nombre">Nombre</label>
    <input id="nombre" name="nombre" type="text" value="{{ old('nombre', $usuario?->nombre) }}" maxlength="120" required
        @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
    @error('nombre')
        <p class="error" id="nombre-error">{{ $message }}</p>
    @enderror
</div>

<div class="campo">
    <label for="correo">Correo</label>
    <input id="correo" name="correo" type="email" value="{{ old('correo', $usuario?->correo) }}" maxlength="254" required
        @error('correo') aria-invalid="true" aria-describedby="correo-error" @enderror>
    @error('correo')
        <p class="error" id="correo-error">{{ $message }}</p>
    @enderror
</div>

@if ($puedeCambiarRol)
    <div class="campo">
        <label for="rol">Rol global</label>
        <select id="rol" name="rol" aria-describedby="rol-ayuda @error('rol') rol-error @enderror"
            @error('rol') aria-invalid="true" @enderror>
            <option value="">Sin rol global</option>
            @foreach ($roles as $rol)
                <option value="{{ $rol->value }}" @selected(old('rol', $usuario?->rol?->value) === $rol->value)>{{ $rol->etiqueta() }}</option>
            @endforeach
        </select>
        <p class="ayuda" id="rol-ayuda">Sin rol global, la persona entra solo en los proyectos donde forma parte del equipo.</p>
        @error('rol')
            <p class="error" id="rol-error">{{ $message }}</p>
        @enderror
    </div>
@else
    <p>Rol global: <strong>{{ $usuario?->rol?->etiqueta() ?? 'Sin rol global' }}</strong>. No puedes cambiar tu propio rol.</p>
    @error('rol')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror
@endif
