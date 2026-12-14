/*
 * Punto de venta: total en vivo y cantidad máxima según el stock del producto.
 * Cada <option> lleva data-precio y data-stock; el total es solo informativo,
 * la base recalcula precios y stock al registrar la venta.
 */
// Mismo formato que number_format() en las vistas: $1,234.50
const formatoUsd = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

export function iniciarVenta(raiz) {
    const formulario = raiz.querySelector('[data-venta]');
    if (!formulario) return;

    const total = formulario.querySelector('[data-venta-total]');

    const recalcular = () => {
        let suma = 0;
        formulario.querySelectorAll('[data-fila]').forEach((fila) => {
            const producto = fila.querySelector('select[name$="[producto_id]"]');
            const cantidad = fila.querySelector('input[name$="[cantidad]"]');
            const opcion = producto?.selectedOptions[0];
            if (!opcion || !opcion.value || !cantidad) return;

            const stock = Number(opcion.dataset.stock || 0);
            if (stock > 0) {
                cantidad.max = String(Math.min(stock, 999));
            }
            suma += Number(opcion.dataset.precio || 0) * Number(cantidad.value || 0);
        });
        if (total) total.textContent = formatoUsd.format(suma);
    };

    formulario.addEventListener('change', recalcular);
    formulario.addEventListener('input', recalcular);
    formulario.addEventListener('filas:cambio', recalcular);
    recalcular();
}
