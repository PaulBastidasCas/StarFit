/*
 * Peticiones JSON al propio backend con el token CSRF de la página.
 * Devuelve { ok, status, datos } y nunca lanza por un error HTTP; solo lanza
 * si no hay conexión, para que cada pantalla muestre su propio mensaje.
 */
function tokenCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function pedir(url, opciones) {
    const respuesta = await fetch(url, {
        credentials: 'same-origin',
        ...opciones,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': tokenCsrf(),
            ...(opciones.headers ?? {}),
        },
    });

    let datos = {};
    try {
        datos = await respuesta.json();
    } catch {
        datos = {};
    }

    return { ok: respuesta.ok, status: respuesta.status, datos };
}

export function postJson(url, cuerpo) {
    return pedir(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(cuerpo),
    });
}

export function getJson(url) {
    return pedir(url, { method: 'GET' });
}

/** Primer mensaje legible de una respuesta de error de Laravel (422, 429, 419…). */
export function mensajeDeError(datos, porDefecto, status = 0) {
    // Laravel responde estos dos casos en inglés; se traducen aquí.
    if (status === 429) {
        return 'Demasiados intentos. Espera un minuto y vuelve a intentarlo.';
    }
    if (status === 419) {
        return 'La página caducó. Recárgala e inténtalo de nuevo.';
    }
    if (datos?.errors) {
        const primero = Object.values(datos.errors)[0];
        if (Array.isArray(primero) && primero.length) {
            return primero[0];
        }
    }
    return datos?.message || porDefecto;
}
