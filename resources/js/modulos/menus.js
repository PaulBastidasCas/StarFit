/*
 * Menús que se abren y cierran:
 *  - data-accion="menu-lateral": barra lateral del panel en móvil (y su fondo oscuro).
 *  - data-alternar="#id": muestra u oculta el elemento indicado (menú público en móvil).
 */
export function iniciarMenus(raiz) {
    const lateral = raiz.getElementById('sidebar-principal');
    const fondo = raiz.getElementById('sidebar-backdrop');

    raiz.querySelectorAll('[data-accion="menu-lateral"]').forEach((boton) => {
        boton.addEventListener('click', () => {
            if (!lateral) return;
            const abierto = lateral.classList.toggle('-translate-x-full') === false;
            fondo?.classList.toggle('hidden', !abierto);
            raiz.querySelectorAll('[data-accion="menu-lateral"][aria-expanded]').forEach((b) => {
                b.setAttribute('aria-expanded', String(abierto));
            });
        });
    });

    raiz.querySelectorAll('[data-alternar]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const objetivo = raiz.querySelector(boton.dataset.alternar);
            if (!objetivo) return;
            const visible = objetivo.classList.toggle('hidden') === false;
            boton.setAttribute('aria-expanded', String(visible));
        });
    });
}
