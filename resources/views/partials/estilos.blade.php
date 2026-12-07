{{-- Estilo mínimo propio hasta que la spec 017 traiga el layout, el tema y los componentes. --}}
<style>
    :root {
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        line-height: 1.5;
        color: #1f2937;
        background: #f3f4f6;
    }
    body { margin: 0; }
    a { color: #1d4ed8; }
    h1 { font-size: 1.5rem; margin: 0 0 1rem; }
    .saltar { position: absolute; left: -999px; }
    .saltar:focus { left: 1rem; top: 1rem; background: #fff; padding: 0.5rem; z-index: 1; }
    .cabecera { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 2rem; padding: 0.75rem 1.5rem; background: #fff; border-bottom: 1px solid #d1d5db; }
    .marca { font-weight: 700; color: inherit; text-decoration: none; }
    .cabecera nav ul { display: flex; gap: 1rem; list-style: none; margin: 0; padding: 0; }
    .cabecera nav a[aria-current="page"] { font-weight: 700; }
    .sesion { margin-left: auto; display: flex; align-items: center; gap: 0.75rem; }
    .contenido { width: min(64rem, 100% - 2rem); margin: 1.5rem auto; }
    .tarjeta { background: #fff; border: 1px solid #d1d5db; border-radius: 0.75rem; padding: 1.5rem 2rem; }
    .acceso { min-height: 100vh; display: grid; place-items: center; }
    .acceso .tarjeta { width: min(26rem, 100% - 2rem); }
    .campo { display: grid; gap: 0.25rem; margin-bottom: 1rem; }
    label { font-weight: 600; }
    input, select { font: inherit; padding: 0.5rem 0.75rem; border: 1px solid #9ca3af; border-radius: 0.375rem; }
    input[aria-invalid="true"], select[aria-invalid="true"] { border-color: #b91c1c; }
    .error { margin: 0; color: #b91c1c; font-size: 0.875rem; }
    .ayuda { margin: 0; color: #4b5563; font-size: 0.875rem; }
    .boton { font: inherit; font-weight: 600; padding: 0.5rem 1rem; border-radius: 0.375rem; border: 1px solid #1d4ed8; background: #1d4ed8; color: #fff; cursor: pointer; text-decoration: none; display: inline-block; }
    .boton--secundario { background: #fff; color: #1d4ed8; }
    .boton--peligro { background: #b91c1c; border-color: #b91c1c; }
    :focus-visible { outline: 3px solid #f59e0b; outline-offset: 2px; }
    .aviso { padding: 0.75rem 1rem; border-radius: 0.5rem; background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; }
    .acciones { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; }
    table { width: 100%; border-collapse: collapse; background: #fff; }
    th, td { text-align: left; padding: 0.5rem 0.75rem; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    th { background: #f9fafb; }
    .filtros { display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; margin-bottom: 1rem; }
    .filtros .campo { margin: 0; }
    .paginacion { display: flex; gap: 1rem; align-items: center; margin-top: 1rem; }
    .inactivo { color: #6b7280; }
    .semaforo { font-weight: 600; white-space: nowrap; }
    .semaforo--verde { color: #166534; }
    .semaforo--amarillo { color: #854d0e; }
    .semaforo--rojo { color: #991b1b; }
    .barra { display: inline-block; width: 10rem; max-width: 50%; height: 0.75rem; margin-right: 0.5rem; vertical-align: middle; background: #e5e7eb; border-radius: 999px; overflow: hidden; }
    .barra > span { display: block; height: 100%; background: #2563eb; }
    .barra > .barra--verde { background: #16a34a; }
    .barra > .barra--amarillo { background: #ca8a04; }
    .barra > .barra--rojo { background: #dc2626; }
    .cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 1rem; margin: 0 0 1.5rem; }
    .cifras div { background: #fff; border: 1px solid #d1d5db; border-radius: 0.75rem; padding: 1rem; }
    .cifras dt { color: #4b5563; }
    .cifras dd { margin: 0; font-size: 1.75rem; font-weight: 700; }
    .rejilla { display: grid; grid-template-columns: repeat(auto-fit, minmax(22rem, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
</style>
