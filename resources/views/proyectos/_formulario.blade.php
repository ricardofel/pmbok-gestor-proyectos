{{-- Campos del alta y la edición de un proyecto: $proyecto (nulo en el alta) y $gerentes. --}}
<x-campo nombre="nombre" etiqueta="Nombre" :valor="$proyecto?->nombre" maxlength="120" requerido />
<x-campo nombre="gerente_id" etiqueta="Gerente de proyecto" tipo="select" vacio="Elige un gerente" requerido
         :valor="$proyecto?->gerente_id"
         :opciones="$gerentes->mapWithKeys(fn ($gerente) => [$gerente->id => $gerente->nombre.' ('.$gerente->correo.')'])->all()"
         ayuda="Solo aparecen las personas activas con el rol Gerente de proyecto." />
