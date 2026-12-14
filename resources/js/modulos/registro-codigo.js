/*
 * Registro de clientes: enviar y confirmar el código de 6 dígitos del correo.
 * Las URL vienen en data-url de cada botón (route() en la vista).
 */
import { mensajeDeError, postJson } from './http';

function mostrar(aviso, mensaje, ok) {
    aviso.textContent = mensaje;
    aviso.className = `aviso-codigo ${ok ? 'aviso-codigo-ok' : 'aviso-codigo-error'}`;
    aviso.setAttribute('role', ok ? 'status' : 'alert');
}

export function iniciarRegistroCodigo(raiz) {
    const bloque = raiz.querySelector('[data-registro-codigo]');
    if (!bloque) return;

    const aviso = bloque.querySelector('[data-aviso-codigo]');
    const botonEnviar = bloque.querySelector('[data-enviar-codigo]');
    const botonConfirmar = bloque.querySelector('[data-confirmar-codigo]');
    const campoCodigo = bloque.querySelector('[data-campo-codigo]');
    const campo = (id) => raiz.getElementById(id)?.value.trim() ?? '';

    botonEnviar?.addEventListener('click', async () => {
        const email = campo('email');
        const nombres = campo('nombres');
        if (!nombres || !email) {
            mostrar(aviso, 'Ingresa primero tus nombres y correo electrónico.', false);
            return;
        }

        const textoOriginal = botonEnviar.textContent;
        botonEnviar.disabled = true;
        botonEnviar.textContent = 'Enviando...';
        try {
            const { ok, status, datos } = await postJson(botonEnviar.dataset.url, { email, nombres });
            if (ok) {
                botonEnviar.textContent = 'Reenviar código';
                mostrar(aviso, `✓ ${datos.message}`, true);
                campoCodigo?.focus();
            } else {
                botonEnviar.textContent = textoOriginal;
                mostrar(aviso, mensajeDeError(datos, 'No se pudo enviar el código.', status), false);
            }
        } catch {
            botonEnviar.textContent = textoOriginal;
            mostrar(aviso, 'Error de conexión al enviar el código.', false);
        } finally {
            botonEnviar.disabled = false;
        }
    });

    botonConfirmar?.addEventListener('click', async () => {
        const email = campo('email');
        const codigo = campoCodigo?.value.trim() ?? '';
        if (!email || !/^\d{6}$/.test(codigo)) {
            mostrar(aviso, 'Ingresa el correo y el código de 6 dígitos.', false);
            return;
        }

        const textoOriginal = botonConfirmar.textContent;
        botonConfirmar.disabled = true;
        botonConfirmar.textContent = 'Verificando...';
        try {
            const { ok, status, datos } = await postJson(botonConfirmar.dataset.url, { email, codigo });
            if (ok) {
                botonConfirmar.textContent = '✓ Verificado';
                mostrar(aviso, `✓ ${datos.message}`, true);
            } else {
                botonConfirmar.textContent = textoOriginal;
                mostrar(aviso, mensajeDeError(datos, 'Código inválido o expirado.', status), false);
            }
        } catch {
            botonConfirmar.textContent = textoOriginal;
            mostrar(aviso, 'Error de conexión al verificar el código.', false);
        } finally {
            botonConfirmar.disabled = false;
        }
    });

    // Solo dígitos en el código.
    campoCodigo?.addEventListener('input', () => {
        campoCodigo.value = campoCodigo.value.replace(/\D/g, '').slice(0, 6);
    });
}
