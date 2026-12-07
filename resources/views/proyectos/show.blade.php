@extends('layouts.app')

@section('titulo', $proyecto->nombre)

@section('contenido')
    <div class="tarjeta">
        <h1>{{ $proyecto->nombre }}</h1>

        <dl>
            <dt>Gerente de proyecto</dt>
            <dd>{{ $gerente?->nombre ?? 'Sin asignar' }}</dd>
        </dl>
    </div>
@endsection
