{{-- Campos comunes del alta y la edición: $usuario (nulo en el alta), $roles y $puedeCambiarRol. --}}
<x-campo nombre="nombre" etiqueta="Nombre" :valor="$usuario?->nombre" maxlength="120" requerido />
<x-campo nombre="correo" etiqueta="Correo" tipo="email" :valor="$usuario?->correo" maxlength="254" requerido
         autocapitalize="none" autocorrect="off" spellcheck="false" />

@if ($puedeCambiarRol)
    <x-campo nombre="rol" etiqueta="Rol global" tipo="select" vacio="Sin rol global" :valor="$usuario?->rol?->value"
             :opciones="collect($roles)->mapWithKeys(fn ($rol) => [$rol->value => $rol->etiqueta()])->all()"
             ayuda="Sin rol global, la persona entra solo en los proyectos donde forma parte del equipo." />
@else
    <p class="mb-5 text-neutro-700">Rol global: <strong>{{ $usuario?->rol?->etiqueta() ?? 'Sin rol global' }}</strong>. No puedes cambiar tu propio rol.</p>
    @error('rol')
        <x-mensaje tipo="error" class="mb-5">{{ $message }}</x-mensaje>
    @enderror
@endif
