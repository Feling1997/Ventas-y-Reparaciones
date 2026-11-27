@once
@push('scripts')
<script>
window.imprimirComprobanteDirecto = (url) => new Promise((resolver) => {
    const iframeImpresion = document.createElement('iframe');
    let finalizada = false;
    const finalizar = () => {
        if (! finalizada) {
            finalizada = true;
            iframeImpresion.remove();
            resolver();
        }
    };

    iframeImpresion.setAttribute('aria-hidden', 'true');
    iframeImpresion.setAttribute('title', 'Impresión del comprobante');
    Object.assign(iframeImpresion.style, {
        border: '0',
        bottom: '0',
        height: '0',
        opacity: '0',
        pointerEvents: 'none',
        position: 'fixed',
        right: '0',
        width: '0',
    });
    iframeImpresion.addEventListener('load', () => {
        const ventanaComprobante = iframeImpresion.contentWindow;

        if (ventanaComprobante !== null) {
            ventanaComprobante.addEventListener('afterprint', finalizar, {once: true});

            try {
                ventanaComprobante.focus();
                ventanaComprobante.print();
            } finally {
                window.setTimeout(finalizar, 0);
            }
        } else {
            finalizar();
        }
    }, {once: true});
    iframeImpresion.addEventListener('error', finalizar, {once: true});
    iframeImpresion.src = url;
    document.body.appendChild(iframeImpresion);
});
</script>
@endpush
@endonce
