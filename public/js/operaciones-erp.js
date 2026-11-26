/* Feedback compartido. No modifica datos de negocio ni sustituye las validaciones de campos. */
(() => {
    'use strict';
    const contenedor = document.getElementById('erp-alerta-global-contenedor');
    const alerta = document.getElementById('erp-alerta-global');
    const mensaje = document.getElementById('erp-alerta-global-mensaje');
    const icono = document.getElementById('erp-alerta-global-icono');
    const cerrar = document.getElementById('erp-alerta-global-cerrar');
    const fallo = 'No se pudo completar la operación.';
    const red = fallo + ' Verificá la conexión e intentá nuevamente.';
    const pendientes = new Map();
    const bloqueados = new WeakSet();
    const formulariosTradicionales = new Set();
    let origen = null;
    let temporizador;
    let desvanecer;
    let revision = 0;
    const seguro = (valor, alternativa = fallo) => {
        const texto = typeof valor === 'string' ? valor.trim() : '';
        return texto && texto.length <= 600 && !/SQLSTATE|\bSQL\b|stack trace|\bException\b|\bat\s+\S+\s*\(|[A-Z]:[\\/]|\/(?:var|home|vendor|storage|app)\/|<\/?(?:html|script|pre)|select\s+.+\s+from|insert\s+into/i.test(texto) ? texto : alternativa;
    };
    window.ocultarAlertaGlobal = () => {
        clearTimeout(temporizador);
        clearTimeout(desvanecer);
        contenedor.hidden = true;
        contenedor.classList.remove('desvanecer');
    };
    window.mostrarAlertaGlobal = (texto, tipo = 'informacion', opciones = {}) => {
        clearTimeout(temporizador);
        clearTimeout(desvanecer);
        revision++;
        const aliases = {success: 'exito', warning: 'advertencia', info: 'informacion', guardando: 'procesando'};
        tipo = aliases[tipo] || tipo;
        if (!['exito', 'error', 'advertencia', 'procesando', 'informacion'].includes(tipo)) tipo = 'informacion';
        alerta.dataset.tipo = tipo;
        alerta.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
        alerta.setAttribute('aria-live', tipo === 'error' ? 'assertive' : 'polite');
        alerta.setAttribute('aria-busy', String(tipo === 'procesando'));
        icono.textContent = ({exito: '✓', error: '✕', advertencia: '!', informacion: 'i', procesando: ''})[tipo];
        mensaje.textContent = texto ? seguro(texto) : '';
        cerrar.hidden = tipo === 'procesando';
        contenedor.classList.remove('desvanecer');
        contenedor.hidden = !mensaje.textContent;
        if (tipo !== 'procesando' && opciones.autoOcultar !== false && !contenedor.hidden) {
            temporizador = setTimeout(() => {
                contenedor.classList.add('desvanecer');
                desvanecer = setTimeout(window.ocultarAlertaGlobal, 180);
            }, opciones.duracion || (tipo === 'exito' ? 3200 : 7000));
        }
    };
    cerrar.addEventListener('click', window.ocultarAlertaGlobal);

    // Capturar el control antes del handler permite cubrir también submit mediante Enter.
    const capturar = evento => {
        const control = evento.type === 'submit' ? evento.submitter || evento.target.querySelector('[type="submit"]') : evento.target.closest?.('button, input[type="submit"], a');
        const formulario = evento.type === 'submit' ? evento.target : control?.form;
        const esEnvio = evento.type === 'submit' || control?.type === 'submit';
        if ((control && bloqueados.has(control)) || (esEnvio && formulario && bloqueados.has(formulario))) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
        } else {
            const actual = {control, formulario};
            origen = actual;
            // Un microtask podría correr entre listeners de captura y de destino en el navegador.
            setTimeout(() => { if (origen === actual) origen = null; }, 0);
        }
    };
    document.addEventListener('click', capturar, true);
    document.addEventListener('submit', capturar, true);

    const bloquear = contexto => {
        const control = contexto?.control;
        const formulario = contexto?.formulario;
        const deshabilitado = control?.disabled;
        const ocupado = control?.getAttribute('aria-busy');
        if (control) { bloqueados.add(control); control.disabled = true; control.setAttribute('aria-busy', 'true'); }
        if (formulario) bloqueados.add(formulario);
        return () => {
            if (control) {
                bloqueados.delete(control);
                control.disabled = deshabilitado;
                if (ocupado === null) control.removeAttribute('aria-busy');
                else control.setAttribute('aria-busy', ocupado);
            }
            if (formulario) bloqueados.delete(formulario);
        };
    };
    const mensajeRespuesta = datos => seguro(datos?.mensaje || datos?.message || datos?.error, '');
    const respuestaError = texto => new Response(JSON.stringify({ok: false, success: false, mensaje: texto, message: texto}), {
        status: 503, headers: {'Content-Type': 'application/json'},
    });
    const solicitar = (url, opciones = {}, feedback = {}) => {
        const metodo = String(opciones.method || 'GET').toUpperCase();
        if (['GET', 'HEAD', 'OPTIONS'].includes(metodo)) return fetch(url, opciones);
        const cuerpo = opciones.body instanceof FormData ? JSON.stringify([...opciones.body.entries()].map(([k, v]) => [k, typeof v === 'string' ? v : [v.name, v.size, v.lastModified]])) : String(opciones.body || '');
        const clave = metodo + ':' + url + ':' + cuerpo;
        if (pendientes.has(clave)) return pendientes.get(clave).then(respuesta => respuesta.clone());
        const activo = document.activeElement?.matches('button, input[type="submit"]') ? document.activeElement : null;
        const liberar = bloquear(feedback.control ? {control: feedback.control, formulario: feedback.control.form} : origen || (activo ? {control: activo, formulario: activo.form} : null));
        const configuracion = /\/configuracion(?:\/|$)/.test(String(url));
        window.mostrarAlertaGlobal(feedback.procesando || (configuracion ? 'Guardando configuración...' : 'Procesando...'), 'procesando');
        const turno = revision;
        const mostrar = (texto, tipo) => { if (revision === turno) { window.mostrarAlertaGlobal(texto, tipo); } };
        const controlador = new AbortController();
        const abortar = () => controlador.abort();
        opciones.signal?.addEventListener('abort', abortar, {once: true});
        if (opciones.signal?.aborted) abortar();
        const limite = setTimeout(abortar, feedback.tiempoLimite || 60000);
        const tarea = (async () => {
            try {
                let respuesta = await fetch(url, {...opciones, signal: controlador.signal});
                let datos = null;
                if (respuesta.status !== 204) {
                    try { datos = await respuesta.clone().json(); } catch (_) { /* HTML/redirect no confirma una operación AJAX. */ }
                }
                const invalida = respuesta.redirected || (respuesta.status !== 204 && (!datos || typeof datos !== 'object'));
                const resultadoEspecifico = feedback.evaluar ? feedback.evaluar(datos) : null;
                const errorLogico = datos?.ok === false || datos?.success === false || !!datos?.error ||
                    ['error', 'failed'].includes(String(datos?.estado || datos?.status).toLowerCase()) || resultadoEspecifico === 'error';
                if (!respuesta.ok || invalida || errorLogico) {
                    const texto = mensajeRespuesta(datos) || (respuesta.status === 422 ? 'Revisá los datos ingresados.' : fallo);
                    mostrar(texto, 'error');
                    if (invalida) respuesta = respuestaError(texto);
                    else if (respuesta.ok && errorLogico) respuesta = new Response(JSON.stringify(datos), {status: 422, headers: {'Content-Type': 'application/json'}});
                } else if (resultadoEspecifico === 'advertencia') {
                    mostrar('Operación completada con advertencias. Revisá el resultado.', 'advertencia');
                } else if (feedback.job) {
                    mostrar('Operación iniciada. Consultá su progreso en la lista.', 'informacion');
                } else {
                    mostrar(feedback.exito || mensajeRespuesta(datos) || (configuracion ? 'Configuración guardada correctamente.' : 'Operación realizada correctamente.'), 'exito');
                }
                return respuesta;
            } catch (_) {
                mostrar(red, 'error');
                // Los consumidores existentes siguen su rama HTTP de error y conservan validaciones.
                return respuestaError(red);
            } finally {
                clearTimeout(limite);
                opciones.signal?.removeEventListener('abort', abortar);
                liberar();
                queueMicrotask(() => pendientes.delete(clave));
            }
        })();
        pendientes.set(clave, tarea);
        return tarea.then(respuesta => respuesta.clone());
    };
    const flash = datos => {
        if (datos && typeof datos === 'object') {
            const tipos = {error: 'error', danger: 'error', warning: 'advertencia', advertencia: 'advertencia', success: 'exito', exito: 'exito', status: 'informacion', message: 'informacion', mensaje: 'informacion'};
            const clave = Object.keys(tipos).find(k => typeof datos[k] === 'string' && datos[k].trim());
            if (clave) window.mostrarAlertaGlobal(datos[clave], tipos[clave]);
        }
    };
    const conservarAviso = () => {
        if (!contenedor.hidden && alerta.dataset.tipo !== 'procesando') {
            try { sessionStorage.setItem('erp-aviso-operacion', JSON.stringify({texto: mensaje.textContent, tipo: alerta.dataset.tipo, fecha: Date.now()})); } catch (_) { /* El almacenamiento puede estar deshabilitado. */ }
        }
    };
    window.operacionesERP = {solicitar, seguro, flash, conservarAviso};
    try {
        const anterior = JSON.parse(sessionStorage.getItem('erp-aviso-operacion') || 'null');
        sessionStorage.removeItem('erp-aviso-operacion');
        if (anterior && Date.now() - anterior.fecha < 15000) window.mostrarAlertaGlobal(anterior.texto, anterior.tipo);
    } catch (_) { /* Sin aviso pendiente. */ }
    // Opt-in para POST/redirect: no convierte el formulario a AJAX ni toca autenticación.
    document.addEventListener('submit', evento => {
        if (!evento.defaultPrevented && evento.target.matches('form[data-feedback-operacion]') && evento.target.method.toLowerCase() === 'post') {
            const formulario = evento.target;
            const control = evento.submitter;
            let valor;
            if (control?.name) {
                valor = document.createElement('input');
                valor.type = 'hidden'; valor.name = control.name; valor.value = control.value;
                formulario.appendChild(valor);
            }
            const liberar = bloquear({control, formulario});
            formulariosTradicionales.add(() => { liberar(); valor?.remove(); });
            window.mostrarAlertaGlobal(formulario.dataset.feedbackOperacion || 'Procesando...', 'procesando');
        }
    });
    window.addEventListener('pageshow', evento => {
        if (evento.persisted && formulariosTradicionales.size) {
            formulariosTradicionales.forEach(liberar => liberar());
            formulariosTradicionales.clear();
            window.ocultarAlertaGlobal();
        }
    });
})();
