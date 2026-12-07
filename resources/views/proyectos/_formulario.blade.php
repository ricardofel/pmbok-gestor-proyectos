{{-- Campos del alta y la edición de un proyecto: $proyecto (nulo en el alta) y $gerentes. --}}
<div class="campo">
    <label for="nombre">Nombre</label>
    <input id="nombre" name="nombre" type="text" value="{{ old('nombre', $proyecto?->nombre) }}" maxlength="120" required
        @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
    @error('nombre')
        <p class="error" id="nombre-error">{{ $message }}</p>
    @enderror
</div>

<div class="campo">
    <label for="gerente_id">Gerente de proyecto</label>
    <select id="gerente_id" name="gerente_id" required aria-describedby="gerente-ayuda @error('gerente_id') gerente-error @enderror"
        @error('gerente_id') aria-invalid="true" @enderror>
        <option value="">Elige un gerente</option>
        @foreach ($gerentes as $gerente)
            <option value="{{ $gerente->id }}" @selected(old('gerente_id', $proyecto?->gerente_id) === $gerente->id)>{{ $gerente->nombre }} ({{ $gerente->correo }})</option>
        @endforeach
    </select>
    <p class="ayuda" id="gerente-ayuda">Solo aparecen las personas activas con el rol Gerente de proyecto.</p>
    @error('gerente_id')
        <p class="error" id="gerente-error">{{ $message }}</p>
    @enderror
</div>
