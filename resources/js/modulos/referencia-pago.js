/*
 * En todo formulario con método de pago, la referencia es obligatoria solo con
 * transferencia (misma regla que la base: required_if:metodo_pago,transferencia).
 */
export function iniciarReferenciaPago(raiz) {
    raiz.querySelectorAll('select[name="metodo_pago"]').forEach((metodo) => {
        const referencia = metodo.form?.querySelector('input[name="referencia"]');
        if (!referencia) return;

        const actualizar = () => {
            const esTransferencia = metodo.value === 'transferencia';
            referencia.required = esTransferencia;
            referencia.placeholder = esTransferencia ? 'Referencia de la transferencia *' : 'Referencia (solo transferencia)';
        };

        metodo.addEventListener('change', actualizar);
        actualizar();
    });
}
