import {readFileSync} from 'node:fs';
import {Script, createContext} from 'node:vm';
import test from 'node:test';
import assert from 'node:assert/strict';

const leer = ruta => readFileSync(new URL('../../' + ruta, import.meta.url), 'utf8');
const fuente = leer('public/js/operaciones-erp.js');
const componente = leer('resources/views/components/alerta-global.blade.php');
class Nodo {
    constructor() {
        this.dataset = {}; this.hidden = true; this.disabled = false; this.textContent = ''; this.atributos = {}; this.eventos = {};
        this.clases = new Set(); this.classList = {add: c => this.clases.add(c), remove: c => this.clases.delete(c)};
    }
    setAttribute(k, v) { this.atributos[k] = v; }
    getAttribute(k) { return this.atributos[k] ?? null; }
    removeAttribute(k) { delete this.atributos[k]; }
    addEventListener(k, f) { (this.eventos[k] ??= []).push(f); }
    matches() { return false; }
    closest() { return this; }
}
function entorno(transportar = async () => Response.json({ok: true}), almacenamiento = new Map()) {
    const nodos = new Map(), eventos = {}, tiempos = new Map(), peticiones = [];
    let id = 0;
    const nodo = nombre => { if (!nodos.has(nombre)) nodos.set(nombre, new Nodo()); return nodos.get(nombre); };
    const document = {getElementById: nodo, activeElement: null, createElement: () => new Nodo(), addEventListener: (k, f) => (eventos[k] ??= []).push(f)};
    const window = {addEventListener() {}, location: {reload() {}}};
    const contexto = createContext({window, document, Response, FormData, AbortController, queueMicrotask,
        setTimeout: (f, ms) => { tiempos.set(++id, {f, ms}); return id; }, clearTimeout: i => tiempos.delete(i),
        sessionStorage: {getItem: k => almacenamiento.get(k), setItem: (k, v) => almacenamiento.set(k, v), removeItem: k => almacenamiento.delete(k)},
        fetch: (url, opciones) => { peticiones.push({url, opciones}); return transportar(url, opciones); }});
    new Script(fuente).runInContext(contexto);
    const evento = (tipo, control, formulario) => {
        const e = {type: tipo, target: formulario || control, submitter: control, preventDefault() {this.defaultPrevented = true;}, stopImmediatePropagation() {this.detenido = true;}};
        for (const f of eventos[tipo] || []) { if (!e.detenido) f(e); }
        return e;
    };
    return {window, contexto, document, nodo, eventos, evento, tiempos, peticiones,
        aviso: nodo('erp-alerta-global'), mensaje: nodo('erp-alerta-global-mensaje'), contenedor: nodo('erp-alerta-global-contenedor')};
}

test('AJAX muestra spinner, protege sólo su acción, confirma éxito y desvanece un único aviso', async () => {
    let terminar;
    const e = entorno(() => new Promise(resolve => {terminar = resolve;}));
    const boton = new Nodo(), otro = new Nodo();
    const form = new Nodo(); form.querySelector = () => boton; boton.form = form;
    e.evento('submit', boton, form);
    const tarea = e.window.operacionesERP.solicitar('/productos', {method: 'POST'});
    assert.equal(e.aviso.dataset.tipo, 'procesando'); assert.equal(e.aviso.atributos['aria-busy'], 'true');
    assert.equal(boton.disabled, true); assert.equal(otro.disabled, false);
    assert.equal(e.evento('submit', boton, form).detenido, true);
    const cancelar = new Nodo(); cancelar.form = form; cancelar.type = 'button';
    assert.equal(e.evento('click', cancelar).detenido, undefined);
    terminar(Response.json({ok: true, mensaje: 'Producto guardado.'})); await tarea;
    assert.equal(e.aviso.dataset.tipo, 'exito'); assert.equal(e.mensaje.textContent, 'Producto guardado.'); assert.equal(boton.disabled, false);
    assert.equal(boton.getAttribute('aria-busy'), null);
    const expiracion = [...e.tiempos.values()].find(t => t.ms === 3200); assert.ok(expiracion); expiracion.f();
    assert.ok(e.contenedor.clases.has('desvanecer'));
    [...e.tiempos.values()].find(t => t.ms === 180).f(); assert.equal(e.contenedor.hidden, true);
    assert.equal((componente.match(/id="erp-alerta-global"/g) || []).length, 1);
});

test('deduplica peticiones iguales y permite operaciones distintas simultáneas', async () => {
    const completar = [];
    const e = entorno(() => new Promise(resolve => completar.push(resolve)));
    const opciones = {method: 'POST', body: '{"id":1}'};
    const primera = e.window.operacionesERP.solicitar('/stock', opciones);
    const duplicada = e.window.operacionesERP.solicitar('/stock', opciones);
    const otra = e.window.operacionesERP.solicitar('/clientes', opciones);
    assert.equal(e.peticiones.length, 2);
    completar.forEach(f => f(Response.json({ok: true})));
    const respuestas = await Promise.all([primera, duplicada, otra]);
    for (const r of respuestas) assert.equal((await r.json()).ok, true);
});

test('HTTP 422, fallo semántico 200, JSON inválido y error de red restauran el control', async () => {
    const casos = [
        () => Response.json({message: 'Revisá los datos.', errors: {nombre: ['Obligatorio']}}, {status: 422}),
        () => Response.json({ok: false, mensaje: 'No se pudo guardar.'}),
        () => Response.json({success: false, message: 'Código repetido.'}),
        () => Response.json({error: 'No hay stock.'}),
        () => new Response('<html>Login</html>'),
        () => {throw new TypeError('Failed to fetch');},
    ];
    for (const caso of casos) {
        const e = entorno(async () => caso()), boton = new Nodo();
        const r = await e.window.operacionesERP.solicitar('/reparaciones', {method: 'POST'}, {control: boton});
        assert.equal(r.ok, false); assert.equal(e.aviso.dataset.tipo, 'error'); assert.equal(boton.disabled, false);
        assert.equal(e.aviso.atributos['aria-live'], 'assertive'); assert.equal(e.aviso.atributos['aria-busy'], 'false');
        assert.ok([...e.tiempos.values()].some(t => t.ms === 7000));
        const datos = await r.json(); if (datos.errors) assert.equal(datos.errors.nombre[0], 'Obligatorio');
    }
});

test('timeout aborta y termina el spinner; mensajes crudos no llegan al aviso', async () => {
    const e = entorno((_, opciones) => new Promise((resolve, reject) => opciones.signal.addEventListener('abort', () => reject(new Error('AbortError')))));
    const tarea = e.window.operacionesERP.solicitar('/clientes', {method: 'POST'});
    [...e.tiempos.values()].find(t => t.ms === 60000).f(); await tarea;
    assert.equal(e.aviso.dataset.tipo, 'error'); assert.match(e.mensaje.textContent, /conexión/);
    for (const texto of ['SQLSTATE[23000] secreto', 'C:\\servidor\\app.php', '<script>secreto</script>']) {
        e.window.mostrarAlertaGlobal(texto, 'error'); assert.equal(e.mensaje.textContent, 'No se pudo completar la operación.');
    }
});

test('una excepción síncrona de transporte libera la petición para reintentar', async () => {
    const e = entorno(() => {throw new Error('Transporte no disponible');});
    await e.window.operacionesERP.solicitar('/clientes', {method: 'POST'});
    await e.window.operacionesERP.solicitar('/clientes', {method: 'POST'});
    assert.equal(e.peticiones.length, 2);
});

test('flash tras redirect, advertencia ámbar, cierre y recarga explícita', () => {
    const almacenamiento = new Map(), e = entorno(undefined, almacenamiento);
    e.window.operacionesERP.flash({success: 'Guardado.', warning: 'Revisá el resultado.'});
    assert.equal(e.aviso.dataset.tipo, 'advertencia'); assert.match(componente, /data-tipo="advertencia"\]\{background:#fff8e1/);
    e.nodo('erp-alerta-global-cerrar').eventos.click[0](); assert.equal(e.contenedor.hidden, true);
    e.window.operacionesERP.flash({success: 'Usuario guardado.'}); e.window.operacionesERP.conservarAviso();
    const recarga = entorno(undefined, almacenamiento); assert.equal(recarga.mensaje.textContent, 'Usuario guardado.'); assert.equal(almacenamiento.size, 0);
    assert.match(componente, /session\(\)->only/);
});

test('POST tradicional no se convierte a AJAX; GET y submit cancelado no se bloquean', async () => {
    const e = entorno(), boton = new Nodo(), form = new Nodo();
    form.method = 'post'; form.matches = s => s === 'form[data-feedback-operacion]'; form.dataset.feedbackOperacion = 'Guardando...'; form.querySelector = () => boton;
    boton.name = 'accion'; boton.value = 'guardar'; const hijos = []; form.appendChild = n => hijos.push(n);
    e.evento('submit', boton, form);
    assert.equal(e.aviso.dataset.tipo, 'procesando'); assert.equal(e.peticiones.length, 0); assert.equal(boton.disabled, true); assert.equal(hijos[0].value, 'guardar');
    assert.equal(e.evento('submit', boton, form).detenido, true);
    const lectura = entorno(); await lectura.window.operacionesERP.solicitar('/productos?q=a');
    assert.equal(lectura.contenedor.hidden, true);
    const cancelado = {defaultPrevented: true, target: form}; lectura.eventos.submit.at(-1)(cancelado); assert.equal(lectura.contenedor.hidden, true);
});

test('Backups iniciado no se anuncia como terminado; instalación respeta estados anidados', async () => {
    const e = entorno(async () => Response.json({id: 123, estado: 'pendiente'}));
    await e.window.operacionesERP.solicitar('/backups', {method: 'POST'}, {job: true});
    assert.equal(e.aviso.dataset.tipo, 'informacion'); assert.doesNotMatch(e.mensaje.textContent, /completad/);
    const instalacion = entorno(async () => Response.json({migraciones: {estado: 'ERROR'}}));
    await instalacion.window.operacionesERP.solicitar('/instalacion/preparar', {method: 'POST'}, {evaluar: d => d.migraciones.estado.toLowerCase()});
    assert.equal(instalacion.aviso.dataset.tipo, 'error');
});

function limpiarBlade(texto) {
    let s = texto.replace(/\{\{.*?\}\}/g, '/fixture');
    while (s.includes('@json(')) {
        const inicio = s.indexOf('@json('); let fin = inicio + 6, nivel = 1, comilla = '';
        while (nivel && fin < s.length) {
            const c = s[fin];
            if (comilla) { if (c === comilla && s[fin - 1] !== '\\') comilla = ''; }
            else if (c === '"' || c === "'") comilla = c;
            else if (c === '(') nivel++; else if (c === ')') nivel--;
            fin++;
        }
        s = s.slice(0, inicio) + '"/fixture"' + s.slice(fin);
    }
    return s;
}
function llamada(vista, indice) {
    const marcador = 'window.operacionesERP.solicitar(';
    let inicio = -1;
    for (let n = 0; n <= indice; n++) inicio = vista.indexOf(marcador, inicio + 1);
    assert.ok(inicio >= 0);
    let fin = inicio + marcador.length, nivel = 1, comilla = '';
    while (nivel && fin < vista.length) {
        const c = vista[fin];
        if (comilla) { if (c === comilla && vista[fin - 1] !== '\\') comilla = ''; }
        else if (['"', "'", '`'].includes(c)) comilla = c;
        else if (c === '(') nivel++; else if (c === ')') nivel--;
        fin++;
    }
    return vista.slice(inicio, fin);
}

const muestras = [
    ['productos/index', 2], ['stock/index', 4], ['clientes/index', 2], ['contactos/index', 1],
    ['ventas/nueva', 0], ['configuracion/index', 0], ['configuracion/ventas', 0], ['configuracion/acceso', 0],
    ['configuracion/funcionalidades', 0], ['configuracion/monedas', 0], ['reparaciones/configuracion', 0],
    ['reparaciones/index', 1], ['reparaciones/equipos', 0], ['cuentas-corrientes/index', 2],
    ['cuentas-corrientes/recibos', 0], ['usuarios/index', 0], ['instalacion/index', 0], ['backups/index', 0],
];
test('contratos representativos: ejecuta la llamada real de cada vista con transporte simulado', async t => {
    for (const [nombre, indice] of muestras) await t.test(nombre, async () => {
        const vista = limpiarBlade(leer('resources/views/' + nombre + '.blade.php'));
        for (const script of vista.matchAll(/<script>([\s\S]*?)<\/script>/g)) new Script(script[1]);
        const codigo = llamada(vista, indice), e = entorno();
        Object.assign(e.contexto, {url: '/fixture', destino: '/fixture', editando: false, token: 'fixture', tokenConfiguracion: 'fixture', metodo: 'POST', id: '', idReciboAnular: 1,
            datos: new FormData(), opciones: {method: 'POST'}, procesando: 'Creando backup...', control: new Nodo(), aceptarConfirmacion: new Nodo(),
            form: {}, formulario: {}, formularioConfiguracionFinanciacion: {}, formProducto: {}, formPagoCuenta: {}, contextoMoneda: {id: 1, codigo: 'PYG'},
            FormData: class extends FormData {constructor() {super();}}, JSON});
        for (const [, variable] of codigo.matchAll(/\b(\w+)\.value\b/g)) e.contexto[variable] = {value: '1'};
        e.contexto.document.querySelector = () => ({content: 'fixture'});
        const r = await new Script(codigo).runInContext(e.contexto);
        assert.equal(r.ok, true); assert.equal(e.peticiones.length, 1);
        assert.notEqual(e.peticiones[0].opciones.method, 'GET');
        assert.equal(e.aviso.dataset.tipo, 'exito');
    });
});

test('carga única desde layout; el carrito rápido sigue usando su API original', () => {
    assert.equal((leer('resources/views/layouts/app.blade.php').match(/@include\('components.alerta-global'\)/g) || []).length, 1);
    assert.equal((componente.match(/src=.*operaciones-erp\.js/g) || []).length, 1);
    const pos = leer('resources/views/ventas/nueva.blade.php');
    assert.equal((pos.match(/operacionesERP.solicitar/g) || []).length, 1);
    assert.match(pos, /const api=async\(url,opt=\{\}\)=>\{const r=await fetch/);
    assert.match(pos, /if\(error&&t\).*sonarError\(\)/);
    assert.doesNotMatch(leer('resources/views/reparaciones/configuracion.blade.php'), /id="estado-configuracion"|temporizadorAviso/);
});

test('confirmación real de venta/presupuesto: un envío, éxito confirmado y un solo sonido en error', async () => {
    const vista = limpiarBlade(leer('resources/views/ventas/nueva.blade.php'));
    const handler = vista.split('\n').find(l => l.startsWith("aceptarConfirmacion.addEventListener('click'"));
    const funciones = ['mostrar', 'resultado'].map(nombre => vista.split('\n').find(l => l.startsWith('const ' + nombre + '='))).join('\n');
    for (const payload of [{ok: false, error: 'Stock insuficiente'}, {ok: true, tipo_operacion: 'venta'}, {ok: true, tipo_operacion: 'presupuesto'}]) {
        let completar, sonidos = 0, impresiones = 0;
        const e = entorno(() => new Promise(resolve => {completar = resolve;})), boton = new Nodo();
        Object.assign(e.contexto, {aceptarConfirmacion: boton, token: 'fixture', contextoMoneda: {id: 1, codigo: 'PYG'},
            mensaje: new Nodo(), total: {dataset: {valor: '1'}}, sonarError: () => sonidos++, renderCarrito() {},
            actualizarCondiciones: () => {boton.disabled = false;}, ocultarConfirmacion: async () => {},
            imprimirDirecto: async () => {impresiones++;}, reiniciarPos: async () => {}, winCarga: {abrir() {}}, codigo: {focus() {}}});
        for (const [, variable] of handler.matchAll(/\b(\w+)\.value\b/g)) e.contexto[variable] = {value: '1'};
        new Script('let procesandoConfirmacion=false,confirmacionFinalizada=false;\n' + funciones + '\n' + handler).runInContext(e.contexto);
        const primero = boton.eventos.click[0](); await boton.eventos.click[0]();
        assert.equal(e.peticiones.length, 1); assert.equal(boton.disabled, true);
        completar(Response.json(payload)); await primero;
        assert.equal(e.aviso.dataset.tipo, payload.ok ? 'exito' : 'error');
        assert.equal(sonidos, payload.ok ? 0 : 1); assert.equal(impresiones, payload.ok ? 1 : 0); assert.equal(boton.disabled, false);
        if (payload.tipo_operacion === 'presupuesto') assert.equal(e.mensaje.textContent, 'Presupuesto registrado correctamente.');
    }
});
