// Diálogos de confirmación con comandos declarativos (command="show-modal", spec 017).
// El polyfill se carga solo en navegadores sin soporte nativo; Vite lo empaqueta con la app,
// así que tampoco depende de internet.
if (!('commandForElement' in HTMLButtonElement.prototype)) {
    import('invokers-polyfill');
}
