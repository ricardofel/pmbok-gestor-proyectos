{{--
    Distribución como barras en HTML y CSS, con la cifra en texto (spec 005, research R5) y la tabla de la base visual (spec 017).
    Recibe $columna, $titulo (opcional) y $filas: list<array{etiqueta: string, valor: int, semaforo?: Semaforo}>.
--}}
@php($maximo = max([1, ...array_column($filas, 'valor')]))
<x-tabla :titulo="$titulo ?? $columna" :columnas="[$columna, 'Proyectos']">
    @foreach ($filas as $fila)
        <tr>
            <th scope="row">{{ $fila['etiqueta'] }}</th>
            <td>
                <span class="barra" aria-hidden="true"><span @isset($fila['semaforo']) class="barra--{{ $fila['semaforo']->value }}" @endisset style="width: {{ intdiv(100 * $fila['valor'], $maximo) }}%"></span></span>
                {{ $fila['valor'] }}
            </td>
        </tr>
    @endforeach
</x-tabla>
