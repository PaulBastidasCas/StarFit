/*
 * Planes: el detalle de un beneficio solo se puede escribir (y solo se envía)
 * cuando su casilla está marcada.
 */
export function iniciarPlanBeneficios(raiz) {
    raiz.querySelectorAll('[data-beneficio]').forEach((fila) => {
        const casilla = fila.querySelector('input[type="checkbox"]');
        const detalle = fila.querySelector('[data-detalle-beneficio]');
        if (!casilla || !detalle) return;

        const actualizar = () => {
            detalle.disabled = !casilla.checked;
        };
        casilla.addEventListener('change', actualizar);
        actualizar();
    });
}
