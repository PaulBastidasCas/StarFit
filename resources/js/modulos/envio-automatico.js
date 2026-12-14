/* Selectores con data-enviar-al-cambiar: envían su formulario al elegir una opción (filtros). */
export function iniciarEnvioAutomatico(raiz) {
    raiz.querySelectorAll('[data-enviar-al-cambiar]').forEach((campo) => {
        campo.addEventListener('change', () => {
            campo.form?.requestSubmit();
        });
    });
}
