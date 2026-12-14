/*
 * Punto de entrada de JavaScript (Vite). Cada módulo se activa solo si su
 * pantalla tiene los atributos data-* que espera, así que un mismo archivo
 * sirve a todas las vistas sin <script> ni onclick dentro del HTML.
 */
import { iniciarMenus } from './modulos/menus';
import { iniciarAlertas } from './modulos/alertas';
import { iniciarConfirmaciones } from './modulos/confirmaciones';
import { iniciarEnvioAutomatico } from './modulos/envio-automatico';
import { iniciarReferenciaPago } from './modulos/referencia-pago';
import { iniciarFilasDinamicas } from './modulos/filas-dinamicas';
import { iniciarVenta } from './modulos/venta';
import { iniciarRegistroCodigo } from './modulos/registro-codigo';
import { iniciarUsuarioCliente } from './modulos/usuario-cliente';
import { iniciarPlanBeneficios } from './modulos/plan-beneficios';
import { iniciarMejoraPlan } from './modulos/mejora-plan';
import { iniciarImagenRespaldo } from './modulos/imagen-respaldo';

const modulos = [
    iniciarMenus,
    iniciarAlertas,
    iniciarConfirmaciones,
    iniciarEnvioAutomatico,
    iniciarReferenciaPago,
    iniciarFilasDinamicas,
    iniciarVenta,
    iniciarRegistroCodigo,
    iniciarUsuarioCliente,
    iniciarPlanBeneficios,
    iniciarMejoraPlan,
    iniciarImagenRespaldo,
];

function iniciar() {
    for (const modulo of modulos) {
        try {
            modulo(document);
        } catch (error) {
            // Un módulo con error no debe dejar sin funcionar al resto de la pantalla.
            console.error(`[StarFit] ${modulo.name}:`, error);
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
} else {
    iniciar();
}
