/*
 * Si una imagen de Cloudinary no carga (borrada, sin red), se muestra la imagen
 * por defecto indicada en data-respaldo. El evento «error» no burbujea, por eso
 * se escucha en fase de captura sobre todo el documento.
 */
export function iniciarImagenRespaldo(raiz) {
    raiz.addEventListener(
        'error',
        (evento) => {
            const img = evento.target;
            if (!(img instanceof HTMLImageElement) || !img.dataset.respaldo) return;
            if (img.dataset.respaldoUsado) return; // evita un bucle si el respaldo tampoco carga
            img.dataset.respaldoUsado = '1';
            img.removeAttribute('srcset');
            img.src = img.dataset.respaldo;
        },
        true,
    );
}
