import { existsSync } from 'node:fs';

// Dónde vive cada vista Blade después de UI-007 (src/<Contexto>/UI/Views).
// Si la vista todavía no se movió, se usa resources/views.
const CONTEXTOS = {
    sistema: 'Sistema', instalacion: 'Instalacion', backups: 'Backups', estadisticas: 'Estadisticas',
    exportaciones: 'Exportaciones', inicio: 'Inicio', contactos: 'Core/Contactos', usuarios: 'Core/Usuarios',
    auth: 'Auth', configuracion: 'Configuracion', clientes: 'Clientes', presupuestos: 'Presupuestos',
    'cuentas-corrientes': 'CuentasCorrientes', stock: 'Stock', productos: 'Productos',
    reparaciones: 'Reparaciones', ventas: 'Ventas',
};
const RENOMBRES = { 'configuracion/monedas': 'Monedas/UI/Views/index' };
// UI compartida (DEC-2026-11-26-06): layout y componentes en src/Core/UI/Views.
const COMPARTIDAS = ['layouts', 'components'];
const raiz = new URL('../../', import.meta.url);

export const rutaVista = nombre => {
    const [contexto, ...resto] = nombre.split('/');
    const carpeta = CONTEXTOS[contexto];
    const nueva = RENOMBRES[nombre] !== undefined
        ? 'src/' + RENOMBRES[nombre] + '.blade.php'
        : COMPARTIDAS.includes(contexto) ? 'src/Core/UI/Views/' + nombre + '.blade.php'
        : (carpeta !== undefined ? 'src/' + carpeta + '/UI/Views/' + resto.join('/') + '.blade.php' : '');
    const ruta = nueva !== '' && existsSync(new URL(nueva, raiz)) ? nueva : 'resources/views/' + nombre + '.blade.php';

    return ruta;
};
