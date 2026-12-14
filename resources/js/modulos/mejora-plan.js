/*
 * Mejora de plan: al elegir el plan nuevo se pide la cotización a la base
 * (GET …/cotizar-mejora) y se muestra el crédito y el monto a cobrar antes de aplicar.
 */
import { getJson, mensajeDeError } from './http';

// Mismo formato que number_format() en las vistas: $1,234.50
const formatoUsd = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
const formatoFecha = (iso) => (iso ? iso.split('-').reverse().join('/') : '—');

export function iniciarMejoraPlan(raiz) {
    const selector = raiz.querySelector('select[data-cotizar-url]');
    if (!selector) return;

    const caja = raiz.querySelector('[data-cotizacion]');
    const valor = (nombre) => caja?.querySelector(`[data-cotizacion-${nombre}]`);

    const pintar = (datos) => {
        valor('credito').textContent = formatoUsd.format(Number(datos.credito || 0));
        valor('monto').textContent = formatoUsd.format(Number(datos.monto_a_pagar || 0));
        valor('vigencia').textContent = `${formatoFecha(datos.nueva_fecha_inicio)} al ${formatoFecha(datos.nueva_fecha_fin)}`;
        valor('error').textContent = '';
        caja.classList.remove('hidden');
    };

    const cotizar = async () => {
        if (!caja) return;
        if (!selector.value) {
            caja.classList.add('hidden');
            return;
        }
        const url = new URL(selector.dataset.cotizarUrl, window.location.origin);
        url.searchParams.set('plan_nuevo_id', selector.value);
        try {
            const { ok, status, datos } = await getJson(url.toString());
            if (ok) {
                pintar(datos);
            } else {
                caja.classList.remove('hidden');
                ['credito', 'monto', 'vigencia'].forEach((n) => (valor(n).textContent = '—'));
                valor('error').textContent = mensajeDeError(datos, 'No se pudo calcular la mejora.', status);
            }
        } catch {
            caja.classList.remove('hidden');
            valor('error').textContent = 'Error de conexión al calcular la mejora.';
        }
    };

    selector.addEventListener('change', cotizar);
    if (selector.value) cotizar();
}
