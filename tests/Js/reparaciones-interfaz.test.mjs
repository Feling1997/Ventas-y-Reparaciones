import { readFileSync } from 'node:fs';
import { Script, createContext } from 'node:vm';
import test from 'node:test';
import assert from 'node:assert/strict';
import { rutaVista } from './vistas.mjs';

const leer = archivo => readFileSync(new URL('../../' + rutaVista(archivo.replace(/\.blade\.php$/, '')), import.meta.url), 'utf8');
const indice = leer('reparaciones/index.blade.php');
const configuracion = leer('reparaciones/configuracion.blade.php');
const layout = leer('layouts/app.blade.php');
const funcion = nombre => indice.slice(indice.indexOf(`function ${nombre}(`)).split('\n}\n')[0] + '\n}';
const limpiarBlade = texto => {
    let resultado = texto.replace(/\{\{.*?\}\}/g, '/ruta');
    while (resultado.includes('@json(')) {
        const inicio = resultado.indexOf('@json(');
        let fin = inicio + 6, nivel = 1, comilla = '';
        while (nivel > 0 && fin < resultado.length) {
            const caracter = resultado[fin];
            if (comilla) { if (caracter === comilla && resultado[fin - 1] !== '\\') comilla = ''; }
            else if (caracter === "'" || caracter === '"') comilla = caracter;
            else if (caracter === '(') nivel++;
            else if (caracter === ')') nivel--;
            fin++;
        }
        resultado = resultado.slice(0, inicio) + 'null' + resultado.slice(fin);
    }
    return resultado;
};
const ejecutar = (codigo, contexto) => new Script(limpiarBlade(codigo)).runInContext(contexto);
const elemento = () => ({ value: '', textContent: '', innerHTML: '', hidden: false, disabled: false, atributos: {}, clases: new Set(),
    setAttribute(k, v) { this.atributos[k] = v; }, removeAttribute(k) { delete this.atributos[k]; },
    addEventListener() {}, classList: { toggle() {} } });

test('los scripts de Reparaciones y Configuración tienen sintaxis válida', () => {
    for (const vista of [indice, configuracion]) for (const bloque of vista.matchAll(/<script>([\s\S]*?)<\/script>/g)) new Script(limpiarBlade(bloque[1]));
});

test('PIN conserva texto exacto y el ojo no cambia su tipo', () => {
    const pin = elemento(), ojo = elemento(); pin.type = 'text'; pin.value = 'aB12x';
    pin.classList.toggle = (clase, agregar) => agregar ? pin.clases.add(clase) : pin.clases.delete(clase);
    const contexto = createContext({ document: { getElementById: id => id === 'reparacion-pin-telefono' ? pin : ojo } });
    ejecutar(funcion('configurarPinVisible'), contexto);
    for (const visible of [false, true, false]) {
        ejecutar(`configurarPinVisible(${visible})`, contexto);
        assert.equal(pin.type, 'text'); assert.equal(pin.value, 'aB12x');
        assert.equal(pin.clases.has('pin-oculto'), !visible); assert.equal(ojo.atributos['aria-pressed'], String(visible));
    }
    assert.match(indice, /name="pin_telefono" type="text"[^>]+data-preservar-texto/);
    assert.doesNotMatch(indice, /type\s*=\s*['"]password['"]|\.type\s*=.*password/);
});

test('el capitalizador respeta el PIN sin alterar los otros campos', () => {
    let evento;
    class Entrada { constructor(preservar) { this.preservar = preservar; this.value = 'aB12x'; } matches() { return true; } hasAttribute() { return this.preservar; } }
    const contexto = createContext({ HTMLInputElement: Entrada, HTMLTextAreaElement: Entrada, window: { sistemaCapitalizarPrimerCaracter: campo => { campo.value = 'AB12x'; } }, document: { addEventListener: (_, f) => { evento = f; } } });
    const inicio = layout.lastIndexOf("document.addEventListener('input'", layout.indexOf('const selector = \'input[type="text"]'));
    const bloque = layout.slice(inicio).split('\n    });')[0] + '\n    });';
    ejecutar(bloque, contexto);
    const pin = new Entrada(true), nombre = new Entrada(false); evento({ target: pin }); evento({ target: nombre });
    assert.equal(pin.value, 'aB12x'); assert.equal(nombre.value, 'AB12x');
});

test('clic repetido con #nuevo, botón superior y acceso directo abren la misma acción', () => {
    let clic, aperturas = 0, limpiezas = 0, cambios = 0;
    const contexto = createContext({ URL, limpiarFormularioReparacion: () => limpiezas++, modalReparacion: { show: () => aperturas++ },
        window: { location: { href: 'http://localhost/reparaciones#nuevo', origin: 'http://localhost', pathname: '/reparaciones', hash: '#nuevo' }, history: { pushState: () => cambios++ } },
        document: { addEventListener: (_, f) => { clic = f; } } });
    ejecutar(funcion('abrirNuevaReparacion') + funcion('abrirNuevaReparacionDesdeHash'), contexto);
    ejecutar(indice.slice(indice.indexOf("document.addEventListener('click', event => {")).split('\n}, true);')[0] + '\n}, true);', contexto);
    const enlace = { href: 'http://localhost/reparaciones#nuevo', matches: () => true, hasAttribute: () => false };
    const boton = { matches: () => false, hasAttribute: () => true };
    for (const accion of [enlace, enlace, boton, enlace]) clic({ button: 0, target: { closest: () => accion }, preventDefault() {}, stopPropagation() {} });
    ejecutar('abrirNuevaReparacionDesdeHash()', contexto);
    assert.equal(aperturas, 5); assert.equal(limpiezas, 5); assert.equal(cambios, 0);
});

test('paginación deshabilita realmente extremos y mantiene navegación intermedia', async () => {
    for (const [pagina, ultima, anterior, siguiente] of [[1, 1, true, true], [1, 3, true, false], [2, 3, false, false], [3, 3, false, true]]) {
        const nodos = Object.fromEntries(['pagina', 'anterior', 'siguiente'].map(id => [id, elemento()]));
        const contexto = createContext({ document: { getElementById: id => nodos[id] }, parametros: () => '', cargarResumen() {}, cuerpo: elemento(), fetch: async () => ({ json: async () => ({ data: [], pagination: { current_page: pagina, last_page: ultima } }) }) });
        ejecutar('let reparacionesCache=[],ultimaPagina=1,pagina=1;' + funcion('cargar'), contexto);
        await ejecutar('cargar()', contexto);
        assert.equal(nodos.anterior.disabled, anterior); assert.equal(nodos.siguiente.disabled, siguiente);
        assert.equal(nodos.pagina.textContent, `Página ${pagina} de ${ultima}`);
    }
});

function entornoGuardado(respuesta) {
    const nodos = new Map(); const obtener = id => { if (!nodos.has(id)) nodos.set(id, elemento()); return nodos.get(id); };
    let envio, peticiones = 0, completar;
    const contexto = createContext({ document: { getElementById: obtener }, clearTimeout() {}, setTimeout() {},
        window: { mostrarAlertaGlobal: (mensaje, tipo) => { obtener('aviso-global').textContent = mensaje; obtener('aviso-global').tipo = tipo; }, operacionesERP: {seguro: (texto, alternativa) => /SQLSTATE/.test(texto) ? alternativa : texto} },
        form: { addEventListener: (_, f) => { envio = f; }, checkValidity: () => true, reportValidity() {} },
        token: '', FormData: class {}, sincronizarHorarios() {}, ocultarImagen() {}, mostrarImagen() {},
        fetch: () => { peticiones++; return new Promise(resolve => { completar = () => resolve(respuesta); }); } });
    contexto.window.operacionesERP.solicitar = contexto.fetch;
    const inicio = configuracion.indexOf('    let guardando ='); const fin = configuracion.indexOf('    const inputImagen =');
    ejecutar(configuracion.slice(inicio, fin), contexto);
    for (const id of ['botonGuardar', 'horariosError', 'eliminarImagen', 'inputImagen', 'nombreArchivo', 'adaptarMonocromatica', 'imagen']) contexto[id] = obtener(id);
    ejecutar(configuracion.slice(configuracion.indexOf("    form.addEventListener('submit'")).split('\n    actualizarMonocromatica();')[0], contexto);
    return { nodos, envio: () => envio({ preventDefault() {} }), peticiones: () => peticiones, completar: () => completar() };
}

test('guardando es inmediato, evita doble envío y termina en verde', async () => {
    const prueba = entornoGuardado({ ok: true, json: async () => ({ ok: true }) });
    const primero = prueba.envio(); await prueba.envio();
    assert.equal(prueba.peticiones(), 1); assert.equal(prueba.nodos.get('botonGuardar').disabled, true);
    assert.equal(prueba.nodos.get('aviso-global').textContent, 'Guardando configuración...');
    prueba.completar(); await primero;
    assert.equal(prueba.nodos.get('aviso-global').tipo, 'exito');
    assert.equal(prueba.nodos.get('botonGuardar').disabled, false);
    assert.equal((configuracion.match(/id="estado-configuracion"/g) || []).length, 0);
});

test('error de backend no expone SQL y permite reintentar', async () => {
    const prueba = entornoGuardado({ ok: false, json: async () => ({ mensaje: 'SQLSTATE secreto interno' }) });
    const envio = prueba.envio(); prueba.completar(); await envio;
    assert.equal(prueba.nodos.get('aviso-global').tipo, 'error');
    assert.equal(prueba.nodos.get('aviso-global').textContent, 'No se pudo guardar la configuración.');
    assert.equal(prueba.nodos.get('botonGuardar').disabled, false);
});
