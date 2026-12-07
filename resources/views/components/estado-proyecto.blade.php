{{-- Insignia del estado de un proyecto (App\Enums\EstadoProyecto) con su color del tema. --}}
@props(['estado'])

<x-insignia :tipo="match ($estado->value) { 'en_curso' => 'info', 'pendiente_aprobacion' => 'aviso', default => 'neutro' }">{{ $estado->etiqueta() }}</x-insignia>
