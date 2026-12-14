/* Botón «✕» de los mensajes de éxito, error y aviso. */
export function iniciarAlertas(raiz) {
    raiz.querySelectorAll('[data-cerrar-alerta]').forEach((boton) => {
        boton.addEventListener('click', () => {
            boton.closest('[role="alert"]')?.remove();
        });
    });
}
