<?php

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/*
 * Spec 017, historia 1: estructura común de página (FR-001, FR-003 a FR-005, FR-015).
 */

it('pinta la cabecera, el salto al contenido, el título y el contenido principal en español', function () {
    $html = renderizar('<x-layout titulo="Portafolio">Hola</x-layout>');

    expect($html)
        ->toContain('<html lang="es"')
        ->toContain('<title>Portafolio · '.e(config('app.name')).'</title>')
        ->toContain('href="#contenido"')
        ->toContain('Saltar al contenido')
        ->toContain('<header')
        ->toContain(e(config('app.name')))
        ->toContain('<main id="contenido"')
        ->toContain('<h1')
        ->toContain('Hola');
});

it('carga el CSS y el JS de la propia aplicación con Vite', function () {
    $html = renderizar('<x-layout titulo="X">Y</x-layout>');

    expect($html)
        ->toContain('resources/css/app.css')
        ->toContain('resources/js/app.js');
});

it('no falla si los recursos no están compilados: la página se muestra sin estilos', function () {
    Vite::useHotFile(base_path('tests/fixtures/no-existe.hot'));
    Vite::useBuildDirectory('build-que-no-existe');

    $html = renderizar('<x-layout titulo="Sin compilar">Contenido</x-layout>');

    expect($html)->toContain('Contenido')->not->toContain('resources/css/app.css');
});

it('pinta las migas con enlaces a los niveles anteriores y la última como página actual', function () {
    $html = renderizar(
        '<x-layout titulo="Acta" :migas="$migas">X</x-layout>',
        ['migas' => [
            ['texto' => 'Portafolio', 'url' => '/proyectos'],
            ['texto' => 'Proyecto Alfa', 'url' => '/proyectos/1'],
            ['texto' => 'Acta de constitución'],
        ]],
    );

    expect($html)
        ->toContain('aria-label="Migas de pan"')
        ->toContain('href="/proyectos"')
        ->toContain('href="/proyectos/1"')
        ->toMatch('/<span[^>]*aria-current="page"[^>]*>\s*Acta de constitución/');
});

it('no pinta migas si la página no las tiene', function () {
    expect(renderizar('<x-layout titulo="X">Y</x-layout>'))->not->toContain('Migas de pan');
});

it('pinta las acciones de la cabecera de la página', function () {
    // Tras </x-slot> va un espacio o un salto de línea: «@endslotY» no sería una directiva de Blade.
    $html = renderizar('<x-layout titulo="X"><x-slot:acciones><a href="/nuevo">Nuevo</a></x-slot:acciones> Y</x-layout>');

    expect($html)->toContain('href="/nuevo"');
});

it('muestra en la zona de mensajes los mensajes flash de la acción anterior', function (string $clave, string $rol) {
    session()->flash($clave, "Mensaje de {$clave}");
    app('request')->setLaravelSession(session()->driver());

    $html = renderizar('<x-layout titulo="X">Y</x-layout>');

    expect($html)
        ->toContain("Mensaje de {$clave}")
        ->toMatch('/role="'.$rol.'"[^>]*>(?:(?!<\/div>).)*Mensaje de '.$clave.'/s');
})->with([
    'éxito' => ['exito', 'status'],
    'información' => ['info', 'status'],
    'aviso' => ['aviso', 'status'],
    'error' => ['error', 'alert'],
]);

it('avisa de que hay campos con errores cuando la validación falla', function () {
    $errores = (new ViewErrorBag)->put('default', new MessageBag(['nombre' => 'El nombre es obligatorio.']));
    view()->share('errors', $errores);

    $html = renderizar('<x-layout titulo="X">Y</x-layout>');

    expect($html)->toContain('Revisa los campos marcados');
});

it('no muestra navegación ni usuario sin sesión', function () {
    $html = renderizar('<x-layout titulo="X">Y</x-layout>');

    expect($html)->not->toContain('Cerrar sesión')->not->toContain('aria-label="Principal"');
});
