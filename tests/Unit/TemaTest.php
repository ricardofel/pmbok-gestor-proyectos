<?php

/*
 * Spec 017 (FR-006, FR-013): las vistas y las hojas de estilo solo usan los colores del tema,
 * definidos en un único archivo (resources/css/tema.css).
 */

const ARCHIVO_TEMA = 'resources/css/tema.css';

/**
 * @return list<string> rutas relativas a la raíz del repositorio
 */
function archivosDeInterfaz(): array
{
    $raiz = dirname(__DIR__, 2);
    $archivos = [];

    foreach (['resources/views', 'resources/css', 'resources/js'] as $carpeta) {
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$raiz}/{$carpeta}", FilesystemIterator::SKIP_DOTS));

        foreach ($iterador as $archivo) {
            if (preg_match('/\.(php|css|js)$/', $archivo->getFilename())) {
                $archivos[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($archivo->getPathname(), strlen($raiz) + 1));
            }
        }
    }

    sort($archivos);

    return $archivos;
}

function contenidoDe(string $ruta): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/'.$ruta);
}

it('define el tema en un solo archivo, con la paleta por defecto de Tailwind desactivada', function () {
    $tema = contenidoDe(ARCHIVO_TEMA);

    expect($tema)
        ->toContain('@theme')
        ->toContain('--color-*: initial;')
        ->toContain('--color-marca-600')
        ->toContain('--color-neutro-900')
        ->toContain('--color-exito-600')
        ->toContain('--color-aviso-600')
        ->toContain('--color-peligro-600')
        ->toContain('--color-info-600')
        ->toContain('--font-sans');

    expect(contenidoDe('resources/css/app.css'))->toContain("@import './tema.css'");
});

it('no usa valores arbitrarios de color de Tailwind en ninguna vista ni hoja de estilo', function (string $archivo) {
    // bg-[#fff], text-[rgb(...)], border-[color:var(--x)], fill-[oklch(...)] …
    $patron = '/\[(?:#|rgba?\(|hsla?\(|oklch\(|oklab\(|color:)/i';

    expect(preg_match($patron, contenidoDe($archivo)))->toBe(0, "{$archivo} usa un color arbitrario");
})->with(fn () => archivosDeInterfaz());

it('no escribe colores a mano fuera del archivo del tema', function (string $archivo) {
    if ($archivo === ARCHIVO_TEMA) {
        expect(true)->toBeTrue();

        return;
    }

    // Hexadecimales (#abc, #aabbcc, #aabbccdd) y funciones de color.
    $patron = '/(?<![&\w])#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|oklch|oklab)\(/i';

    expect(preg_match($patron, contenidoDe($archivo)))->toBe(0, "{$archivo} escribe un color fuera del tema");
})->with(fn () => archivosDeInterfaz());
