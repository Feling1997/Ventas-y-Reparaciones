<div class="modal fade" id="modal-comprobante-flotante" tabindex="-1" aria-labelledby="titulo-comprobante-flotante" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content comprobante-flotante">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-comprobante-flotante">Comprobante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body comprobante-flotante__cuerpo">
                <div class="comprobante-flotante__estado" id="estado-comprobante-flotante">Cargando comprobante...</div>
                <div class="comprobante-flotante__marco" id="marco-comprobante-flotante" hidden>
                    <div class="comprobante-flotante__lienzo" id="lienzo-comprobante-flotante">
                        <iframe id="iframe-comprobante-flotante" title="Vista previa del comprobante"></iframe>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-action" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="imprimir-comprobante-flotante" disabled>
                    <i class="bi bi-printer me-1"></i>Imprimir
                </button>
            </div>
        </div>
    </div>
</div>

@once
    <style>
        .comprobante-flotante{height:86vh}
        .comprobante-flotante__cuerpo{background:#eef2f6;min-height:0;overflow:auto;padding:.75rem}
        .comprobante-flotante__estado{align-items:center;color:#64748b;display:flex;height:100%;justify-content:center;text-align:center}
        .comprobante-flotante__marco{align-items:flex-start;background:#eceff3;display:flex;height:100%;justify-content:center;overflow:auto;width:100%}
        .comprobante-flotante__lienzo{flex:0 0 auto;height:100%;margin:0 auto;position:relative;width:100%}
        .comprobante-flotante__lienzo iframe{background:#fff;border:0;display:block;height:100%;left:0;position:absolute;top:0;transform-origin:top left;width:100%}
        @media(max-width:575.98px){.comprobante-flotante{height:92vh}.comprobante-flotante__cuerpo{padding:.5rem}}
    </style>

    @push('scripts')
        <script>
            (() => {
                'use strict';
                const elementoModal = document.getElementById('modal-comprobante-flotante');
                const modal = bootstrap.Modal.getOrCreateInstance(elementoModal);
                const iframe = document.getElementById('iframe-comprobante-flotante');
                const marco = document.getElementById('marco-comprobante-flotante');
                const lienzo = document.getElementById('lienzo-comprobante-flotante');
                const estado = document.getElementById('estado-comprobante-flotante');
                const titulo = document.getElementById('titulo-comprobante-flotante');
                const botonImprimir = document.getElementById('imprimir-comprobante-flotante');
                let imprimirAlCargar = false;
                const ajustarVistaPrevia = () => {
                    const documento = iframe.contentDocument;
                    const cuerpo = documento?.body;
                    const raiz = documento?.documentElement;
                    const contenido = documento?.querySelector('.ticket') ?? cuerpo;

                    if (documento !== null && cuerpo !== null && cuerpo !== undefined && raiz !== null && raiz !== undefined && contenido !== null && contenido !== undefined) {
                        const scrollWidth = Math.max(contenido.scrollWidth, raiz.scrollWidth, cuerpo.scrollWidth);
                        const scrollHeight = Math.max(contenido.scrollHeight, raiz.scrollHeight, cuerpo.scrollHeight);
                        const anchoContenido = Math.max(contenido.scrollWidth, contenido.offsetWidth);
                        const altoContenido = Math.max(contenido.scrollHeight, contenido.offsetHeight);
                        const anchoDocumento = Math.min(scrollWidth, anchoContenido);
                        const altoDocumento = Math.min(scrollHeight, altoContenido);
                        const anchoDisponible = marco.clientWidth;
                        const altoDisponible = marco.clientHeight;
                        const escalaX = anchoDocumento > 0 ? anchoDisponible / anchoDocumento : 1;
                        const escalaY = altoDocumento > 0 ? altoDisponible / altoDocumento : 1;
                        const escala = Math.min(escalaX, escalaY, 1);

                        iframe.style.width = `${anchoDocumento}px`;
                        iframe.style.height = `${altoDocumento}px`;
                        iframe.style.transformOrigin = 'top left';
                        iframe.style.transform = `scale(${escala})`;
                        lienzo.style.width = `${anchoDocumento * escala}px`;
                        lienzo.style.height = `${altoDocumento * escala}px`;
                    }
                };
                const limpiarVistaPrevia = () => {
                    iframe.style.width = '100%';
                    iframe.style.height = '100%';
                    iframe.style.transformOrigin = 'top left';
                    iframe.style.transform = 'none';
                    lienzo.style.width = '100%';
                    lienzo.style.height = '100%';
                };
                const observadorMarco = new ResizeObserver(() => {
                    const cargado = iframe.src !== '' && iframe.src !== 'about:blank' && !marco.hidden;

                    if (cargado) {
                        ajustarVistaPrevia();
                    }
                });

                observadorMarco.observe(marco);
                document.addEventListener('click', (evento) => {
                    const boton = evento.target.closest('[data-comprobante-url]');

                    if (boton !== null) {
                        evento.preventDefault();
                        imprimirAlCargar = boton.dataset.comprobanteImprimir === 'true';
                        titulo.textContent = boton.dataset.comprobanteTitulo || 'Comprobante';
                        estado.textContent = 'Cargando comprobante...';
                        estado.hidden = false;
                        marco.hidden = true;
                        botonImprimir.disabled = true;
                        limpiarVistaPrevia();
                        iframe.src = boton.dataset.comprobanteUrl;
                        modal.show();
                    }
                });

                iframe.addEventListener('load', () => {
                    const esComprobante = iframe.src !== '' && iframe.src !== 'about:blank';

                    if (esComprobante) {
                        const accionesInternas = iframe.contentDocument?.querySelector('.actions');

                        if (accionesInternas !== null && accionesInternas !== undefined) {
                            accionesInternas.style.display = 'none';
                        }

                        estado.hidden = true;
                        marco.hidden = false;
                        botonImprimir.disabled = false;
                        requestAnimationFrame(ajustarVistaPrevia);

                        if (imprimirAlCargar) {
                            imprimirAlCargar = false;
                            requestAnimationFrame(() => {
                                const ventanaComprobante = iframe.contentWindow;

                                if (ventanaComprobante !== null) {
                                    ventanaComprobante.focus();
                                    ventanaComprobante.print();
                                }
                            });
                        }
                    }
                });

                botonImprimir.addEventListener('click', () => {
                    const ventanaComprobante = iframe.contentWindow;

                    if (ventanaComprobante !== null) {
                        ventanaComprobante.focus();
                        ventanaComprobante.print();
                    }
                });

                elementoModal.addEventListener('hidden.bs.modal', () => {
                    iframe.src = 'about:blank';
                    limpiarVistaPrevia();
                    marco.hidden = true;
                    estado.hidden = false;
                    botonImprimir.disabled = true;
                    imprimirAlCargar = false;
                });
            })();
        </script>
    @endpush
@endonce
