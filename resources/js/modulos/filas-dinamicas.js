/*
 * Listas de filas que el usuario agrega y quita (ejercicios de una rutina,
 * productos de una venta).
 *
 *   <div data-filas data-plantilla="#tpl" data-siguiente="3" data-minimo="1">…filas…</div>
 *   <button data-agregar-fila="#id-del-contenedor">
 *   dentro de cada fila: <button data-quitar-fila>
 *
 * La plantilla usa __I__ donde va el índice: detalles[__I__][ejercicio].
 */
export function iniciarFilasDinamicas(raiz) {
    raiz.querySelectorAll('[data-filas]').forEach((contenedor) => {
        const plantilla = raiz.querySelector(contenedor.dataset.plantilla);
        if (!plantilla) return;

        let siguiente = Number(contenedor.dataset.siguiente || contenedor.children.length);
        const minimo = Number(contenedor.dataset.minimo || 1);

        const agregar = () => {
            const html = plantilla.innerHTML.replaceAll('__I__', String(siguiente++));
            contenedor.insertAdjacentHTML('beforeend', html);
            const fila = contenedor.lastElementChild;
            fila?.querySelector('input, select')?.focus();
            contenedor.dispatchEvent(new CustomEvent('filas:cambio', { bubbles: true }));
        };

        raiz.querySelectorAll(`[data-agregar-fila="#${contenedor.id}"]`).forEach((boton) => {
            boton.addEventListener('click', agregar);
        });

        contenedor.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-quitar-fila]');
            if (!boton) return;
            if (contenedor.children.length <= minimo) {
                // Se limpia en vez de quitar: la base exige al menos una fila.
                boton.closest('[data-fila]')?.querySelectorAll('input[type="text"]').forEach((c) => (c.value = ''));
                return;
            }
            boton.closest('[data-fila]')?.remove();
            contenedor.dispatchEvent(new CustomEvent('filas:cambio', { bubbles: true }));
        });
    });
}
