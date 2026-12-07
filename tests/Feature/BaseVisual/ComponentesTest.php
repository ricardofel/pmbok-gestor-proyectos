<?php

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/*
 * Spec 017, historia 2: componentes reutilizables (FR-007 a FR-009).
 */

function compartirErrores(array $errores): void
{
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag($errores)));
}

describe('botón', function () {
    it('es un botón primario de tipo button por defecto', function () {
        $html = (string) $this->blade('<x-boton>Guardar</x-boton>');

        expect($html)->toMatch('/<button[^>]*type="button"/')->toContain('bg-marca-600')->toContain('Guardar');
    });

    it('envía el formulario con tipo submit y admite las variantes', function (string $variante, string $clase) {
        $html = (string) $this->blade('<x-boton tipo="submit" :variante="$v">Ir</x-boton>', ['v' => $variante]);

        expect($html)->toContain('type="submit"')->toContain($clase);
    })->with([
        'secundario' => ['secundario', 'bg-blanco'],
        'peligro' => ['peligro', 'bg-peligro-600'],
        'enlace' => ['enlace', 'underline'],
    ]);

    it('es un enlace si recibe href y pasa los atributos extra', function () {
        $html = (string) $this->blade('<x-boton href="/proyectos/nuevo" data-prueba="si">Nuevo</x-boton>');

        expect($html)->toMatch('/<a[^>]*href="\/proyectos\/nuevo"/')->toContain('data-prueba="si"')->not->toContain('<button');
    });
});

describe('campo', function () {
    it('asocia la etiqueta, marca el obligatorio y enlaza la ayuda', function () {
        $html = (string) $this->blade('<x-campo nombre="nombre" etiqueta="Nombre del proyecto" requerido ayuda="Entre 3 y 120 caracteres." />');

        expect($html)
            ->toMatch('/<label[^>]*for="campo-nombre"/')
            ->toContain('Nombre del proyecto')
            ->toContain('(obligatorio)')
            ->toMatch('/<input[^>]*id="campo-nombre"[^>]*name="nombre"/')
            ->toContain('required')
            ->toContain('aria-describedby="campo-nombre-ayuda"')
            ->toContain('Entre 3 y 120 caracteres.')
            ->not->toContain('aria-invalid');
    });

    it('muestra el error de validación junto al campo, lo marca inválido y lo asocia', function () {
        compartirErrores(['nombre' => 'El nombre es obligatorio.']);

        $html = (string) $this->blade('<x-campo nombre="nombre" etiqueta="Nombre" ayuda="Ayuda" />');

        expect($html)
            ->toContain('aria-invalid="true"')
            ->toContain('aria-describedby="campo-nombre-ayuda campo-nombre-error"')
            ->toMatch('/id="campo-nombre-error"[^>]*>.*El nombre es obligatorio\./s')
            ->toContain('border-peligro-600');
    });

    it('admite un error explícito', function () {
        $html = (string) $this->blade('<x-campo nombre="correo" etiqueta="Correo" tipo="email" error="El correo no es válido." />');

        expect($html)->toContain('type="email"')->toContain('El correo no es válido.')->toContain('aria-invalid="true"');
    });

    it('conserva el valor enviado', function () {
        session()->flashInput(['titulo' => 'Valor anterior']);
        $this->app['request']->setLaravelSession(session()->driver());

        $html = (string) $this->blade('<x-campo nombre="titulo" etiqueta="Título" valor="Por defecto" />');

        expect($html)->toContain('value="Valor anterior"');
    });

    it('pinta un área de texto y un selector con sus opciones', function () {
        $html = (string) $this->blade(
            '<x-campo nombre="descripcion" etiqueta="Descripción" tipo="textarea" valor="Texto" />'
            .'<x-campo nombre="fase" etiqueta="Fase" tipo="select" :opciones="$opciones" valor="planificacion" />',
            ['opciones' => ['inicio' => 'Inicio', 'planificacion' => 'Planificación']],
        );

        expect($html)
            ->toMatch('/<textarea[^>]*name="descripcion"[^>]*>Texto<\/textarea>/')
            ->toMatch('/<select[^>]*name="fase"/')
            ->toMatch('/<option value="planificacion"\s+selected/')
            ->toContain('>Inicio</option>');
    });
});

it('pinta una tabla con título, cabeceras y filas', function () {
    $html = (string) $this->blade(
        '<x-tabla titulo="Riesgos" :columnas="[\'Riesgo\', \'Severidad\']"><tr><td>Retraso</td><td>Alta</td></tr></x-tabla>',
    );

    expect($html)
        ->toContain('<table')
        ->toMatch('/<caption[^>]*>\s*Riesgos/')
        ->toMatch('/<th[^>]*scope="col"[^>]*>\s*Riesgo/')
        ->toContain('<td>Retraso</td>');
});

it('pinta una tarjeta con título, contenido y pie', function () {
    $html = (string) $this->blade('<x-tarjeta titulo="Resumen">Cuerpo<x-slot:pie>Pie</x-slot:pie></x-tarjeta>');

    expect($html)->toMatch('/<h2[^>]*>\s*Resumen/')->toContain('Cuerpo')->toContain('Pie');
});

it('pinta las insignias de estado con los colores del tema', function (string $tipo) {
    $html = (string) $this->blade('<x-insignia :tipo="$t">Aprobada</x-insignia>', ['t' => $tipo]);

    expect($html)->toContain("bg-{$tipo}-100")->toContain('Aprobada');
})->with(['neutro', 'info', 'exito', 'aviso', 'peligro']);

it('pinta el semáforo con color y texto, nunca solo con color', function (string $estado, string $color, string $texto) {
    $html = (string) $this->blade('<x-semaforo :estado="$e" />', ['e' => $estado]);

    expect($html)->toContain("bg-{$color}-600")->toContain($texto);
})->with([
    'verde' => ['verde', 'exito', 'En meta'],
    'amarillo' => ['amarillo', 'aviso', 'En riesgo'],
    'rojo' => ['rojo', 'peligro', 'Fuera de meta'],
]);

it('permite cambiar el texto del semáforo', function () {
    expect((string) $this->blade('<x-semaforo estado="verde" etiqueta="CPI 1,05" />'))->toContain('CPI 1,05');
});

it('pinta el estado vacío con la siguiente acción', function () {
    $html = (string) $this->blade('<x-estado-vacio titulo="Aún no hay riesgos" descripcion="Registra el primero.">'
        .'<x-boton href="/riesgos/nuevo">Registrar riesgo</x-boton></x-estado-vacio>');

    expect($html)->toContain('Aún no hay riesgos')->toContain('Registra el primero.')->toContain('href="/riesgos/nuevo"');
});

it('pinta el mensaje con el rol adecuado para los lectores de pantalla', function (string $tipo, string $rol) {
    $html = (string) $this->blade('<x-mensaje :tipo="$t">Hecho</x-mensaje>', ['t' => $tipo]);

    expect($html)->toContain("role=\"{$rol}\"")->toContain('Hecho');
})->with([
    ['exito', 'status'],
    ['info', 'status'],
    ['aviso', 'status'],
    ['error', 'alert'],
]);

describe('diálogo de confirmación', function () {
    it('es un dialog nativo con nombre, foco en Cancelar y la acción con CSRF y método', function () {
        $html = (string) $this->blade(
            '<x-dialogo-confirmacion id="archivar" titulo="¿Archivar el proyecto?" accion="/proyectos/1/archivar" metodo="DELETE" texto-confirmar="Archivar">'
            .'Dejará de verse en el portafolio.</x-dialogo-confirmacion>',
        );

        expect($html)
            ->toMatch('/<dialog[^>]*id="archivar"[^>]*aria-labelledby="archivar-titulo"/')
            ->toMatch('/<h1[^>]*id="archivar-titulo"[^>]*>\s*¿Archivar el proyecto\?/')
            ->toContain('Dejará de verse en el portafolio.')
            ->toMatch('/<form[^>]*method="POST"[^>]*action="\/proyectos\/1\/archivar"/')
            ->toContain('name="_token"')
            ->toContain('name="_method" value="DELETE"')
            ->toMatch('/<button[^>]*type="button"[^>]*commandfor="archivar"[^>]*command="close"[^>]*autofocus[^>]*>\s*Cancelar/')
            ->toMatch('/<button[^>]*type="submit"[^>]*>\s*Archivar/')
            ->not->toContain('role="dialog"')
            ->not->toContain('aria-modal');
    });

    it('envía por GET sin token cuando la acción es una consulta', function () {
        $html = (string) $this->blade('<x-dialogo-confirmacion id="d" titulo="T" accion="/x" metodo="GET">M</x-dialogo-confirmacion>');

        expect($html)->toMatch('/<form[^>]*method="GET"/')->not->toContain('name="_token"');
    });

    it('se abre desde un botón con comandos declarativos', function () {
        $html = (string) $this->blade('<x-boton variante="peligro" command="show-modal" commandfor="archivar">Archivar</x-boton>');

        expect($html)->toContain('command="show-modal"')->toContain('commandfor="archivar"');
    });
});
