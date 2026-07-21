<div class="erp-alerta-global-contenedor" id="erp-alerta-global-contenedor" hidden>
    <div class="erp-alerta-global" id="erp-alerta-global" role="status" aria-live="polite" aria-atomic="true">
        <span class="erp-alerta-global-icono" id="erp-alerta-global-icono" aria-hidden="true">i</span>
        <p class="erp-alerta-global-mensaje" id="erp-alerta-global-mensaje"></p>
        <button class="erp-alerta-global-cerrar" id="erp-alerta-global-cerrar" type="button" aria-label="Cerrar aviso">✕</button>
    </div>
</div>

<style>
.erp-alerta-global-contenedor{display:flex;justify-content:center;left:50%;max-width:680px;pointer-events:none;position:fixed;top:calc(var(--app-navbar-height,58px) + 12px);transform:translateX(-50%);width:calc(100% - 24px);z-index:2200}.erp-alerta-global-contenedor[hidden]{display:none}.erp-alerta-global{align-items:flex-start;background:#eaf3ff;border:1px solid #8db9ed;border-left:5px solid #2563eb;border-radius:.55rem;box-shadow:0 10px 28px rgba(15,23,42,.2);color:#12365f;display:grid;gap:.65rem;grid-template-columns:24px minmax(0,1fr) 30px;max-width:680px;min-width:min(360px,100%);padding:.72rem .75rem;pointer-events:auto;width:100%}.erp-alerta-global[data-tipo="error"],.erp-alerta-global[data-tipo="advertencia"]{background:#fff1f2;border-color:#f1aeb5;border-left-color:#dc3545;color:#842029}.erp-alerta-global[data-tipo="exito"]{background:#ecf8f0;border-color:#9dd5ae;border-left-color:#198754;color:#0f5132}.erp-alerta-global-icono{align-items:center;border:2px solid currentColor;border-radius:50%;display:inline-flex;font-size:.75rem;font-weight:800;height:22px;justify-content:center;line-height:1;margin-top:1px;width:22px}.erp-alerta-global-mensaje{font-size:.9rem;font-weight:650;line-height:1.35;margin:1px 0 0;overflow-wrap:anywhere}.erp-alerta-global-cerrar{align-items:center;background:transparent;border:0;border-radius:.3rem;color:currentColor;display:inline-flex;font-size:.82rem;height:28px;justify-content:center;opacity:.75;padding:0;width:28px}.erp-alerta-global-cerrar:hover,.erp-alerta-global-cerrar:focus-visible{background:rgba(0,0,0,.08);opacity:1;outline:2px solid currentColor;outline-offset:1px}@media(max-width:420px){.erp-alerta-global-contenedor{top:calc(var(--app-navbar-height,58px) + 8px);width:calc(100% - 16px)}.erp-alerta-global{min-width:0;padding:.65rem}.erp-alerta-global-mensaje{font-size:.84rem}}
</style>

<script>
(() => {
    'use strict';
    const contenedor = document.getElementById('erp-alerta-global-contenedor');
    const alerta = document.getElementById('erp-alerta-global');
    const mensaje = document.getElementById('erp-alerta-global-mensaje');
    const icono = document.getElementById('erp-alerta-global-icono');
    const cerrar = document.getElementById('erp-alerta-global-cerrar');
    let temporizador = 0;
    const tipos = {
        error: { icono: '!', role: 'alert', live: 'assertive' },
        advertencia: { icono: '!', role: 'alert', live: 'assertive' },
        exito: { icono: '✓', role: 'status', live: 'polite' },
        informacion: { icono: 'i', role: 'status', live: 'polite' },
    };
    const normalizarTipo = (tipo) => {
        const valor = String(tipo || 'informacion').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        return Object.prototype.hasOwnProperty.call(tipos, valor) ? valor : 'informacion';
    };
    window.ocultarAlertaGlobal = () => {
        window.clearTimeout(temporizador);
        temporizador = 0;
        contenedor.hidden = true;
        mensaje.textContent = '';
        icono.textContent = 'i';
        alerta.removeAttribute('data-tipo');
        alerta.setAttribute('role', 'status');
        alerta.setAttribute('aria-live', 'polite');
    };
    window.mostrarAlertaGlobal = (texto, tipo = 'informacion', opciones = {}) => {
        window.clearTimeout(temporizador);
        const tipoNormalizado = normalizarTipo(tipo);
        const configuracion = tipos[tipoNormalizado];
        const esCritica = tipoNormalizado === 'error' || tipoNormalizado === 'advertencia';
        const autoOcultar = opciones.autoOcultar ?? !esCritica;
        const duracion = Number(opciones.duracion) > 0 ? Number(opciones.duracion) : 5000;
        alerta.dataset.tipo = tipoNormalizado;
        alerta.setAttribute('role', configuracion.role);
        alerta.setAttribute('aria-live', configuracion.live);
        icono.textContent = configuracion.icono;
        mensaje.textContent = String(texto || '');
        contenedor.hidden = mensaje.textContent === '';
        if (autoOcultar && !contenedor.hidden) {
            temporizador = window.setTimeout(window.ocultarAlertaGlobal, duracion);
        }
    };
    cerrar.addEventListener('click', (evento) => {
        evento.stopPropagation();
        window.ocultarAlertaGlobal();
    });
    document.addEventListener('pointerdown', (evento) => {
        if (!contenedor.hidden && !alerta.contains(evento.target)) {
            window.ocultarAlertaGlobal();
        }
    }, true);
})();
</script>