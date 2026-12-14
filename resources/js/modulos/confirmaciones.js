/*
 * Formularios con data-confirmar="Mensaje": piden confirmación antes de enviarse
 * (eliminar rutina, quitar imagen, cancelar membresía, cerrar turno…).
 */
export function iniciarConfirmaciones(raiz) {
    raiz.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
        formulario.addEventListener('submit', (evento) => {
            if (!window.confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });
}
