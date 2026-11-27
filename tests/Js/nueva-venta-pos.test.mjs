import { readFileSync } from 'node:fs';
import { Script, createContext } from 'node:vm';
import assert from 'node:assert/strict';
import test from 'node:test';
import { rutaVista } from './vistas.mjs';

const blade = readFileSync(new URL('../../' + rutaVista('ventas/nueva'), import.meta.url), 'utf8');
const fuente = blade.split('<script>')[1].split('</script>')[0].replace(/\{\{.*?\}\}/g, '/ruta');
const declaracion = nombre => {
    const inicio = fuente.indexOf(`const ${nombre}=`);
    assert.ok(inicio >= 0, nombre);
    const resto = fuente.slice(inicio);
    return resto.slice(0, resto.indexOf('\n') + 1);
};

class Elemento {
    constructor() { this.value = ''; this.dataset = {}; this.children = []; this.eventos = {}; this.atributos = {}; this.clases = new Set(); this.classList = { toggle: (c, v) => v ? this.clases.add(c) : this.clases.delete(c), contains: c => this.clases.has(c) }; }
    set innerHTML(valor) { this.children = [...valor.matchAll(/<td[ >]/g)].map(() => new Elemento()); }
    append(hijo) { this.children.push(hijo); }
    addEventListener(nombre, accion) { (this.eventos[nombre] ??= []).push(accion); }
    setAttribute(nombre, valor) { this.atributos[nombre] = valor; }
    querySelectorAll() { return this.children.filter(f => f.dataset.claveDetalle); }
    focus() { this.enfocado = true; }
    select() { this.contenidoSeleccionado = true; }
    closest() { return null; }
}
class Entrada extends Elemento {}
const ventana = () => ({ abierta: false, abrir() { this.abierta = true; }, cerrar() { this.abierta = false; }, estaAbierta() { return this.abierta; } });
const producto = id => ({ id, codigo_barras: String(id), precio: '10', activo: true });
const detalle = (clave, id, idx) => ({ clave_detalle: clave, id_producto: id, idx, cantidad: 1 });

function entorno() {
    const contexto = { console, Number, String, Set, Math, JSON, performance, clearTimeout, setTimeout,
        HTMLInputElement: Entrada, HTMLTextAreaElement: Entrada, HTMLSelectElement: Entrada,
        document: new Elemento(), window: { sistemaPresentacionVisual: { decimalEntrada: String, decimal: String } },
        winCarga: ventana(), winBuscar: ventana(), avisos: [], peticiones: [], sonidos: 0,
        limitar: (v, a, b) => Math.min(Math.max(v, a), b), formatearMoneda: String, actualizarCondiciones() {},
        limpiarEstadoValidacion() {}, advertir() {}, cargarBusqueda() {}, habilitarAudio() {},
    };
    for (const nombre of ['codigo', 'cantidad', 'descuento', 'precio', 'lista']) contexto[nombre] = new Entrada();
    for (const nombre of ['items', 'subtotal', 'descuentoTotal', 'total', 'cantidadItems', 'mensaje', 'modalConfirmacionElemento', 'buscador']) contexto[nombre] = new Elemento();
    contexto.document.createElement = () => new Elemento();
    contexto.items.closest = () => ({ scrollTop: 0, getBoundingClientRect: () => ({ top: 0, bottom: 100 }) });
    contexto.items.parentElement = {};
    contexto.window.mostrarAlertaGlobal = mensaje => contexto.avisos.push(mensaje);
    contexto.window.ocultarAlertaGlobal = () => {};
    contexto.api = async (url, opciones) => { contexto.peticiones.push({ url, opciones }); return contexto.respuesta; };
    contexto.respuesta = { http_ok: true, items: [] };
    createContext(contexto);
    const ejecutar = codigo => new Script(codigo).runInContext(contexto);
    ejecutar('let claveSeleccionada=null,carritoActual=[],mutandoCarrito=false,pendiente=null,productoActual=null,procesando=false,timerLector=0,pulsos=0,rapido=false,ultima=0,bufferGlobal="",ultimaGlobal=0,timerGlobal=0;');
    contexto.sonarError = () => contexto.sonidos++;
    const bloque = fuente.slice(fuente.indexOf('const seleccionarFila='), fuente.indexOf('const imprimirDirecto='));
    ejecutar(bloque);
    for (const nombre of ['mostrar', 'renderCarrito', 'resultado', 'agregar', 'actualizarItem', 'limpiarProductoActual', 'limpiarCarga', 'normalizar', 'validarCarga', 'agregarProductoActual', 'preparar', 'abrirBusqueda', 'procesarCodigo', 'manejarEnterCarga']) {
        if (nombre === 'abrirBusqueda') ejecutar('const abrirBusqueda=' + fuente.split('const abrirBusqueda=')[1].split('\n')[0]);
        else ejecutar(declaracion(nombre));
    }
    ejecutar(fuente.split('\n').find(l => l.startsWith("codigo.addEventListener('keydown'")));
    ejecutar(fuente.split('\n').find(l => l.startsWith("document.addEventListener('keydown',e=>")));
    contexto.cantidad.value = '1'; contexto.descuento.value = '0';
    contexto.buscarApi = async () => [producto(1)];
    return { c: contexto, ejecutar, tecla(key, target = new Elemento(), extra = {}) {
        const evento = { key, target, preventDefault() { this.prevenido = true; }, stopPropagation() {}, ...extra };
        contexto.document.eventos.keydown.at(-1)(evento);
        return evento;
    } };
}

test('JavaScript completo del Blade tiene sintaxis válida', () => {
    new Script(fuente.replace(/^const predeterminados=.*$/m, 'const predeterminados={};').replace(/^const contextoMoneda=.*$/m, 'const contextoMoneda={};'));
});

test('Buscar prepara 1 seleccionado sin agregar; Enter y botón comparten cantidad y foco', async () => {
    for (const cantidad of ['1', '5', '3']) {
        const { c, ejecutar } = entorno();
        await ejecutar('preparar({id:1,precio:"10",codigo_barras:"1"})');
        assert.equal(c.peticiones.length, 0);
        assert.equal(c.cantidad.value, '1');
        assert.ok(c.cantidad.enfocado && c.cantidad.contenidoSeleccionado);
        c.cantidad.value = cantidad;
        c.respuesta.items = [detalle('a', 1, 0)];
        await ejecutar('agregarProductoActual()');
        assert.equal(JSON.parse(c.peticiones[0].opciones.body).cantidad, cantidad);
        assert.equal(ejecutar('claveSeleccionada'), 'a');
        assert.equal(c.cantidad.value, '1');
        assert.ok(c.codigo.enfocado);
        assert.equal(c.sonidos, 0);
    }
});

test('lector conserva agregado inmediato y producto repetido selecciona su detalle nuevo', async () => {
    const { c, ejecutar } = entorno();
    c.respuesta.items = [detalle('a', 1, 0)];
    await ejecutar('procesarCodigo("1")');
    assert.equal(c.peticiones.length, 1);
    c.respuesta = { http_ok: true, items: [detalle('a', 1, 0), detalle('b', 2, 1), detalle('c', 1, 2)] };
    await ejecutar('preparar({id:1,precio:"10"},false)');
    assert.equal(ejecutar('claveSeleccionada'), 'c');
});

test('selección única, clic, límites, ausencia de selección y panel cerrado', () => {
    const { c, ejecutar, tecla } = entorno();
    c.respuesta.items = [detalle('a', 1, 0), detalle('b', 2, 1)];
    ejecutar('renderCarrito(respuesta)');
    // El scroll se prueba separadamente con geometría del contenedor.
    c.items.children.forEach(f => { f.closest = () => ({ getBoundingClientRect: () => ({ top: 0, bottom: 100 }) }); f.getBoundingClientRect = () => ({ top: 1, bottom: 10 }); });
    tecla('ArrowUp'); assert.equal(ejecutar('claveSeleccionada'), 'b');
    tecla('ArrowDown'); assert.equal(ejecutar('claveSeleccionada'), 'b');
    tecla('ArrowUp'); tecla('ArrowUp'); assert.equal(ejecutar('claveSeleccionada'), 'a');
    ejecutar('seleccionarFila(null)'); tecla('ArrowDown'); assert.equal(ejecutar('claveSeleccionada'), 'a');
    c.items.children[1].eventos.click[0]();
    assert.equal(ejecutar('claveSeleccionada'), 'b');
    assert.equal(c.items.children.filter(f => f.clases.has('is-selected')).length, 1);
    ejecutar('renderCarrito(respuesta)'); assert.equal(ejecutar('claveSeleccionada'), 'b');
    c.respuesta.items = []; ejecutar('renderCarrito(respuesta)'); tecla('ArrowUp'); tecla('Delete');
    assert.equal(ejecutar('claveSeleccionada'), null);
});

test('inputs y equivalentes editables conservan flechas y Supr', () => {
    const { ejecutar, tecla, c } = entorno();
    c.respuesta.items = [detalle('a', 1, 0)]; ejecutar('renderCarrito(respuesta);seleccionarFila("a")');
    const editable = new Elemento(); editable.isContentEditable = true;
    const equivalente = new Elemento(); equivalente.closest = () => ({});
    for (const campo of [c.codigo, c.cantidad, new Entrada(), editable, equivalente]) {
        for (const key of ['ArrowUp', 'ArrowDown', 'Delete']) assert.equal(tecla(key, campo).prevenido, undefined);
    }
    assert.equal(c.peticiones.length, 0);
});

test('Supr utiliza Quitar; selecciona siguiente, anterior o ninguna tras reindexar', async () => {
    for (const eliminada of ['a', 'b', 'c']) {
        const { c, ejecutar, tecla } = entorno();
        const originales = [detalle('a', 1, 0), detalle('b', 2, 1), detalle('c', 3, 2)];
        c.respuesta.items = originales; ejecutar('renderCarrito(respuesta)'); ejecutar(`seleccionarFila('${eliminada}')`);
        c.respuesta = { http_ok: true, items: originales.filter(i => i.clave_detalle !== eliminada).map((i, idx) => ({ ...i, idx })) };
        tecla('Delete'); await new Promise(resolve => setImmediate(resolve));
        assert.equal(c.peticiones[0].opciones.method, 'DELETE');
        assert.equal(ejecutar('claveSeleccionada'), eliminada === 'a' ? 'b' : eliminada === 'b' ? 'c' : 'b');
    }
});

test('Tab sólo abre Buscar desde código vacío, sin AJAX de código ni sonido', () => {
    for (const [valor, shiftKey, abre] of [['', false, true], ['   ', false, true], ['123', false, false], ['', true, false]]) {
        const { c } = entorno(); c.codigo.value = valor; c.document.activeElement = c.codigo;
        const evento = { key: 'Tab', shiftKey, preventDefault() { this.prevenido = true; } };
        c.codigo.eventos.keydown[0](evento);
        assert.equal(c.winBuscar.abierta, abre);
        assert.equal(!!evento.prevenido, abre);
        assert.equal(c.peticiones.length, 0); assert.equal(c.sonidos, 0);
        if (abre) assert.ok(c.buscador.enfocado);
    }
});

test('errores operativos muestran un aviso y un sonido, conservando selección', async () => {
    for (const error of ['Stock insuficiente', 'Precio inválido', 'Error backend']) {
        const { c, ejecutar } = entorno();
        c.respuesta.items = [detalle('a', 1, 0)]; ejecutar('renderCarrito(respuesta);seleccionarFila("a")');
        await ejecutar('preparar({id:2,precio:"10"})');
        c.respuesta = { http_ok: false, error, items: [detalle('a', 1, 0)] };
        await ejecutar('agregarProductoActual()');
        assert.equal(c.sonidos, 1); assert.equal(c.avisos.length, 1); assert.equal(ejecutar('claveSeleccionada'), 'a');
    }
});

test('cantidad y descuento inválidos rechazan sin petición; fallo AJAX no duplica sonido', async () => {
    for (const [campo, valor] of [['cantidad', '0'], ['cantidad', ''], ['descuento', '101']]) {
        const { c, ejecutar } = entorno(); await ejecutar('preparar({id:1,precio:"10"})'); c[campo].value = valor;
        await ejecutar('agregarProductoActual()'); assert.equal(c.peticiones.length, 0); assert.equal(c.sonidos, 1);
    }
    const { c, ejecutar } = entorno(); await ejecutar('preparar({id:1,precio:"10"})');
    c.api = async () => { throw new Error('Conexión interrumpida'); };
    await ejecutar('agregarProductoActual()'); assert.equal(c.sonidos, 1); assert.equal(c.avisos.length, 1);
});

test('dos confirmaciones simultáneas producen una sola petición', async () => {
    const { c, ejecutar } = entorno(); await ejecutar('preparar({id:1,precio:"10"})');
    let completar; c.api = () => { c.peticiones.push({}); return new Promise(resolve => { completar = resolve; }); };
    const primera = ejecutar('agregarProductoActual()'); await ejecutar('agregarProductoActual()');
    assert.equal(c.peticiones.length, 1); completar({ http_ok: true, items: [detalle('a', 1, 0)] }); await primera;
});

test('Web Audio bloqueado o no disponible no arroja errores', () => {
    const contexto = createContext({ window: {}, document: new Elemento() });
    new Script('let contextoAudio=null;' + declaracion('habilitarAudio') + declaracion('sonarError') + 'habilitarAudio();sonarError();').runInContext(contexto);
});
