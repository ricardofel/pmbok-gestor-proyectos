<?php

/*
 * Spec 017 (FR-014): CSS, JavaScript y fuentes se sirven desde la propia aplicación,
 * así que la interfaz funciona sin internet.
 */

const DOMINIOS_EXTERNOS = '/fonts\.googleapis|fonts\.gstatic|fonts\.bunny|bunny\(|unpkg\.com|jsdelivr|esm\.run|cdnjs|cdn\.tailwindcss|https?:\/\/cdn\./i';

it('no carga nada de un CDN ni de un servicio de fuentes externo', function (string $archivo) {
    $contenido = (string) file_get_contents(dirname(__DIR__, 2).'/'.$archivo);

    expect(preg_match(DOMINIOS_EXTERNOS, $contenido))->toBe(0, "{$archivo} apunta a un servidor externo");
})->with(function () {
    $raiz = dirname(__DIR__, 2);
    $archivos = ['vite.config.js'];

    foreach (['resources/views', 'resources/css', 'resources/js'] as $carpeta) {
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$raiz}/{$carpeta}", FilesystemIterator::SKIP_DOTS));
        foreach ($iterador as $archivo) {
            $archivos[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($archivo->getPathname(), strlen($raiz) + 1));
        }
    }

    return $archivos;
});

it('empaqueta la fuente desde npm y el polyfill del diálogo solo cuando falta', function () {
    $raiz = dirname(__DIR__, 2);
    $paquete = json_decode((string) file_get_contents("{$raiz}/package.json"), true);

    expect($paquete['dependencies'] ?? [])->toHaveKeys(['@fontsource-variable/instrument-sans', 'invokers-polyfill'])
        ->and((string) file_get_contents("{$raiz}/resources/css/app.css"))->toContain("@import '@fontsource-variable/instrument-sans'")
        ->and((string) file_get_contents("{$raiz}/resources/js/app.js"))
        ->toContain("'commandForElement' in HTMLButtonElement.prototype")
        ->toContain("import('invokers-polyfill')");
});
