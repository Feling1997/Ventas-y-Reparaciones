# Inicio con AdminLTE 4 original (HISTÓRICO)

> **Documento histórico.** AdminLTE se retiró del sistema (UI-004, DEC-2026-11-26-01): todas las pantallas usan Tailwind y Livewire, `public/vendor/adminlte4/` se borró el 2026-11-30 y `tools/adminlte4/` el 2026-12-01. Se conserva solo como registro de cómo era el inicio anterior.

## Versión y procedencia

Instalación del 11/10/2026, sobre el diff existente. AdminLTE **4.10.0** es una publicación estable (`prerelease=false`) y coincide con la cabecera del CSS de la demo oficial consultada. La publicación más reciente encontrada fue 4.10.1; se fijó 4.10.0 para corresponder a la referencia solicitada.

- Demo: https://adminlte.io/themes/v4/index.html
- Publicación: https://github.com/ColorlibHQ/AdminLTE/releases/tag/v4.10.0
- Referencia estructural conservada, sin cambios: `tools/adminlte4/index.original.html`, obtenida del tag oficial.
- Recursos: `public/vendor/adminlte4/`.
- Instalador reproducible: `tools/adminlte4/instalar.ps1`. Descarga paquetes del registro oficial npm, verifica el SHA-1 publicado y conserva la integridad SHA-512 del registro, versiones, origen y licencias en `versiones.json`. No ejecuta scripts de los paquetes ni modifica Composer/npm del ERP.

| Dependencia | Versión | Uso |
|---|---|---|
| AdminLTE | 4.10.0 | CSS completo original, JS original, imágenes, licencia y mapas de fuentes |
| Bootstrap | 5.3.8 | CSS local para el encabezado/menú de Inicio; bundle JS con Popper 2.11.8 integrado |
| Bootstrap Icons | 1.13.1 | CSS y fuentes WOFF/WOFF2 originales |
| Source Sans 3 / Fontsource | 5.0.12 | CSS original y todos los archivos de fuentes que referencia |
| Chart.js | 4.5.1 | Gráfico de área de ventas, con preset visual extraído literalmente del index original |
| OverlayScrollbars | 2.11.0 | Recursos originales de la demo instalados; no se inicializa sobre el sidebar conservado del ERP |
| SortableJS | 1.15.0 | Recurso original de la demo instalado; no se activa reordenamiento de paneles |
| jsVectorMap | 1.5.3 | CSS, JS y mapa world originales instalados; no se muestran métricas geográficas inexistentes |

Las imágenes de la página original se conservan como recursos, pero no se presentan avatares de ejemplo como clientes reales. No se incluyó el beacon de analítica de Cloudflare: no es una dependencia visual/funcional del dashboard y requeriría conexión externa.

### Reinstalación

Desde la raíz de Laravel, con PowerShell 7 y `tar` disponibles, ejecutar `./tools/adminlte4/instalar.ps1`. Sólo la descarga requiere internet. El script fija las versiones anteriores, conserva las licencias y elimina su directorio temporal. Mantener también los archivos versionados del proyecto: referencia HTML, preset `chart-theme.original.js`, vistas y scripts de integración. No requiere `npm install`, Composer, migraciones ni cambios en la base de datos. Este procedimiento se documentó sin volver a ejecutarlo durante el cierre.

## Integración y componentes

Sólo `/inicio` utiliza esta integración. Su contenido se renderiza en un `iframe srcdoc` del mismo origen, con altura ajustada mediante `ResizeObserver` y mensajes que validan origen y ventana emisora. Los enlaces usan `_parent` para navegar normalmente por el ERP. No existe una ruta alternativa que omita autenticación.

El documento del dashboard carga una vez el CSS original de AdminLTE, que **ya incluye Bootstrap**, y un solo bundle JS de Bootstrap. No agrega otro CSS Bootstrap dentro del marco. El documento exterior utiliza una sola carga local de Bootstrap 5.3.8. Ambos documentos usan la misma versión y tienen ámbitos separados; hay una instancia por documento, no una instancia compartida. El aislamiento evita que los selectores globales y eventos del template modifiquen el menú o encabezado. Los otros módulos conservan sus recursos y layout anteriores.

Se incorporan los `small-box`, sus SVG originales, estructura `inner`/`small-box-footer`, grilla `col-lg-3 col-6`, columnas principales 7/5, `card`, encabezados/herramientas de colapso, contenedor `direct-chat` y panel azul con gradiente de la demo. Chart.js sustituye las barras CSS anteriores y conserva el preset oficial, color azul y relleno de área. Sus puntos proceden exclusivamente de las cantidades de ventas existentes; los días sin ventas quedan en cero.

No se tocaron controladores, casos de uso, repositorios, rutas, autenticación, usuario Sistema, permisos, cálculos comerciales, monedas ni datos. Los indicadores monetarios mantienen sus valores formateados por moneda y la ganancia no positiva conserva color neutro. No se suman monedas ni se recalculan históricos.

### Diferencias necesarias respecto de la demo

- Encabezado y sidebar del ERP conservados, en lugar de los de AdminLTE.
- Títulos e indicadores reales, número de tarjetas según permisos y hasta cinco indicadores; el stock puede ocupar otra fila.
- Ganancias no positivas y estados neutros no se pintan de verde. Errores y vacíos se muestran explícitamente.
- Panel de chat utilizado como contenedor de actividad real en tabla, sin conversaciones, avatares ni formulario ficticios.
- Panel del mapa destinado a accesos autorizados y stock; no hay datos geográficos en el contrato existente. No se inventaron visitantes, usuarios conectados ni series auxiliares.
- Una serie de cantidades reales de ventas; no dos series de productos ficticios.
- Adaptaciones mínimas en CSS propio para importes largos, ancho pequeño y altura del marco. Los archivos originales de terceros no se editaron.

## Archivos de esta tarea

Modificados respecto del estado recibido:

- `resources/views/layouts/app.blade.php`: recursos locales condicionales para Inicio.
- `resources/views/inicio/index.blade.php`: integración del documento aislado.
- `public/css/inicio.css`: adaptaciones puntuales del contenido.
- `tests/Feature/Inicio/InicioTest.php`: prueba de recursos e integración.
- `docs/inicio-dashboard.md`: referencia a este informe que reemplaza su descripción visual anterior.

Creados:

- `resources/views/inicio/dashboard.blade.php`.
- `resources/views/inicio/componentes/actividad.blade.php`.
- `resources/views/inicio/componentes/icono-0.blade.php` a `icono-3.blade.php` (SVG originales).
- `public/js/inicio-dashboard.js` y `public/js/inicio-marco.js`.
- `public/vendor/adminlte4/`: distribución seleccionada, dependencias, licencias y manifiesto (65 archivos).
- `tools/adminlte4/index.original.html` y `tools/adminlte4/instalar.ps1`.
- Este informe.

## Validaciones y límites

- 14 pruebas existentes específicas de Inicio: **14 aprobadas, 95 aserciones** tras integrar las vistas.
- Nueva prueba puntual de aislamiento, recursos locales, versión y carga única por documento: **1 aprobada, 37 aserciones**. Total de esta tarea: **15 pruebas / 132 aserciones**, en dos ejecuciones específicas.
- SQLite en memoria y mocks; no se ejecutó la suite completa ni se modificaron datos comerciales.
- Sintaxis PHP del test y sintaxis de ambos scripts propios: correctas. Blade compilado correctamente.
- Comprobación de los 65 archivos instalados y 18 referencias CSS a archivos: **0 referencias externas y 0 archivos faltantes**. Las URL `data:` embebidas no requieren red.
- Peticiones HTTP locales a 11 recursos principales (CSS, JS, fuentes y scripts propios): **11 respuestas 200**, sin 404 en ese conjunto.
- La prueba de renderizado comprueba existencia local de todos los scripts y hojas de estilo emitidos, dentro y fuera del marco, y ausencia de CDN en Inicio.
- Navegador: llegó a `/login`; no se eludió la autenticación ni se repitieron intentos. **Validación manual pendiente** para comparación visual, gráfico interactivo, colapso de paneles, enlaces, altura automática, responsive, consola y tráfico de red con sesión autenticada y sin conexión exterior. No se declara validación visual ni consola sin errores.
- Recursos de Inicio preparados para uso sin internet; falta comprobar el flujo autenticado desconectado. Los CDN preexistentes de login y otros módulos siguen fuera del alcance: esta tarea no convierte todo el ERP a offline.
- Se mantiene la limitación comercial anterior sobre anulación de ventas: no se agregaron filtros ni reglas nuevos.
- Cierre del 12/10/2026: revisión del diff, sin repetir descargas, navegador ni pruebas aprobadas. `git diff --check`: aprobado después de los últimos cambios documentales.
- Altura automática y validación de mensajes comprobadas en código. Ausencia de scroll vertical duplicado, desbordamiento horizontal y cambios visuales en otros módulos: pendientes de comprobación manual; no se presentan como verificaciones visuales realizadas.
- Residuos de datos/fixtures: **0**. Descargas temporales del instalador eliminadas; referencia original, licencias y dependencias son entregables permanentes.
