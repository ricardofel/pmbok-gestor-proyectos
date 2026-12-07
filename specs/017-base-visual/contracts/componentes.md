# Contrato: layout y componentes Blade

Interfaz pública de la base visual para las specs 002 a 009 y 018. Todos los componentes están en `resources/views/components/` y se usan con `<x-nombre>`. Los atributos extra (`class`, `id`, `data-*`, `command`, …) pasan al elemento principal.

## Layout

```blade
<x-layout titulo="Portafolio" :migas="[['texto' => 'Portafolio', 'url' => route('proyectos.index')], ['texto' => $proyecto->nombre]]">
    <x-slot:acciones>
        <x-boton :href="route('proyectos.create')">Nuevo proyecto</x-boton>
    </x-slot:acciones>

    …contenido…
</x-layout>
```

| Prop / slot | Tipo | Para qué |
|---|---|---|
| `titulo` | string | `<title>` y `<h1>` de la página |
| `migas` | `array<array{texto: string, url?: string}>` | Migas; la última (sin `url`) es la actual. Opcional |
| `acciones` (slot) | HTML | Botones a la derecha del título. Opcional |
| `sinTitulo` | bool | No pinta el `<h1>` (la página pone el suyo, p. ej. el inicio de sesión) |

El layout pinta: enlace «Saltar al contenido», cabecera (nombre de la app; con sesión, `x-navegacion`, nombre del usuario y «Cerrar sesión» → `POST /logout`), migas, zona de mensajes (`x-mensajes-flash`) y `<main id="contenido">`.

## Mensajes flash (zona de mensajes)

Desde un controlador: `return redirect()->route('…')->with('exito', 'Proyecto creado.');` Claves: `exito`, `error`, `aviso`, `info`. Si hay errores de validación, la zona añade «Revisa los campos marcados.».

## Componentes

| Componente | Props | Notas |
|---|---|---|
| `x-boton` | `variante` = `primario` (defecto) \| `secundario` \| `peligro` \| `enlace`; `tipo` = `button` (defecto) \| `submit`; `href` (si se da, pinta `<a>`) | Slot: texto |
| `x-campo` | `nombre`, `etiqueta`, `tipo` = `text` \| `email` \| `password` \| `number` \| `date` \| `textarea` \| `select`; `valor`; `opciones` (`[valor => texto]`, para `select`); `requerido`; `ayuda`; `error` (fuerza un error; por defecto `$errors->first($nombre)`) | `old()` conserva el valor; `aria-invalid` y `aria-describedby` automáticos. Atributos extra (`autocomplete`, `min`, …) pasan al control |
| `x-tabla` | `titulo` (caption); `columnas` (`string[]`) | Slot: filas `<tr><td>…</td></tr>`. Se desplaza en horizontal si no cabe |
| `x-tarjeta` | `titulo` (opcional) | Slots: contenido y `pie` (opcional) |
| `x-insignia` | `tipo` = `neutro` (defecto) \| `info` \| `exito` \| `aviso` \| `peligro` | Slot: texto. Para estados (`Aprobada`, `Pendiente`, …) |
| `x-semaforo` | `estado` = `verde` \| `amarillo` \| `rojo`; `etiqueta` (opcional) | Punto de color + texto (por defecto «En meta», «En riesgo», «Fuera de meta»); el estado nunca depende solo del color |
| `x-mensaje` | `tipo` = `exito` \| `error` \| `aviso` \| `info` | Slot: texto. `role="alert"` para `error`, `role="status"` para el resto |
| `x-estado-vacio` | `titulo`; `descripcion` (opcional) | Slot: la siguiente acción (normalmente un `x-boton`) |
| `x-dialogo-confirmacion` | `id`; `titulo`; `accion` (URL); `metodo` = `POST` (defecto) \| `PUT` \| `PATCH` \| `DELETE` \| `GET`; `textoConfirmar` = `Confirmar`; `variante` = `peligro` (defecto) \| `primario` | Slot: explicación. Se abre con `<x-boton command="show-modal" commandfor="{id}">…</x-boton>` |

## Diálogo de confirmación: ejemplo

```blade
<x-boton variante="peligro" command="show-modal" commandfor="archivar-{{ $proyecto->id }}">Archivar</x-boton>

<x-dialogo-confirmacion id="archivar-{{ $proyecto->id }}" titulo="¿Archivar el proyecto?"
    :accion="route('proyectos.archivar', $proyecto)" metodo="PATCH" texto-confirmar="Archivar">
    El proyecto dejará de aparecer en el portafolio activo.
</x-dialogo-confirmacion>
```

## Navegación por rol

`App\View\Components\Navegacion::OPCIONES` define las opciones (`texto`, `ruta`, `roles`). Una opción con `roles` vacío es para todos. Solo se muestra si la ruta existe. Para añadir una pantalla al menú, añade su fila en esa constante.

## Páginas de error

`resources/views/errors/{403,404,500}.blade.php`. Un `abort(403)` desde una Policy muestra la 403 del tema sin hacer nada más. Para otro código, crea `errors/{código}.blade.php` con `<x-pagina-error codigo="…" titulo="…">explicación</x-pagina-error>`.

## Colores

Solo los del tema (`resources/css/tema.css`): `marca`, `neutro`, `exito`, `aviso`, `peligro`, `info` (50 a 900), `blanco` y `negro`. Nada de `bg-[#...]` ni colores escritos a mano: la prueba `tests/Unit/TemaTest.php` lo impide.
