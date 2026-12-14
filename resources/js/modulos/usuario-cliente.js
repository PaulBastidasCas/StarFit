/*
 * Alta de usuarios: con el rol «cliente» se elige la ficha de recepción y la
 * cuenta toma su nombre y correo (la base exige que el correo coincida).
 */
export function iniciarUsuarioCliente(raiz) {
    const rol = raiz.querySelector('select[data-rol-cliente]');
    if (!rol) return;

    const bloque = raiz.getElementById('bloque-cliente-ficha');
    const ficha = raiz.getElementById('cliente_id');
    const nombre = raiz.getElementById('nombre');
    const email = raiz.getElementById('email');

    const alternar = () => {
        const esCliente = rol.value === rol.dataset.rolCliente;
        bloque?.classList.toggle('hidden', !esCliente);
        if (ficha) {
            ficha.disabled = !esCliente;
            ficha.required = esCliente;
        }
    };

    const copiarDatos = () => {
        const opcion = ficha?.selectedOptions[0];
        if (!opcion || !opcion.value) return;
        if (nombre) nombre.value = opcion.dataset.nombre || '';
        if (email) email.value = opcion.dataset.correo || '';
    };

    rol.addEventListener('change', alternar);
    ficha?.addEventListener('change', copiarDatos);
    alternar();
}
