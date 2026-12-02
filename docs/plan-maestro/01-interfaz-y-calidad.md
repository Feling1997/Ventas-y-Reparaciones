# Interfaz con Tailwind CSS y Livewire, y un solo inicio y un solo final

## Propósito y fuentes

Modernizar la apariencia del sistema con Tailwind CSS en lugar de AdminLTE 4 ([DEC-2026-11-26-01](../decisiones/DEC-2026-11-26-01.md)), alojar la UI dentro de cada contexto en `src/<Contexto>/UI/` ([DEC-2026-11-26-03](../decisiones/DEC-2026-11-26-03.md)), construir todas las pantallas con Livewire 4 sin JavaScript propio ([DEC-2026-11-26-04](../decisiones/DEC-2026-11-26-04.md)) y aplicar el principio de un solo inicio y un solo final ([DEC-2026-11-26-02](../decisiones/DEC-2026-11-26-02.md)). Fuente: indicaciones del usuario del 2026-11-26.

## Lenguaje y fronteras

La UI traduce la entrada HTTP y la salida HTML/JSON, y delega en los casos de uso de Application de su contexto. Los contextos y la ubicación de la UI compartida (layout, componentes comunes, entrada CSS) se definen en INI-002 y en [arquitectura](../arquitectura/README.md). Una pantalla no es por sí sola un contexto.

## Reglas y recorridos

- La apariencia sale solo de Tailwind CSS 4 (utilidades y tema con `@theme`). Sin AdminLTE, Bootstrap ni kits de terceros sin una nueva decisión.
- Toda pantalla interactiva es un componente Livewire 4 en `src/<Contexto>/UI/Livewire/`, que delega en los casos de uso. Sin JavaScript propio: ni `.js`, ni `<script>`, ni Alpine a mano.
- Conservar las rutas y los permisos. El aviso global `window.operacionesERP` se reemplaza por un equivalente Livewire con las mismas garantías: carga visible, éxito o error sin falsos positivos y bloqueo de doble envío.
- Un solo inicio y un solo final en el código nuevo o modificado: un `return` por función, al final; sin `exit`, `die`, `dd()`, `abort*()` ni `goto`; `throw` y `catch` permitidos (DEC-2026-11-26-05); lo no capturado termina en el manejador global.
- Accesibilidad mínima en cada pantalla migrada: contraste legible, foco visible y etiquetas en los formularios.

## Estado observado y límites

Observado el 2026-11-26: `package.json` ya declara `tailwindcss` `^4.0.0` y `@tailwindcss/vite` `^4.0.0`, y `vite.config.js` carga `tailwindcss()` con la entrada `resources/css/app.css`. Las pantallas actuales usan AdminLTE 4.10.0 desde `public/vendor/adminlte4/`. Las vistas están en `resources/views/` y los controladores en `app/`. Ningún contexto de `src/` tiene `UI/`. La interactividad usa JavaScript propio (`public/js/operaciones-erp.js`, `resources/js/app.js` y scripts en vistas) con AJAX. `composer.json` no incluye Livewire. Livewire 4.2.0 agregó soporte para Laravel 13 y permite registrar componentes fuera de `app/` con `Livewire::addNamespace()`. No se auditó todavía el cumplimiento de las reglas.

## Tareas

### [HECHO] UI-001 — Base visual Tailwind: tema, layout y componentes comunes

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-01, DEC-2026-11-26-03 y DEC-2026-11-26-04, mensajes del usuario del 2026-11-26
- **Contexto propietario:** UI compartida en src/Core/UI (DEC-2026-11-26-06)
- **Dependencias:** INI-002, UI-005
- **Alcance:** tema propio con @theme (colores, tipografía, espaciados), layout base autenticado y de invitado, navegación lateral y superior, y componentes Blade/Livewire comunes (botón, campo, tabla, tarjeta, modal, aviso) solo con utilidades de Tailwind; aviso global equivalente a operacionesERP hecho con Livewire, sin JavaScript propio
- **Fuera de alcance:** migrar las pantallas de cada contexto; retirar AdminLTE; cambiar rutas o contratos
- **Invariantes:** solo Tailwind CSS como fuente de estilos; sin JavaScript propio; un solo inicio y un solo final (DEC-2026-11-26-02) en todo PHP nuevo
- **Contratos y archivos previstos:** entrada CSS de Tailwind (hoy resources/css/app.css), layout y componentes Blade/Livewire en src/Core/UI, vite.config.js solo si cambia la entrada
- **Criterios de aceptación:** npm run build compila sin errores; una pantalla de muestra usa el layout nuevo sin cargar recursos de AdminLTE; revisión visual en escritorio y móvil; foco visible y contraste comprobados; el aviso Livewire muestra carga, éxito y error en una mutación real y bloquea el doble envío; ningún <script> ni .js propio agregado
- **Responsable:** Claude — chat session_01P8yBwfww8qKQeHq9yuuqp4
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-27
- **Próximo paso:** ninguno en esta tarea; UI-002 registra rutas y componentes por contexto y UI-003 migra las pantallas usando core::layouts.base y los componentes x-ui.*
- **Evidencia actual:** tomada el 2026-11-27 a pedido del usuario (reserva y liberación a mano en el plan). Decisión visual del usuario del 2026-11-27: paleta azul profesional (azul y grises slate) y tipografía del sistema (Segoe UI), sin fuentes externas. Entregado: tema con @theme en resources/css/app.css (colores marca, exito, peligro, advertencia e info; letra del sistema; foco visible global; @source ../../src); vite.config.js sin la fuente externa Instrument Sans (misma entrada). Layouts core::layouts.base (autenticado: menú lateral con details/summary y, en pantallas chicas, con el atributo HTML popover, sin JavaScript; barra superior con selector Ventas/Reparaciones y Salir; enlace Saltar al contenido) y core::layouts.invitado. Menú y permisos en Ventas\Core\UI\Navegacion\MenuNavegacion y ComposicionLayout (view composer), con las mismas secciones y reglas que el layout AdminLTE. Componentes anónimos x-ui.boton, campo, tabla, tarjeta, modal, aviso e icono en src/Core/UI/Views/components/ui. Aviso global Livewire Ventas\Core\UI\Livewire\AvisoGlobal (core.aviso-global: mensajes flash de sesión y evento aviso; el de éxito se cierra solo) y trait ConAvisos (avisa éxito solo si la operación terminó; DomainException e InvalidArgumentException muestran su mensaje; otro error se registra y muestra un mensaje genérico). Mutación real de muestra Ventas\Monedas\UI\Livewire\EditarNombreMoneda (monedas.editar-nombre-moneda) con confirmación en modal, sobre ActualizarMoneda. Pantalla de muestra core::muestra en /interfaz/muestra (core.muestra, permiso configuracion.monedas). Pruebas: tests/Feature/UI/BaseVisualTailwindTest.php (15 casos). npm install y npm run build sin errores (public/build/assets/app-Dexegjg2.css). Primera corrida: 345 pasadas y 1 falla de la prueba nueva (detectaba la palabra AdminLTE en los comentarios Blade; se corrigió la prueba para ignorar comentarios). php artisan test final: 346 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-001b.txt). Recorrido en el navegador integrado el 2026-11-27 con sesión del usuario: al elegir Euro se cargó su nombre; al confirmar Euro prueba UI-001 el botón quedó deshabilitado con indicador de carga, el segundo clic no tuvo efecto, apareció el aviso de éxito y el nombre cambió en la base; con la moneda principal apareció el aviso de error (role=alert) y no se modificó; el Euro se restauró a su nombre original. La página solo carga public/build/assets/app-*.css y public/vendor/livewire/livewire.js, sin recursos de AdminLTE ni Bootstrap y sin scripts en línea. Móvil 375x812: menú oculto, se abre con el botón y mide 288 px, sin desplazamiento horizontal. Escritorio 1280x800: menú lateral fijo visible y botón de menú oculto. Foco con Tab: contorno azul de 2 px en botones y anillo azul en campos. Contraste: textos slate-600 a slate-900 sobre blanco y blanco sobre azul 600 superan 4.5:1. Hallazgo fuera de alcance: public/js/inicio-dashboard.js (pantalla Inicio actual) produce errores de postMessage con origen null en la consola; queda para UI-003/UI-006. Ningún <script> ni .js propio agregado

### [HECHO] UI-002 — Registro de rutas, vistas y componentes Livewire por contexto desde src/<Contexto>/UI

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-03 y DEC-2026-11-26-04, mensajes del usuario del 2026-11-26
- **Contexto propietario:** composición de la aplicación
- **Dependencias:** INI-002, UI-005
- **Alcance:** punto de composición (service provider) que registre por contexto los namespaces de vistas (loadViewsFrom) y de componentes Livewire (Livewire::addNamespace) de src/<Contexto>/UI y cargue sus rutas (Route::livewire), más la convención de carpetas UI (Livewire, Views, Http solo si hace falta)
- **Fuera de alcance:** trasladar las pantallas existentes; reglas de negocio
- **Invariantes:** la UI depende de Application y no al revés; Domain/Application sin imports de Laravel ni Livewire; las rutas y los nombres de ruta existentes se conservan; un solo inicio y un solo final
- **Contratos y archivos previstos:** provider en app/Providers (composición, según el perfil laravel), bootstrap/providers.php, convención documentada en docs/arquitectura/README.md
- **Criterios de aceptación:** un contexto piloto resuelve un componente Livewire <livewire:contexto::nombre /> y una ruta Route::livewire desde src/<Contexto>/UI, con una prueba Livewire::test; php artisan route:list muestra las rutas sin duplicados; las pruebas existentes siguen en verde
- **Responsable:** Claude — chat session_01P8yBwfww8qKQeHq9yuuqp4
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-27
- **Próximo paso:** ninguno en esta tarea; UI-003 migra cada pantalla siguiendo la convención de docs/arquitectura/README.md
- **Evidencia actual:** tomada el 2026-11-27 a pedido del usuario (reserva y liberación a mano en el plan); piloto Monedas según INI-002 sección 8. UiServiceProvider (app/Providers, ya en bootstrap/providers.php) registra por cada contexto de su lista pública CONTEXTOS las vistas (loadViewsFrom), el namespace Livewire (Livewire::addNamespace con classNamespace Ventas\<Contexto>\UI\Livewire) y, si existe, src/<Contexto>/UI/rutas.php dentro del grupo web (salvo rutas en caché). Se quitaron los registros sueltos con Livewire::component: core::aviso-global, monedas::editar-nombre-moneda y sistema::prueba-livewire se resuelven por namespace, y los layouts, la muestra, la prueba de Livewire y sus pruebas usan esa sintaxis. Piloto: página Livewire Ventas\Monedas\UI\Livewire\Nombres (monedas::nombres, extiende core::layouts.base con title) en src/Monedas/UI/rutas.php con Route::livewire('/configuracion/monedas/nombres') nombre monedas.nombres y middleware de autenticación y permiso configuracion.monedas; compone <livewire:monedas::editar-nombre-moneda />. core::layouts.base acepta $title de las páginas Livewire. Convención documentada en docs/arquitectura/README.md (sección Convención de UI por contexto). Pruebas: tests/Feature/UI/RegistroUiPorContextoTest.php (namespaces de los 19 contextos, resolución por prefijo, página piloto con Livewire::test y assertSeeLivewire, ruta cargada desde el contexto, sin rutas duplicadas por método y URI, Domain/Application sin Livewire). php artisan test: 352 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-002.txt). php artisan route:list: 161 rutas, sin duplicados, GET|HEAD configuracion/monedas/nombres monedas.nombres con LivewirePageController (storage/logs/rutas-ui-002.txt). Recorrido en el navegador integrado el 2026-11-27: /configuracion/monedas/nombres carga con el layout Tailwind, título Nombres de monedas y Monedas marcado en el menú; al elegir Dólar se carga su nombre, la confirmación abre y Cancelar la cierra sin guardar; /interfaz/muestra, /sistema/livewire (contador 0 a 1) y /configuracion/monedas siguen funcionando. Las rutas y nombres existentes no cambiaron

### [HECHO] UI-003 — Migrar las pantallas de cada contexto a src/<Contexto>/UI con Tailwind

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-01, DEC-2026-11-26-03 y DEC-2026-11-26-04, mensajes del usuario del 2026-11-26
- **Contexto propietario:** cada contexto dueño de sus pantallas
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir cada pantalla de app/ y resources/views/ como componente Livewire en src/<Contexto>/UI/Livewire con los componentes de UI-001, reemplazando el AJAX y el JavaScript de la pantalla por acciones Livewire que invocan casos de uso; se dividirá en una tarea por contexto en INI-003
- **Fuera de alcance:** cambiar reglas de negocio o esquemas de base de datos
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; un solo inicio y un solo final en el código tocado
- **Contratos y archivos previstos:** src/<Contexto>/UI/**, eliminación de las vistas y controladores trasladados en resources/views/ y app/
- **Criterios de aceptación:** por contexto, pantallas Livewire sin referencias a AdminLTE ni <script> propio, pruebas Livewire::test y del contexto en verde, revisión visual registrada con capturas y sin pérdida de acciones respecto del inventario de docs/feedback-operaciones.md
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** las pantallas actuales usan AdminLTE 4.10.0; sin migrar. Referencia visual del usuario del 2026-11-27 para Nueva venta (solo visual, no funcional): [captura](informes/referencias/nueva-venta-referencia.png) de otro sistema propio; menú lateral a la izquierda, al centro cliente, código de barras, cantidad, descuento, precio, stock y botón Agregar sobre la lista de artículos, y a la derecha un panel fijo de cobro con medios de pago (Efectivo, Tarjeta de débito, Transferencia, Dividir pago), monto recibido, Requiere factura, vuelto, totales (original, descuentos, total final) y los botones Vaciar venta (F2) y Cobrar (F1); la captura usa tema oscuro con selector Tema. Rehacerla con Tailwind y los componentes x-ui, mejorada 2026-12-01: hecha por contexto en UI-008 a UI-024 y UI-026 (todas HECHO). En app/ solo quedan Jobs, Models, Providers y Support; en resources/views solo welcome.blade.php (de Laravel) y vendor/pagination; las pantallas viven en src/<Contexto>/UI. Recorridas a 1920x950 las 27 pantallas de los dos sistemas sin estilos rotos (UI-042). Suite 431 pasadas, 0 fallas (storage/logs/pruebas-ui004.txt).
### [HECHO] UI-004 — Retirar AdminLTE 4

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-01, mensaje del usuario del 2026-11-26; pedido del 2026-11-30 («sacar el de admin lte»)
- **Contexto propietario:** UI compartida
- **Dependencias:** UI-003
- **Alcance:** quitar public/vendor/adminlte4/, tools/adminlte4/ y las referencias restantes, y marcar docs/inicio-adminlte4.md como histórico
- **Fuera de alcance:** borrar documentación histórica o respaldos
- **Invariantes:** ninguna pantalla debe depender de AdminLTE antes del borrado; borrado confirmado por el usuario
- **Contratos y archivos previstos:** public/vendor/adminlte4/, tools/adminlte4/, docs/inicio-adminlte4.md
- **Criterios de aceptación:** una búsqueda de adminlte en src/, app/, resources/ y public/ (excepto lo histórico) no devuelve resultados; npm run build y las pruebas en verde; recorrido visual de todas las pantallas sin estilos rotos
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-11-30: con git rm se retiraron core::layouts.app, los componentes alerta-global, badge-tipo-stock, comprobante-flotante, impresion-directa, listado-ajax y tabla-encabezado-ordenable, public/js/operaciones-erp.js, public/js/inicio-*.js, public/css/inicio.css, public/vendor/adminlte4, tests/Js, StockController (alertas) y CuentasCorrientesController::vencidas con sus rutas. Login y acceso administrativo pasaron a core::layouts.invitado (sin Bootstrap CDN). encabezado-comercio-ventas se conserva (lo usan tickets, recibo y reportes). Suite: 388 pasadas, 0 fallas (storage/logs/pruebas-ui-026b.txt) 2026-12-01: `git rm -r -f tools/adminlte4` (el usuario); docs/inicio-adminlte4.md marcado como histórico; `git grep -il adminlte -- src app resources public routes tests` solo devuelve comentarios que dicen «sin AdminLTE» y pruebas que verifican que no esté; UbicacionUiTest comprueba que no existen public/vendor/adminlte4 ni tools/adminlte4. Suite 431 pasadas, 0 fallas (storage/logs/pruebas-ui004.txt).
### [HECHO] UI-005 — Instalar y configurar Livewire 4

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-04, mensaje del usuario del 2026-11-26 17:49
- **Contexto propietario:** composición de la aplicación
- **Dependencias:** ninguna
- **Alcance:** agregar livewire/livewire ^4 compatible con Laravel 13 (4.2.0 o posterior), publicar y ajustar config/livewire.php y comprobar que sus recursos cargan en el layout
- **Fuera de alcance:** migrar pantallas; instalar Flux u otros kits de componentes; Alpine escrito a mano
- **Invariantes:** composer.lock actualizado solo con Livewire y sus dependencias; sin JavaScript propio; la aplicación actual sigue funcionando
- **Contratos y archivos previstos:** composer.json, composer.lock, config/livewire.php
- **Criterios de aceptación:** composer show livewire/livewire informa 4.x; un componente de prueba renderiza y responde a una acción en el navegador; php artisan test en verde; ningún archivo .js propio agregado
- **Responsable:** Claude — chat session_01P8yBwfww8qKQeHq9yuuqp4
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-27
- **Próximo paso:** ninguno en esta tarea; Livewire queda disponible para UI-002 (registro por contexto con Livewire::addNamespace) y UI-003
- **Evidencia actual:** tomada el 2026-11-27 a pedido del usuario (reserva y liberación a mano en el plan: el agente no puede ejecutar roadmap.py ni comandos en la PC; el usuario ejecutó los comandos). composer require livewire/livewire instaló v4.4.10 (constraint ^4.4; la 4.2.0 quedó bloqueada por el aviso de seguridad PKSA-bgw4-5zmg-2njg) y composer show livewire/livewire informa * v4.4.10; composer.lock cambió solo con livewire/livewire. php artisan livewire:publish --config creó config/livewire.php (valores por defecto, sin ajustes). Componente de prueba Ventas\Sistema\UI\Livewire\PruebaLivewire con la vista sistema::livewire.prueba-livewire, registrado en UiServiceProvider con el alias sistema.prueba-livewire; pantalla /sistema/livewire (sistema.livewire, mismos middleware que el diagnóstico); @livewireStyles y @livewireScripts en core::layouts.app. Para cumplir InicioTest (todo script es un archivo local en public/) se publicó el JS de Livewire con php artisan livewire:publish --assets en public/vendor/livewire y se agregó vendor:publish --tag=livewire:assets a post-update-cmd de composer.json; es JavaScript de Livewire, no propio. Primera corrida: 331 pasadas y 1 falla (InicioTest, livewire.js no existía en public/); después de publicar los assets, php artisan test dio 332 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-005b.txt), incluida LivewireInstaladoTest (versión 4.x, render y acción, alias y recursos del layout). El usuario confirmó en el navegador que en /sistema/livewire el botón Sumar uno incrementa el contador sin recargar. Ningún .js propio agregado. Nota aparte: composer informó 39 avisos de seguridad en 10 paquetes ya instalados, fuera del alcance

### [HECHO] UI-006 — Eliminar el JavaScript propio

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-04, mensaje del usuario del 2026-11-26 17:49
- **Contexto propietario:** UI compartida
- **Dependencias:** UI-003
- **Alcance:** retirar public/js/operaciones-erp.js, el contenido propio de resources/js/app.js y los bloques <script> de las vistas, ya reemplazados por Livewire
- **Fuera de alcance:** el JavaScript que incluye Livewire; los atributos de Alpine para teclado y foco (DEC-2026-11-30-01); en los documentos imprimibles (ticket de venta, presupuesto, recibo, ticket de reparación y reporte) el window.print()/window.close() que abre el diálogo de impresión (DEC-2026-11-30-04, UI-032); borrar documentación histórica
- **Invariantes:** ninguna pantalla depende del JavaScript eliminado; borrado confirmado por el usuario
- **Contratos y archivos previstos:** resources/js/app.js y resources/views/welcome.blade.php (borrados), vite.config.js (sin entrada JS), src/Ventas/Application/NuevaVenta/RenderizarCarritoVenta.php (borrado, código viejo sin uso) y su registro en src/Ventas/Infrastructure/RegistroVentas.php, tests/Feature/UI/SinJavascriptPropioTest.php
- **Criterios de aceptación:** SinJavascriptPropioTest (sin archivos .js propios ni entrada JS en Vite; ningún <script ni evento en línea fuera de los documentos imprimibles, y en ellos solo imprimir o cerrar); npm run build y las pruebas en verde; recorrido de todas las pantallas sin errores en la consola
- **Responsable:** Claude — chat session_01P8yBwgW8stZ8NBLx5ar6JD
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-02: public/js/operaciones-erp.js ya no existía (UI-004). Búsqueda en todo el código (git grep, storage/logs/js-propio.txt): quedaban resources/js/app.js (vacío) y su entrada en Vite, welcome.blade.php (página de ejemplo de Laravel sin uso), RenderizarCarritoVenta (carrito viejo con onclick, sin uso) y los documentos imprimibles (excepción). Borrados con git rm; npm run build deja solo el CSS (79,8 KB → 62,4 KB: se fueron las clases que solo usaba welcome). Suite 434 pasadas, 0 fallas (pruebas-ui006.txt), incluida SinJavascriptPropioTest. Recorridas 25 pantallas de los dos sistemas en el navegador: cada una carga solo livewire.js y no hay errores en la consola.

### [HECHO] CAL-001 — Auditar un solo inicio y un solo final, y el JavaScript propio, en el código existente

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-02, mensaje del usuario del 2026-11-26
- **Contexto propietario:** calidad transversal
- **Dependencias:** ninguna
- **Alcance:** inventario, con archivo y línea y agrupado por contexto, de funciones con más de un return o con return fuera del final, y de usos de exit, die, dd(), abort*(), goto y break/continue de salida en src/ y app/ (throw se relevó y luego quedó permitido por DEC-2026-11-26-05); más el inventario de JavaScript propio (.js y <script>) en resources/ y public/; informe enlazado desde la tarea
- **Fuera de alcance:** corregir el código (cada corrección se planifica por contexto); vendor/
- **Invariantes:** la auditoría no modifica código; los casos dudosos (closures de una expresión, excepciones de librerías) se listan aparte para consultarlos
- **Contratos y archivos previstos:** informe en docs/plan-maestro/informes/CAL-001.md y verificador en docs/plan-maestro/informes/CAL-001-verificador.php
- **Criterios de aceptación:** informe con conteo por contexto y lista completa reproducible con el comando usado; incumplimientos de exit/die listados uno por uno; plan de corrección propuesto como tareas PROPUESTO
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno; seguir con CAL-003 y CAL-004 cuando el usuario las autorice
- **Evidencia actual:** [informe CAL-001](informes/CAL-001.md): 495 archivos de src/, app/ y routes/ (todos pasan php -l). Primera pasada: 195 hallazgos, de los cuales 186 eran throw. Por DEC-2026-11-26-05 (throw y catch permitidos) quedan 9 incumplimientos en 4 archivos: 1 función con dos return, 4 continue, 2 abort_unless y 2 exit. Comando reproducible: php docs/plan-maestro/informes/CAL-001-verificador.php src app routes, validado con casos positivos y negativos. El JavaScript propio está inventariado en UI-006. No se modificó código. El agente no pudo ejecutar roadmap.py claim porque no tiene terminal en la computadora del usuario

### [HECHO] CAL-002 — Verificador automático de las reglas en composer test

- **Capa:** SOLICITADO
- **Fuente:** propuesta del agente del 2026-11-26 derivada de DEC-2026-11-26-02; autorizada por el usuario el 2026-12-02 10:50 («continuar con leeme primero», que proponía CAL-002 como siguiente tarea)
- **Contexto propietario:** calidad transversal
- **Dependencias:** ninguna
- **Alcance:** prueba PHPUnit que recorre los tokens de src/ y app/ y falla ante más de un return por función, un return que no sea la última instrucción, exit, die, dd(), dump(), abort*() o goto (el JavaScript propio lo controla SinJavascriptPropioTest, UI-006)
- **Fuera de alcance:** dependencias nuevas; corregir el código existente
- **Invariantes:** el verificador cumple él mismo las reglas; no produce falsos verdes con archivos ilegibles
- **Contratos y archivos previstos:** tests/Feature/Calidad/UnSoloFinalTest.php; AGENTS.md
- **Criterios de aceptación:** detecta los casos de prueba positivos y negativos; integrado a composer test; documentado en AGENTS.md
- **Responsable:** Claude — chat session_01P8yBwh7FVQQYaVbfBs6RRi
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno
- **Evidencia actual:** tests/Feature/Calidad/UnSoloFinalTest.php usa PhpToken::tokenize con TOKEN_PARSE; asigna cada return a su función (closures, también las pasadas como argumento, y clases anónimas cuentan aparte); un archivo con error de sintaxis o ilegible es un hallazgo. composer test ya corre php artisan test, así que no hizo falta tocar composer.json. Regla documentada en AGENTS.md. Resultado del usuario del 2026-12-02 10:56 (storage/logs/pruebas-cal002.txt): 4 pasadas (5 aserciones), sin hallazgos en src/ ni app/

### [HECHO] CAL-003 — Corregir los 9 casos puntuales de un solo inicio y un solo final

- **Capa:** SOLICITADO
- **Fuente:** informe CAL-001 del 2026-11-26 y DEC-2026-11-26-02; autorizada por el usuario el 2026-11-26 18:13 («todo listo para seguir»)
- **Contexto propietario:** Auth, Configuracion, Reparaciones y herramientas de desarrollo
- **Dependencias:** CAL-001
- **Alcance:** reemplazar abort_unless en AccesoAdministrativoController y AccesoController por un throw explícito de HttpException 403 con el mismo mensaje (throw permitido por DEC-2026-11-26-05); reescribir GenerarTicketReparacion::horariosAtencion con un solo return y sin continue; reescribir src/Tools/lint_backups.php, un script de desarrollo que usaba exit y continue
- **Fuera de alcance:** throw y catch (permitidos por DEC-2026-11-26-05); cambiar permisos o textos visibles
- **Invariantes:** mismo comportamiento observable (403 con el mismo mensaje, mismo HTML de horarios); un solo inicio y un solo final
- **Contratos y archivos previstos:** app/Http/Controllers/Auth/AccesoAdministrativoController.php, app/Http/Controllers/Configuracion/AccesoController.php, src/Reparaciones/Application/GenerarTicketReparacion.php, src/Tools/lint_backups.php
- **Criterios de aceptación:** el verificador no informa hallazgos en el proyecto; las pruebas existentes (AccesoAdministrativoTest y las de Reparaciones) siguen en verde; hay pruebas nuevas para el 403 de ambos controladores y para horariosAtencion con JSON inválido, horarios válidos e inválidos
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** cambios copiados al proyecto el 2026-11-26 con los originales respaldados en .respaldos-kit/2026-11-26-cal-003/. En el espacio del agente (PHP 8.3.6, sin vendor) se verificó lo siguiente. El verificador da 0 hallazgos en los 498 archivos del proyecto y php -l pasa en todos. horariosAtencion produce resultados idénticos a la versión anterior en 3019 entradas (19 fijas y 3000 aleatorias, 510 con horarios). Las aserciones de la prueba unitaria nueva pasan de forma aislada. lint_backups.php detecta un archivo roto y uno correcto (ya no devuelve código de salida 1). Los 403 conservan código y mensaje porque abort_unless lanza internamente la misma HttpException. Pruebas nuevas: tests/Feature/Configuracion/AccesoDenegadoTest.php y tests/Unit/Reparaciones/HorariosAtencionTicketTest.php. Resultado del usuario del 2026-11-26 18:17 con php artisan test completo: pasaron AccesoDenegadoTest (2), HorariosAtencionTicketTest (3) y AccesoAdministrativoTest (2), sin regresiones (276 pasadas). La única falla fue de una prueba de AUTH-001, ajena a esta tarea. Quedan 1 deprecación y 1 omisión que ya existían

### [EXCLUIDO] CAL-004 — Migrar los throw propios a resultados de éxito o error, por contexto

- **Capa:** EXCLUIDO
- **Fuente:** DEC-2026-11-26-05 (throw y catch permitidos), mensaje del usuario del 2026-11-26 18:11; antes, propuesta derivada del informe CAL-001
- **Contexto propietario:** cada contexto con throw (Monedas 37, Backups 36, Clientes 16, Core 15, Presupuestos 13, Stock 10, Usuarios 10 y otros)
- **Dependencias:** CAL-001, INI-002
- **Alcance:** definir un tipo de resultado común del núcleo y migrar, contexto por contexto, los throw de Domain, Application e Infrastructure y los catch que dependen de ellos; se dividirá en una tarea por contexto en INI-003
- **Fuera de alcance:** excepciones de librerías o del motor, que se capturan en el adaptador; cambiar reglas de negocio
- **Invariantes:** mismas validaciones y mensajes; transacciones que se revierten igual que hoy ante un error; sin pérdida de registro de errores
- **Contratos y archivos previstos:** tipo de resultado en src/Core/Domain, casos de uso y adaptadores de cada contexto, controladores o componentes Livewire que consumen sus errores
- **Criterios de aceptación:** por contexto, el verificador sin throw propios, las pruebas del contexto en verde y pruebas nuevas para cada camino de error migrado
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno; excluida por DEC-2026-11-26-05
- **Evidencia actual:** el usuario confirmó que throw y catch están permitidos; los 186 throw existentes cumplen la regla y no se migran

### [HECHO] UI-007 — Trasladar los controladores y vistas actuales a src/<Contexto>/UI, un contexto por vez

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-26 18:30 («mover todas las carpetas UI a donde debería ir, probar el sistema y modificar para que todo quede funcionando; terminar uno, probar que funcione y continuar con el otro»), DEC-2026-11-26-03 y DEC-2026-11-26-06
- **Contexto propietario:** cada contexto; composición en app/Providers/UiServiceProvider.php
- **Dependencias:** INI-002
- **Alcance:** mover sin reescribir los controladores (app/Http/Controllers), requests y vistas (resources/views) a src/<Contexto>/UI/{Http,Views}, el layout y los componentes a src/Core/UI/Views y los middleware a su contexto; registrar las vistas con prefijo por contexto, actualizar las rutas y las pruebas que leen archivos; un contexto por vez, con la suite completa en verde antes de seguir
- **Fuera de alcance:** Livewire, Tailwind y retirar AdminLTE o el JavaScript (UI-001, UI-003 a UI-006); cambiar comportamiento, rutas o nombres de ruta
- **Invariantes:** mismas URL, nombres de ruta, permisos y HTML generado; la vista trasladada es byte a byte igual salvo las referencias a otras vistas; un solo inicio y un solo final
- **Contratos y archivos previstos:** app/Providers/UiServiceProvider.php, bootstrap/providers.php, routes/web.php, src/*/UI/**, tests que leen vistas o controladores, tests/Feature/UI/UbicacionUiTest.php
- **Criterios de aceptación:** por contexto, UbicacionUiTest en verde (vista resuelta desde src, ruta con el controlador nuevo, archivo viejo eliminado) y php artisan test completo sin fallas nuevas; al final, app/Http/Controllers y resources/views solo conservan lo que deba quedarse (vendor/pagination y welcome se revisan)
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** paso 1, Sistema, copiado al proyecto el 2026-11-26. Se creó UiServiceProvider (prefijo sistema), se trasladó SistemaController a src/Sistema/UI/Http/Controllers (namespace Ventas\Sistema\UI\Http\Controllers, vista sistema::diagnostico) y diagnostico.blade.php a src/Sistema/UI/Views (idéntica). Se ajustaron la ruta en web.php y la ruta del archivo en HerramientasSistemaTest, y se agregó tests/Feature/UI/UbicacionUiTest.php. Respaldo en .respaldos-kit/2026-11-26-ui-sistema/. php -l y el verificador de reglas sin hallazgos. Orden previsto: Sistema, Instalación, Backups, Estadísticas, Exportaciones, Inicio, Contactos, Usuarios, Auth y middleware, Configuración, Monedas, Clientes, Presupuestos, Cuentas corrientes, Stock, Productos, Reparaciones, Ventas y, al final, layout y componentes (Core/UI). Sistema terminado el 2026-11-26 18:38: después del git rm de los archivos viejos, php artisan test dio 282 pasadas, incluida UbicacionUiTest «sistema», más 1 deprecación y 1 omisión que ya existían. Paso 2, Instalación, copiado: InstalacionController en src/Instalacion/UI/Http/Controllers (ya no extiende la clase base vacía de app/) y la vista instalacion::index, idéntica a la original; respaldo en .respaldos-kit/2026-11-26-ui-instalacion/. Paso 3, Backups, copiado: BackupsController en src/Backups/UI/Http/Controllers (todavía usa App\Support\Jobs\EstadoJobStore; trasladarlo queda para ARQ-006) y la vista backups::index, idéntica a la original; ruta de lectura de la vista actualizada en HerramientasSistemaTest; respaldo en .respaldos-kit/2026-11-26-ui-backups/. El agente no puede ejecutar comandos en la computadora del usuario (las terminales solo admiten clics desde esta sesión); el usuario ejecuta los git rm y las pruebas, y el agente lee la salida desde storage/logs. Instalación y Backups terminados el 2026-11-26 18:46. Después del git rm de Instalación: 283 pasadas, con la única falla esperada (el caso backups de UbicacionUiTest, porque su archivo viejo todavía existía). Después del git rm de Backups: 284 pasadas y ninguna falla. Paso 4, Estadísticas, copiado: EstadisticasController en src/Estadisticas/UI/Http/Controllers y las vistas estadisticas::index (solo cambia el @include del panel) y estadisticas::panel (idéntica); StockGeneralGlobalTest importa el controlador nuevo y renderiza su vista; respaldo en .respaldos-kit/2026-11-26-ui-estadisticas/. Estadísticas terminado el 2026-11-26 18:50 con 286 pasadas y ninguna falla. Paso 5, Exportaciones, copiado: ExportacionesController en src/Exportaciones/UI/Http/Controllers y las vistas exportaciones::index y exportaciones::reporte, idénticas; respaldo en .respaldos-kit/2026-11-26-ui-exportaciones/. Exportaciones terminado el 2026-11-26 18:58 con 288 pasadas y ninguna falla. Paso 6, Inicio, copiado: InicioController en src/Inicio/UI/Http/Controllers y las vistas inicio::index, inicio::dashboard e inicio::componentes.*; se corrigió el include dinámico de los íconos; respaldo en .respaldos-kit/2026-11-26-ui-inicio/. Inicio terminado el 2026-11-26 19:03 con 292 pasadas y ninguna falla (UbicacionUiTest ahora acepta controladores invocables). Paso 7, Contactos, copiado: ContactosController en src/Core/Contactos/UI/Http/Controllers y la vista contactos::index; respaldo en .respaldos-kit/2026-11-26-ui-contactos/. Contactos terminado el 2026-11-26 19:05 con 293 pasadas y ninguna falla. Paso 8, Usuarios, copiado: UsuariosController en src/Core/Usuarios/UI/Http/Controllers y la vista usuarios::index; respaldo en .respaldos-kit/2026-11-26-ui-usuarios/. Paso 9, Auth, copiado a src (pruebas y git rm pendientes del usuario). Paso 10, Configuración, copiado a src (pruebas y git rm pendientes del usuario). Paso 11, Monedas, copiado a src (pruebas y git rm pendientes del usuario). Paso 12, Clientes, copiado a src (pruebas y git rm pendientes del usuario). Paso 13, Presupuestos, copiado a src (pruebas y git rm pendientes del usuario). Paso 14, Cuentas corrientes, copiado a src (pruebas y git rm pendientes del usuario). Paso 15, Stock, copiado a src (pruebas y git rm pendientes del usuario). Paso 16, Productos, copiado a src (pruebas y git rm pendientes del usuario). Paso 17, Reparaciones, copiado a src (pruebas y git rm pendientes del usuario). Paso 18, Ventas, copiado a src (pruebas y git rm pendientes del usuario). Pasos 9 a 18 (Auth, Configuración, Monedas, Clientes, Presupuestos, Cuentas corrientes, Stock, Productos, Reparaciones y Ventas) terminados el 2026-11-26 21:09 con 315 pasadas y ninguna falla; app/Http/Controllers quedó vacío (se borró la clase base Controller sin uso); pruebas JS adaptadas con tests/Js/vistas.mjs (47 pasadas). Paso 19, UI compartida, copiado: layout en src/Core/UI/Views/layouts (core::layouts.app) y los 7 componentes anónimos en src/Core/UI/Views/components, registrados con Blade::anonymousComponentPath; respaldo en .respaldos-kit/2026-11-26-ui-core/. UI compartida terminada el 2026-11-26 21:17 con 316 pasadas y ninguna falla (resources/views solo conserva vendor/pagination). Paso 20, middleware y requests, copiado: VerificarAutenticacionSistema y LoginRequest en src/Auth/UI/Http, VerificarPermisoSistema y VerificarPermisoRutaSistema en src/Core/Permisos/UI/Http/Middleware; rutas y pruebas actualizadas; respaldo en .respaldos-kit/2026-11-26-ui-middleware/. Middleware y requests terminados el 2026-11-26 21:20 con 317 pasadas y ninguna falla. Estado final: app/Http queda sin archivos (controladores, middleware y requests viven en src/<Contexto>/UI/Http) y resources/views solo conserva vendor/pagination (vista de Laravel); UbicacionUiTest cubre los 34 casos de vistas y controladores, la UI compartida y los middleware. Quedan fuera de esta tarea app/Jobs, app/Support y app/Models (ARQ-006)

### [HECHO] UI-008 — Migrar Configuración/Monedas a Livewire y Tailwind (primer contexto de UI-003)

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, mensaje del usuario del 2026-11-27 08:50
- **Contexto propietario:** Monedas
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir la pantalla /configuracion/monedas como componente Livewire en src/Monedas/UI/Livewire con los componentes x-ui: listado, alta con búsqueda en el catálogo internacional, edición, activar/desactivar y cambio de moneda principal con confirmación; ruta cargada desde src/Monedas/UI/rutas.php con el mismo URI y nombre; navegación sin recarga (marca spa en el menú); retirar el controlador, la vista y las rutas POST/PUT que solo usaba esa pantalla
- **Fuera de alcance:** cambiar reglas de negocio de Monedas, los casos de uso o el esquema; migrar otras pantallas
- **Invariantes:** mismas acciones y permisos (configuracion.monedas); escrituras por CrearMoneda, ActualizarMoneda y CambiarMonedaPrincipal; la moneda principal no se desactiva ni cambia su valor; sin JavaScript propio; un solo inicio y un solo final; nunca recargar la página
- **Contratos y archivos previstos:** src/Monedas/UI/Livewire, src/Monedas/UI/Views/livewire, src/Monedas/UI/rutas.php, routes/web.php, eliminación de src/Monedas/UI/Http/Controllers/MonedasController.php y src/Monedas/UI/Views/index.blade.php
- **Criterios de aceptación:** pruebas Livewire::test de alta, validación, edición, estado, catálogo y cambio de principal en verde; suite completa en verde; recorrido en el navegador sin recargas ni errores en la consola; sin referencias a AdminLTE ni <script> en la pantalla
- **Responsable:** Claude — chat session_01P8yBwfww8qKQeHq9yuuqp4
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-27
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** creada y tomada el 2026-11-27 a pedido del usuario (reserva a mano en el plan). Inventario de la pantalla anterior: tabla (nombre, código, símbolo, decimales, valor, principal, activo, editar), interruptor de estado por fila (deshabilitado en la principal), formulario de alta con autocompletado desde el catálogo internacional (hasta 30 sugerencias por nombre, código o símbolo), modal de edición (valor y estado bloqueados en la principal) y confirmación previa al cambio de moneda principal con el aviso de conversión de costos y precios. Implementado el 2026-11-27: Ventas\Monedas\UI\Livewire\GestionMonedas (monedas::gestion-monedas) en /configuracion/monedas (configuracion.monedas.index, permiso configuracion.monedas) desde src/Monedas/UI/rutas.php; se quitaron de routes/web.php las rutas index, store y update de Monedas; el usuario ejecutó git rm de MonedasController y monedas::index. Middleware persistente de Livewire para sesión y permisos. Pruebas tests/Feature/Monedas/GestionMonedasLivewireTest.php (10 casos); se quitaron los casos de la vista vieja de UbicacionUiTest y operaciones-erp.test.mjs. Recorrido en el navegador integrado: alta de CHF desde el catálogo (botón bloqueado mientras guarda, aviso de éxito), edición del símbolo, desactivación, código repetido rechazado, confirmación de moneda principal cancelada sin cambios, navegación desde el menú sin recarga y sin errores en la consola; quedó CHF inactivo como dato de prueba. Cierre del 2026-11-27: tras git rm de los archivos viejos y composer dump-autoload, php artisan test dio 361 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-009b.txt); node --test "tests/Js/*.test.mjs" dio 43 pasadas (storage/logs/pruebas-js-ui-009.txt). La primera corrida tuvo 2 fallas por class_exists sobre clases borradas que seguían en el classmap optimizado; las pruebas ahora comprueban que el archivo no exista. Peso medido de la página: 37 KB (la anterior de Clientes, sin migrar, pesa 96 KB)

### [HECHO] UI-009 — Migrar Configuración (acceso, funcionalidades y financiación) a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, mensaje del usuario del 2026-11-27 09:00 (migrar varias pantallas por tanda y volver los botones al estilo anterior)
- **Contexto propietario:** Configuración
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /configuracion/acceso, /configuracion/funcionalidades y /configuracion como componentes Livewire en src/Configuracion/UI/Livewire con los mismos URI, nombres y middleware; retirar AccesoController, FuncionalidadesController, ConfiguracionController::index/guardar y sus vistas; botones x-ui con el estilo compacto anterior (azul #0d6efd)
- **Fuera de alcance:** Configuración › Datos del negocio (/configuracion/ventas, con logo y horarios), que queda para otra tanda; reglas de negocio
- **Invariantes:** solo Sistema modifica acceso y funcionalidades; sin Sistema ni acceso local, acceso responde 403; Stock general no se desactiva con dependencias; si un guardado falla, los controles vuelven al valor guardado; sin JavaScript propio; nunca recargar la página
- **Contratos y archivos previstos:** src/Configuracion/UI/Livewire, src/Configuracion/UI/Views/livewire, src/Configuracion/UI/rutas.php, routes/web.php, ConfiguracionController, eliminación de AccesoController, FuncionalidadesController y las vistas acceso, funcionalidades e index
- **Criterios de aceptación:** AccesoDenegadoTest, FuncionalidadesGlobalesTest, StockGeneralGlobalTest y ConfiguracionLivewireTest en verde; suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBwfww8qKQeHq9yuuqp4
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-27
- **Próximo paso:** Datos del negocio (/configuracion/ventas) queda para la próxima tanda
- **Evidencia actual:** creada y tomada el 2026-11-27 a pedido del usuario. Componentes configuracion::acceso-instalacion, configuracion::funcionalidades y configuracion::financiacion; componente x-ui.interruptor; ConAvisos acepta clases de excepción cuyo mensaje se muestra (nunca errores de base de datos). Botones x-ui.boton con el estilo medido en la pantalla anterior (borde de 1 px, esquinas de 6 px, texto normal de 13 px, sin sombra; marca-600 #0d6efd). StockGeneralGlobalTest usa ahora el componente Financiacion en lugar del controlador; se quitaron los casos de las vistas viejas de UbicacionUiTest y operaciones-erp.test.mjs. Cierre del 2026-11-27: tras git rm de los archivos viejos y composer dump-autoload, php artisan test dio 361 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-009b.txt); node --test "tests/Js/*.test.mjs" dio 43 pasadas (storage/logs/pruebas-js-ui-009.txt). La primera corrida tuvo 2 fallas por class_exists sobre clases borradas que seguían en el classmap optimizado; las pruebas ahora comprueban que el archivo no exista. Recorrido en el navegador: Financiación cargó los valores reales, guardó sin cambios con aviso de éxito y sin recarga (27 KB); Acceso y Funcionalidades respondieron 403 a la sesión del usuario, que no es Sistema, igual que antes (cubierto por AccesoDenegadoTest y FuncionalidadesGlobalesTest). Aplicada DEC-2026-11-27-02: Acceso y Funcionalidades ya no guardan listas en su estado y esSistema es #[Locked]

### [HECHO] UI-010 — Migrar Clientes y Contactos a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensajes del usuario del 2026-11-27 09:00 a 09:14
- **Contexto propietario:** Clientes y Contactos
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /clientes y /contactos como componentes Livewire con los mismos URI, nombres y permisos; Clientes con listado paginado de a 25, búsqueda, filtro por estado, orden por columnas, alta, edición, estado y eliminación con confirmación, cada acción con su permiso (clientes.crear, editar, eliminar); Contactos con búsqueda incremental de hasta 10, alta, edición y desactivación con confirmación; retirar ClientesController, ContactosController, sus vistas y rutas JSON
- **Fuera de alcance:** Datos del negocio y Usuarios (siguiente tanda); reglas de negocio de Clientes y Contactos
- **Invariantes:** Consumidor Final no se edita ni elimina; un cliente con historial no se elimina; mismas reglas de documento duplicado; al cambiar el nombre completo, la última palabra pasa a ser el apellido; sin JavaScript propio; nunca recargar la página; pantallas livianas
- **Contratos y archivos previstos:** src/Clientes/UI/Livewire, src/Contactos/UI/Livewire, sus vistas y rutas.php, src/Core/UI/Livewire/ConPermisos.php, x-ui.encabezado-orden, routes/web.php
- **Criterios de aceptación:** ClientesContactosLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBwfww8qKQeHq9yuuqp4
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-27
- **Próximo paso:** ninguno en esta tarea; sigue Usuarios y Datos del negocio
- **Evidencia actual:** creada y tomada el 2026-11-27. Componentes clientes::gestion-clientes y contactos::gestion-contactos; trait ConPermisos (mismas reglas que el middleware VerificarPermisoSistema, por acción); el menú «Nuevo cliente» abre el alta con ?nuevo=1. Mejora menor: al editar un cliente se conservan celular, observaciones, condición comercial, límite de crédito y estado, que la pantalla anterior no reenviaba. La paginación se hace en el servidor sobre ListarClientes; paginar en la base queda como mejora. Cierre del 2026-11-27: recorrido en el navegador integrado: Clientes 38 KB (antes 96 KB) con resumen 3/3/0, búsqueda, edición guardada sin cambios y estado activado y vuelto a su valor, sin recargas; Contactos 37 KB con búsqueda de 10 resultados y orden por columna. Pedidos del usuario aplicados (DEC-2026-11-27-02 puntos 7 y 8): resumen, filtros y acciones en una línea y pantallas a todo el ancho. Se ajustaron ActualizacionParcialListadosTest (sin el caso de Clientes) y PresentacionVisualGlobalTest (vista nueva con PresentacionVisual::documento). Tras git rm y composer dump-autoload: php artisan test 364 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-010b.txt); node --test 41 pasadas (storage/logs/pruebas-js-ui-010.txt)

### [HECHO] UI-011 — Migrar Usuarios (con roles y permisos) a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-27 09:30
- **Contexto propietario:** Usuarios
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /usuarios como componente Livewire con el mismo URI, nombre y permiso; listado paginado de a 25 con búsqueda, filtro por estado y orden; alta y edición con rol existente o nuevo y permisos por módulo (solo los habilitados y delegables), opción de guardar los permisos en el rol; activar o desactivar; eliminar con confirmación; cambiar la contraseña propia; cada acción con su permiso (usuarios.crear, editar, eliminar); retirar UsuariosController, su vista y las rutas JSON
- **Fuera de alcance:** reglas de negocio de Usuarios, Roles y Permisos; pantalla propia de roles
- **Invariantes:** el usuario sistema no se desactiva; jerarquía de roles visible según ListarPanelUsuarios; sin JavaScript propio; nunca recargar la página; pantallas livianas
- **Contratos y archivos previstos:** src/Usuarios/UI/Livewire, su vista y rutas.php, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** UsuariosLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBwi4yrT84FEhPgKfR55
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea; sigue la tanda Sistema, Backups, Instalación, Exportaciones, Estadísticas, Presupuestos y Cuentas corrientes
- **Evidencia actual:** creada y tomada el 2026-11-27. 2026-11-28: componente usuarios::gestion-usuarios (listado paginado de a 25, búsqueda, filtro por estado, orden, alta y edición en modal con rol existente o nuevo y permisos por módulo, opción de guardar los permisos en el rol, estado, eliminación con confirmación y «Mi contraseña»), ruta en src/Usuarios/UI/rutas.php con el mismo URI, nombre y middleware; rutas JSON de usuarios y roles quitadas de routes/web.php; menú con spa. La pantalla anterior no ofrecía estado ni eliminación aunque existían las rutas: ahora están en la tabla. Pruebas nuevas UsuariosLivewireTest (base real en transacción, actor Sistema); UbicacionUiTest y operaciones-erp.test.mjs sin el caso de usuarios. Cierre del 2026-11-28: tras git rm y composer dump-autoload, php artisan test 373 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-011.txt); node --test 39 pasadas (se quitaron las 2 muestras de vistas viejas; storage/logs/pruebas-js-ui-011.txt). Recorrido en el navegador integrado a 1280x800: listado compacto a todo el ancho, 32 KB, edición abierta en modal con permisos por módulo y cerrada sin guardar, sin recargas; el menú lleva a Datos del negocio sin recargar

### [HECHO] UI-012 — Migrar Configuración › Datos del negocio a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-27 09:30
- **Contexto propietario:** Configuración
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /configuracion/ventas como componente Livewire con el mismo URI, nombre y permiso (configuracion.negocio): logo con subida de archivo de Livewire, vista previa, eliminación y adaptación monocromática; formato de impresión; país con moneda sugerida; datos del negocio con su interruptor de impresión; horarios (agregar, editar y quitar); pie del ticket; quitar ConfiguracionController::ventas y guardarVentas y su vista
- **Fuera de alcance:** la ruta de la imagen (configuracion.ventas.imagen) sigue en ConfiguracionController porque la usan los comprobantes; datos del negocio de Reparaciones
- **Invariantes:** mismas validaciones (formato, país, horarios, imagen JPG/PNG/WEBP hasta 5 MB); mismas claves guardadas; sin JavaScript propio; nunca recargar la página
- **Contratos y archivos previstos:** src/Configuracion/UI/Livewire/DatosNegocio.php, su vista, src/Configuracion/UI/rutas.php, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** DatosNegocioLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBwi4yrT84FEhPgKfR55
- **Fecha de inicio:** 2026-11-27
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea; subir un logo nuevo se probó solo en DatosNegocioLivewireTest (validación) y queda para cuando el usuario cambie su logo
- **Evidencia actual:** creada y tomada el 2026-11-27. 2026-11-28: componente configuracion::datos-negocio con WithFileUploads (vista previa con temporaryUrl, sin JavaScript propio), mismas validaciones y mismas claves ventas_comprobante_*; la imagen se copia a publico/assets/img/ventas_encabezado.<ext> como antes (el repositorio de archivos usa $_FILES y no sirve para subidas de Livewire). ConfiguracionController queda solo con imagenVentas. Mejora menor: un dato con «imprimir» apagado conserva su valor (antes se guardaba vacío porque el campo deshabilitado no se enviaba). Pruebas nuevas DatosNegocioLivewireTest con repositorio falso (no toca datos ni logo reales). Cierre del 2026-11-28: misma suite en verde. Recorrido: carga los datos reales con el logo, moneda sugerida, horarios en una línea (se corrigió el ancho tras la suite, solo clases), guardado sin cambios con aviso de éxito y sin recarga; página de 76 KB por la lista de países del catálogo

### [HECHO] UI-013 — Migrar Administrador › Diagnóstico del sistema a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Sistema
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /sistema/diagnostico como componente Livewire con el mismo URI, nombre y middleware (autenticación y backups.ver): estado general, comprobaciones en una línea, problemas actuales, incidentes históricos y detalle técnico plegado; «Actualizar» vuelve a dibujar sin recargar; retirar SistemaController y su vista
- **Fuera de alcance:** GenerarDiagnosticoSistema y PresentarDiagnosticoSistema sin cambios; prueba Livewire /sistema/livewire
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Sistema/UI/Livewire/Diagnostico.php, su vista, src/Sistema/UI/rutas.php, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componente sistema::diagnostico con la vista compacta (comprobaciones como etiquetas en una línea, sin tarjetas apiladas), ruta en src/Sistema/UI/rutas.php y menú con spa. Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-014 — Migrar Instalación guiada a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Instalación
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /instalacion como componente Livewire con el mismo URI y nombre, sin sesión como antes, con layout de invitado: verificar, crear bases y migrar; guardar el modo de Reparaciones; resultado en filas nombre/estado/mensaje con los textos técnicos ocultos; retirar InstalacionController, su vista, su JavaScript y las rutas POST instalacion.preparar e instalacion.modo
- **Fuera de alcance:** VerificarInstalacion y GuardarModoReparaciones sin cambios
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Instalacion/UI/Livewire/Instalacion.php, su vista, src/Instalacion/UI/rutas.php, routes/web.php
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componente instalacion::instalacion; avisa error o advertencia si la verificación los encuentra, como la evaluación anterior de estados anidados. Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-015 — Migrar Administrador › Backups a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Backups
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /backups como componente Livewire con el mismo URI, nombre y middleware: resumen en una línea, problemas, configuración (carpeta, automático, hora, zona, retención) con las mismas validaciones, crear backup, subir a Backblaze, listado con descarga y eliminación con confirmación en modal; cada mutación exige backups.crear como antes; retirar la vista, el JavaScript y las rutas JSON (configuración, listar, crear, backblaze, eliminar)
- **Fuera de alcance:** reglas de GestionarBackups y ConfiguracionBackups; la descarga sigue en BackupsController::descargar (un archivo grande no conviene por Livewire) y jobs.estado se conserva para las tareas en cola de Exportaciones
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Backups/UI/Livewire/Backups.php, su vista, src/Backups/UI/rutas.php, BackupsController, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componente backups::backups; la zona horaria pasó de una lista de unas 400 opciones a un campo de texto validado (pantalla liviana). Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-016 — Migrar Estadísticas › Análisis comercial a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Estadísticas
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /estadisticas como componente Livewire con el mismo URI, nombre y middleware: filtros (período, fechas personalizadas, ranking) en la dirección con #[Url], panel con resumen, evolución, formas de pago, comparación, día y horario, rankings, clientes, stock y cuentas corrientes; retirar EstadisticasController, sus vistas, su CSS y su JavaScript
- **Fuera de alcance:** ConsultarEstadisticas y sus consultas sin cambios
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Estadisticas/UI/Livewire/Estadisticas.php, su vista, src/Estadisticas/UI/rutas.php, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea; UI-020 rediseña Estadísticas con gráficos
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componente estadisticas::estadisticas; las alturas de las barras van en style porque dependen de los datos; resúmenes de stock y cuentas corrientes en una línea. Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-017 — Migrar Exportaciones › Centro de reportes a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Exportaciones
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /exportaciones como componente Livewire con el mismo URI, nombre y middleware: filtros (fechas, cliente, producto, lista de precios), catálogo de reportes con Imprimir (abre el reporte en otra pestaña), Excel (descarga) y la balanza Systel descargada desde una acción con el aviso de exportados y excluidos; retirar ExportacionesController::index, su vista, su CSS y su JavaScript
- **Fuera de alcance:** el reporte imprimible, el Excel, la balanza Systel y las tareas de exportación e importación siguen en ExportacionesController
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Exportaciones/UI/Livewire/CentroReportes.php, su vista, src/Exportaciones/UI/rutas.php, ExportacionesController, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componente exportaciones::centro-reportes; Imprimir ya no imprime directo con JavaScript: abre el reporte, que trae su botón Imprimir. Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-018 — Migrar Presupuestos a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Presupuestos
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /presupuestos (listado paginado de a 25 con búsqueda y orden, «Ver detalle» en modal, «Imprimir» abre el ticket) y /presupuestos/{id} como componentes Livewire con los mismos URI, nombres y middleware; retirar sus vistas, su JavaScript y las rutas JSON sin uso (buscar, clientes, productos) y las de alta, edición y baja que solo respondían «requiere caso de uso»
- **Fuera de alcance:** el ticket y el PDF siguen en PresupuestosController; crear presupuestos desde Nueva venta
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Presupuestos/UI/Livewire (GestionPresupuestos, DetallePresupuesto, ConDetallePresupuesto), sus vistas, src/Presupuestos/UI/rutas.php, PresupuestosController, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componentes presupuestos::gestion-presupuestos y presupuestos::detalle-presupuesto; el armado del detalle se trasladó sin cambios al trait ConDetallePresupuesto. Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-019 — Migrar Cuentas corrientes y Recibos a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-003, DEC-2026-11-27-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:02
- **Contexto propietario:** Cuentas corrientes
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir /cuentas-corrientes (cuotas pendientes paginadas de a 25 con búsqueda y orden, resumen en una línea, cobro en modal con forma de pago y tarjeta, enlace al recibo, cuentas vencidas en modal con marcar como leída y marcar todas) y /cuentas-corrientes/recibos (filtros, orden, paginado de a 25, Ver recibo y anulación con motivo) como componentes Livewire con los mismos URI, nombres y middleware; cobro y anulación exigen cuentascorrientes.pagos como antes; retirar sus vistas, su JavaScript y las rutas JSON (cliente, cuenta, saldo, cuotas, resumen, pago, anular, marcas de leída)
- **Fuera de alcance:** el recibo imprimible y la consulta de vencidas (la usa el aviso del menú del layout anterior) siguen en CuentasCorrientesController; reglas de pago y anulación
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; nunca recargar la página; pantallas livianas y compactas a todo el ancho; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/CuentasCorrientes/UI/Livewire (CuentasCorrientes, Recibos), src/CuentasCorrientes/UI/ConFormatoMonetario.php, sus vistas, src/CuentasCorrientes/UI/rutas.php, CuentasCorrientesController, routes/web.php, MenuNavegacion
- **Criterios de aceptación:** TandaHerramientasComercialLivewireTest y suite completa en verde; recorrido en el navegador sin recargas
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** Creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). 2026-11-28: componentes cuentas-corrientes::cuentas-corrientes y cuentas-corrientes::recibos; el listado anterior mostraba como máximo 20 cuotas (10 por página): ahora pagina todas de a 25. Tras cobrar, el recibo se abre con «Imprimir recibo» en otra pestaña en lugar de la impresión directa con JavaScript. Pruebas ajustadas: UbicacionUiTest, HerramientasSistemaTest, EstadisticasTest, ActualizacionParcialListadosTest, PresentacionVisualGlobalTest, ContextoMonetarioPresupuestoTest, AnulacionRecibosCuentaCorrienteTest y operaciones-erp.test.mjs (muestras de vistas viejas); prueba nueva tests/Feature/UI/TandaHerramientasComercialLivewireTest.php. php -l sin errores en el contenedor; cierre del 2026-11-28: tras git rm, composer dump-autoload y npm run build, php artisan test 377 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-019.txt; en la primera corrida fallaron 2 casos de StockGeneralGlobalTest que todavía usaban EstadisticasController y se pasaron a Livewire); node --test 35 pasadas (storage/logs/pruebas-js-ui-019.txt). Recorrido en el navegador integrado: las 7 pantallas cargan (30–65 KB) y sus acciones no recargan la página

### [HECHO] UI-020 — Rediseñar Estadísticas como tablero con gráficos Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-016, DEC-2026-11-26-01, DEC-2026-11-27-02, mensaje del usuario del 2026-11-28 19:36 («en estadísticas necesito diagramas, gráficos todos sacados de Tailwind… rediseñar toda la parte de estadísticas, completo y ordenado»)
- **Contexto propietario:** Estadísticas
- **Dependencias:** UI-016
- **Alcance:** rehacer la vista de /estadisticas como tablero ordenado: indicadores con tendencia y variación, evolución (línea y área de ventas con barras de facturación por moneda), dona de formas de pago, actual contra anterior, ventas por día de la semana y por hora, rankings con barras (productos, clientes), menor movimiento, stock con niveles y cuentas corrientes con barra de vencidas y próximas; geometría en src/Estadisticas/UI/GraficosEstadisticas.php
- **Fuera de alcance:** consultas y cálculos de ConsultarEstadisticas; librerías de gráficos
- **Invariantes:** gráficos con SVG y clases de Tailwind, sin JavaScript ni CSS propios (solo style para posiciones y alturas calculadas); mismos filtros en la dirección; pantalla liviana a todo el ancho
- **Contratos y archivos previstos:** src/Estadisticas/UI/GraficosEstadisticas.php, src/Estadisticas/UI/Livewire/Estadisticas.php, su vista, tests/Unit/Estadisticas/GraficosEstadisticasTest.php
- **Criterios de aceptación:** GraficosEstadisticasTest, EstadisticasTest y suite completa en verde; revisión visual tras npm run build
- **Responsable:** Claude — chat session_01P8yBweyPB444FZ77jUWfXz
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-28
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** creada y tomada el 2026-11-28 a pedido del usuario (reserva a mano en el plan). Tablero subido; GraficosEstadisticas probado en el contenedor (ejes redondeados 1/2/5/10, dona, semana y horas completas). Revisión visual en el navegador integrado a 1920 px sin textos fuera de su recuadro. Cierre del 2026-11-28: php artisan test 382 pasadas, 1 omitida y 1 deprecación ya existentes, ninguna falla (storage/logs/pruebas-ui-020.txt)

### [HECHO] UI-021 — Migrar Productos a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-004, DEC-2026-11-26-01, DEC-2026-11-27-01, DEC-2026-11-27-02, siguiente tanda acordada en el traspaso del 2026-11-28
- **Contexto propietario:** Productos
- **Dependencias:** UI-019
- **Alcance:** /productos como componente Livewire: listado paginado de a 25 con búsqueda, código, stock, estado, orden y precio de la lista elegida; alta y edición en modal con stock general o único, búsqueda de stock general (hasta 30), factor y precios por lista calculados en el servidor; estado y eliminación con confirmación. La lógica de ProductosController pasa sin cambios de reglas a src/Productos/UI/ProductosPantalla.php
- **Fuera de alcance:** casos de uso y repositorios de Productos, ListasPrecios y Stock
- **Invariantes:** mismo URI, nombre y middleware; permisos productos.ver, crear, editar y eliminar por acción; sin JavaScript propio; nunca recarga (spa en MenuNavegacion); todo el ancho, diseño compacto
- **Contratos y archivos previstos:** src/Productos/UI/ProductosPantalla.php, src/Productos/UI/Livewire/Productos.php, src/Productos/UI/Views/livewire/productos.blade.php, src/Productos/UI/rutas.php; se retiran ProductosController, su vista y sus rutas JSON
- **Criterios de aceptación:** ProductosStockLivewireTest, StockGeneralGlobalTest, CostoOperativoProductoTest, FormatoPorcentajeYBusquedaCodigoTest, ActualizacionParcialListadosTest y suite completa en verde; revisión visual tras npm run build
- **Responsable:** Claude — chat session_01P8yBwiU1SfjohZUPBDHjce
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-30
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** código subido el 2026-11-30; corrida del usuario (pruebas-ui-021.txt): 380 pasadas y 6 fallas por la función inexistente registrar_log y por transacciones anidadas en MySQLProductoRepository y MySQLStockRepository; corregido el 2026-11-30 con el trait Core\Infrastructure\Persistence\Mysql\ConTransaccionesPropias (respeta la transacción abierta por quien llama) y sin CREATE TABLE si la tabla de alertas ya existe. JS: 33 pasadas, 0 fallas Revisión en el navegador del 2026-11-30 a 1920 y 1280 px: sin textos fuera de su recuadro ni desplazamiento horizontal, navegación sin recargar; en Nueva venta se probó búsqueda, carrito y vista previa de cuotas (se ajustó el ancho del panel de cobro y del carrito para 1280). Segunda corrida (pruebas-ui-023.txt): 392 pasadas, 2 fallas en pruebas que aún esperaban las vistas viejas (GestionMonedasLivewireTest, PresentacionVisualGlobalTest), ya adaptadas; JS 9/9. Cierre del 2026-11-30: php artisan test 394 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes (storage/logs/pruebas-ui-024.txt).

### [HECHO] UI-022 — Migrar Stock a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-004, DEC-2026-11-26-01, DEC-2026-11-27-01, DEC-2026-11-27-02, siguiente tanda acordada en el traspaso del 2026-11-28
- **Contexto propietario:** Stock
- **Dependencias:** UI-021
- **Alcance:** /stock como componente Livewire: listado paginado de a 25 con búsqueda, tipo o alertas, estado y orden; alta y edición en modal (confirma el cambio de nombre de un stock general con productos), ajuste de cantidad con observación, estado (pregunta por los productos asociados de un stock general), eliminación y modal de alertas de stock bajo con marcar leída y marcar todas. La lógica de StockController pasa a src/Stock/UI/StockPantalla.php
- **Fuera de alcance:** casos de uso de Stock; el aviso de alertas del menú del diseño anterior (sigue con GET /stock/alertas hasta UI-004)
- **Invariantes:** mismo URI, nombre y middleware; permisos stock.ver, crear, editar, eliminar y stock.movimientos por acción; sin JavaScript propio; nunca recarga
- **Contratos y archivos previstos:** src/Stock/UI/StockPantalla.php, src/Stock/UI/Livewire/Stock.php, src/Stock/UI/Views/livewire/stock.blade.php, src/Stock/UI/rutas.php; StockController queda solo con alertas
- **Criterios de aceptación:** ProductosStockLivewireTest, PresentacionVisualGlobalTest y suite completa en verde; revisión visual tras npm run build
- **Responsable:** Claude — chat session_01P8yBwiU1SfjohZUPBDHjce
- **Fecha de inicio:** 2026-11-28
- **Última actualización:** 2026-11-30
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** código subido el 2026-11-30; misma corrección de las 6 fallas que UI-021 (ver allí) Revisión en el navegador del 2026-11-30 a 1920 y 1280 px: sin textos fuera de su recuadro ni desplazamiento horizontal, navegación sin recargar; en Nueva venta se probó búsqueda, carrito y vista previa de cuotas (se ajustó el ancho del panel de cobro y del carrito para 1280). Segunda corrida (pruebas-ui-023.txt): 392 pasadas, 2 fallas en pruebas que aún esperaban las vistas viejas (GestionMonedasLivewireTest, PresentacionVisualGlobalTest), ya adaptadas; JS 9/9. Cierre del 2026-11-30: php artisan test 394 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes (storage/logs/pruebas-ui-024.txt).

### [HECHO] UI-023 — Migrar Reparaciones, sus Datos del negocio y Equipos a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-004, DEC-2026-11-26-01, DEC-2026-11-27-01, DEC-2026-11-27-02, siguiente tanda acordada en el traspaso del 2026-11-28
- **Contexto propietario:** Reparaciones
- **Dependencias:** UI-022
- **Alcance:** /reparaciones, /reparaciones/configuracion y /reparaciones/equipos como componentes Livewire con la receta de UI-008 a UI-022; impresión de ticket en otra pestaña
- **Fuera de alcance:** casos de uso de Reparaciones
- **Invariantes:** mismos URI, nombres y middleware; permisos por acción; sin JavaScript propio; nunca recarga; al costado antes que abajo
- **Contratos y archivos previstos:** src/Reparaciones/UI/Livewire/*, sus vistas y rutas.php; se retiran ReparacionesController (salvo impresión), sus vistas y tests/Js/reparaciones-interfaz.test.mjs
- **Criterios de aceptación:** pruebas Livewire nuevas y suite completa en verde; revisión visual a 1920 y 1280 px
- **Responsable:** Claude — chat session_01P8yBwfSNsfvh4XDedHUyoH
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-11-30
- **Próximo paso:** ninguno en esta tarea
- **Evidencia actual:** código subido el 2026-11-30 (php -l sin errores, clases comparadas con el CSS compilado). Lógica del controlador en src/Reparaciones/UI/ReparacionesPantalla.php, con la misma auditoría; componentes Reparaciones (20 por página, el máximo de ListarReparaciones; alta y edición con autocompletado de cliente y equipo, historial, detalle, entrega, eliminación y ticket en otra pestaña), Configuracion y Equipos. ReparacionesController queda con ticket, imagen, métricas y salud; se retiraron las rutas JSON, incluidas las de adjuntos (la pantalla vieja no tenía acceso a ellas). Prueba nueva tests/Feature/UI/ReparacionesLivewireTest.php; adaptadas UbicacionUiTest y operaciones-erp.test.mjs Revisión en el navegador del 2026-11-30 a 1920 y 1280 px: sin textos fuera de su recuadro ni desplazamiento horizontal, navegación sin recargar; en Nueva venta se probó búsqueda, carrito y vista previa de cuotas (se ajustó el ancho del panel de cobro y del carrito para 1280). Segunda corrida (pruebas-ui-023.txt): 392 pasadas, 2 fallas en pruebas que aún esperaban las vistas viejas (GestionMonedasLivewireTest, PresentacionVisualGlobalTest), ya adaptadas; JS 9/9. Cierre del 2026-11-30: php artisan test 394 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes (storage/logs/pruebas-ui-024.txt).

### [HECHO] UI-024 — Migrar Nueva venta y Consultar ventas a Livewire y Tailwind

- **Capa:** SOLICITADO
- **Fuente:** UI-004, DEC-2026-11-26-01, DEC-2026-11-27-01, DEC-2026-11-27-02, referencia visual docs/plan-maestro/informes/referencias/nueva-venta-referencia.png
- **Contexto propietario:** Ventas
- **Dependencias:** UI-022
- **Alcance:** /ventas/nueva con panel de cobro a la derecha, /ventas y el detalle de venta como componentes Livewire
- **Fuera de alcance:** casos de uso de Ventas y comprobantes
- **Invariantes:** mismos URI, nombres y middleware; permisos por acción; sin JavaScript propio; nunca recarga; autocompletados de hasta 30
- **Contratos y archivos previstos:** src/Ventas/UI/Livewire/*, sus vistas y rutas.php; se retiran las vistas viejas y tests/Js/nueva-venta-pos.test.mjs
- **Criterios de aceptación:** pruebas Livewire nuevas y suite completa en verde; revisión visual a 1920 y 1280 px
- **Responsable:** Claude — chat session_01P8yBwfSNsfvh4XDedHUyoH
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** código subido el 2026-11-30 (php -l sin errores, clases comparadas con el CSS compilado). Lógica en src/Ventas/UI/NuevaVentaPantalla.php; NuevaVenta con carga por código (cantidad*código y Enter), búsqueda de hasta 20 productos, carrito editable y panel de cobro a la derecha con vista previa de cuotas calculada con CalculadoraFinanciacionVenta; ConsultarVentas (10 por página del caso de uso) y DetalleVenta; Imprimir abre ventas.imprimir?auto_print=1 en otra pestaña. NuevaVentaController queda solo con imprimir. Sin ventanas flotantes ni atajos de teclado F1/F2 (no hay JavaScript propio). Prueba nueva tests/Feature/UI/VentasLivewireTest.php; adaptadas UbicacionUiTest, ActualizacionParcialListadosTest y operaciones-erp.test.mjs Revisión en el navegador del 2026-11-30 a 1920 y 1280 px: sin textos fuera de su recuadro ni desplazamiento horizontal, navegación sin recargar; en Nueva venta se probó búsqueda, carrito y vista previa de cuotas (se ajustó el ancho del panel de cobro y del carrito para 1280). Segunda corrida (pruebas-ui-023.txt): 392 pasadas, 2 fallas en pruebas que aún esperaban las vistas viejas (GestionMonedasLivewireTest, PresentacionVisualGlobalTest), ya adaptadas; JS 9/9. Cierre del 2026-11-30: php artisan test 394 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes (storage/logs/pruebas-ui-024.txt). Rediseño del 2026-11-30 con la referencia de Vero Mercería y DEC-2026-11-30-01: cliente y código arriba, panel de cobro a la derecha a todo el alto, Tab con el código vacío abre el listado (pestañas Por nombre/código/código de barras según los datos que hay; no existen proveedor ni marca), flechas, letra que ubica, Enter elige; F1 abre la confirmación con monto recibido (vacío = justo) y vuelto; F2 vacía; Esc cierra; el foco vuelve al código. Probado en el navegador solo con teclado (sin confirmar ventas). 2026-12-01 18:21: el usuario confirmó una venta y una reparación reales con el diálogo de impresión. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).
### [HECHO] UI-025 — Manejo con teclado y foco en todas las pantallas

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 («lo mismo en todas las pestañas del sistema»; 16:46: «el sistema debería poder usarse en todos lados sin el mouse»), DEC-2026-11-30-01, DEC-2026-11-30-04
- **Contexto propietario:** Core
- **Dependencias:** UI-024
- **Alcance:** foco al abrir cada pantalla en el campo con autofocus o el primero (buscador en listados), al aparecer un formulario o ventana, al cerrarla y en el primer campo con error; Esc cierra ventanas; resuelto en el layout base, x-ui.modal y el evento enfocar
- **Fuera de alcance:** casos de uso y reglas de negocio
- **Invariantes:** solo atributos de Alpine para teclado y foco; sin archivos .js ni <script> en las vistas; nunca recarga
- **Contratos y archivos previstos:** src/Core/UI/Views/layouts/base.blade.php, src/Core/UI/Views/components/ui/{modal,campo}.blade.php y vistas con autofocus
- **Criterios de aceptación:** recorrido de cada pantalla sin mouse en el navegador; BaseVisualTailwindTest::test_foco_e_impresion_directa; suite completa en verde
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** layout base con foco automático (morph.added/removed de Livewire), Esc en x-ui.modal (wire:keydown.escape), autofocus en el primer campo de los formularios principales. 2026-12-01/02 (12.º chat): foco inicial auditado en las 23 pantallas de los dos sistemas (listados → fila marcada; altas → primer campo; Datos del negocio ya no cae en el input oculto del logo); Enter en una fila aprieta su botón [data-abrir]; el foco pedido por el servidor (enfocar) ya no lo pisa la ventana que se cierra; Nueva venta probada entera con teclado (Tab, ↑↓, Enter, F4, Escape, F12). Suite 431 pasadas, 0 fallas (pruebas-ui025.txt). 2026-12-02: Nueva reparación con teclado (F4 vacío marca en rojo y enfoca el primero; F4 abre la confirmación con foco adentro; Escape vuelve; F12 pregunta y Enter vacía con foco en Cliente). Arreglado en base.blade.php: después de una acción (Guardar, F4…) el cursor va al primer campo en rojo aunque esos errores ya estuvieran (antes, si el error ya estaba, el foco quedaba donde estaba). Probados con teclado y error: Editar cliente, Ajustar stock, Cobrar cuota y Entregar reparación (el foco va al campo en rojo; Escape cierra y vuelve a la fila). Menú lateral (Enter abre la sección, Tab al enlace, Enter navega) y selector de sistema (Enter lleva al Inicio de Reparaciones). Auditoría de Tab en todas las pantallas: sin tabindex positivos ni controles ocultos que se lleven el foco. Suite con el último cambio: 431 pasadas, 0 fallas (pruebas-ui025b.txt). «Pendientes» del menú de Reparaciones = En reparación (confirmado por el usuario el 2026-12-02; ?estado=PENDIENTE ya redirige a EN_REPARACION)

### [HECHO] UI-026 — Inicio en Livewire y Tailwind, sin AdminLTE

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 («solo falta visualmente el inicio … buscar un inicio moderno, sacar el de admin lte, siempre proporcionar los tamaños con los datos»)
- **Contexto propietario:** Inicio
- **Dependencias:** UI-001, UI-005
- **Alcance:** reemplazar InicioController, el iframe con AdminLTE 4 y Chart.js por el componente Livewire inicio::inicio con el mismo caso de uso ConsultarInicio: saludo y accesos en una línea, indicadores, barras de 7 días con alto proporcional y actividad reciente al costado
- **Fuera de alcance:** cambiar los indicadores o sus consultas
- **Invariantes:** mismos permisos y mismos datos; mismo URI y nombre de ruta (/inicio, inicio.index)
- **Contratos y archivos previstos:** src/Inicio/UI/Livewire/Inicio.php, src/Inicio/UI/Views/livewire/inicio.blade.php, src/Inicio/UI/rutas.php, tests/Feature/Inicio/InicioTest.php
- **Criterios de aceptación:** sin adminlte, bootstrap, iframe ni Chart.js en /inicio; barras proporcionales; ningún texto fuera de su recuadro a 1920 y 1280; suite en verde
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-11-30
- **Próximo paso:** ninguno
- **Evidencia actual:** 2026-11-30: suite 388 pasadas, 0 fallas (storage/logs/pruebas-ui-026b.txt), incluida InicioTest::test_inicio_en_livewire_y_tailwind_sin_adminlte (barra de 3 ventas = 120 px, de 1 venta = 40 px). Revisado en el navegador a 1920x950 y 1280x800: ningún texto fuera de su recuadro y foco inicial en «Nueva venta»

### [HECHO] UI-027 — Cuadros del Inicio que abren su listado ya filtrado

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 09:26 («apreto arriba del rectángulo de activos, se me va al listado de activos … siempre respetando los permisos»)
- **Contexto propietario:** Inicio y Reparaciones
- **Dependencias:** UI-026, ARQ-010
- **Alcance:** en el Inicio de Ventas, Ventas del día y Unidades abren Consultar ventas con la fecha de hoy, Importe y Ganancia abren Estadísticas de hoy y Stock crítico abre Stock con Alertas; en el Inicio de Reparaciones, cada cuadro y cada barra abre el listado con ese estado; se quita el acceso «Pendientes» (el estado no existe)
- **Fuera de alcance:** cambiar los listados o sus filtros
- **Invariantes:** el cuadro solo es enlace si el usuario tiene el permiso del listado; sin JavaScript propio; nunca recarga (wire:navigate)
- **Contratos y archivos previstos:** src/Inicio/Application/ConsultarInicio.php, src/Inicio/Infrastructure/RutasInicio.php, src/Inicio/UI/Views/livewire/inicio.blade.php, src/Reparaciones/UI/Livewire/Inicio.php, src/Reparaciones/UI/Views/livewire/inicio.blade.php, tests/Feature/Inicio/InicioTest.php
- **Criterios de aceptación:** InicioTest verifica los tres enlaces; prueba en el navegador de cada cuadro; suite en verde
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: probado en el navegador integrado cada cuadro de los dos Inicio. Ventas: «Ventas del día» y «Unidades vendidas» → /ventas con la fecha de hoy; importe y ganancia → /estadisticas?periodo=hoy; «Stock crítico» decía 13 (contaba productos, también de stock asociado) y el listado filtrado mostraba 7: ahora cuenta los stocks con alerta (situacionStock.bajo_minimo) y muestra 7 = 7; la última venta abría una página aparte y ahora abre /ventas?ver=ID con el detalle en ventana sobre el listado (foco en Imprimir, Escape cierra). Reparaciones: Activas 9 → 9 filas, En reparación 4 → 4, Entregadas 4 → ?estado=ENTREGADO (ya no se convierte en TERMINADAS) → 4, Sin solución 0 → vacío. Pruebas nuevas o ajustadas: VentasLivewireTest::test_ver_en_la_direccion_abre_el_detalle_flotante, InicioTest (url ?ver=7), ReparacionesLivewireTest::test_el_menu_pendientes_y_terminadas_filtra_por_estado 2026-12-02: cerró ARQ-010 (dependencia); suite 431 pasadas, 0 fallas (pruebas-arq010.txt).

### [HECHO] UI-028 — Nueva reparación en la misma página y compacta

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 16:06 («que deje de ser flotante, se abra normalmente … lo que entra en una línea va todo ahí»)
- **Contexto propietario:** Reparaciones
- **Dependencias:** UI-023
- **Alcance:** el alta y la edición de reparaciones dejan de ser un modal: se muestran en lugar del listado, con cliente y equipo en una línea, estado e importes en otra y los textos lado a lado; el aviso de guardado pasa a un renglón
- **Fuera de alcance:** historial, entrega y eliminación (siguen en ventanas chicas)
- **Invariantes:** mismos casos de uso y permisos; sin JavaScript propio
- **Contratos y archivos previstos:** src/Reparaciones/UI/Views/livewire/reparaciones.blade.php, tests/Feature/UI/ReparacionesLivewireTest.php
- **Criterios de aceptación:** ReparacionesLivewireTest::test_nueva_reparacion_no_es_flotante; suite en verde; revisión en el navegador
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno
- **Evidencia actual:** suite 404 pasadas, 0 fallas (storage/logs/pruebas-ui-028.txt). 2026-11-30: probado en el navegador integrado: Nueva reparación se abre en la página, en lugar del listado, sin ventana; a 1920x950 y 1280x800 mide lo mismo que la pantalla

### [HECHO] UI-029 — Impresión directa, obligatorios en rojo y vuelta a nueva venta o reparación

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-30-04 (pedido del usuario del 2026-11-30 16:46)
- **Contexto propietario:** Core, Ventas, Reparaciones, Productos, Stock
- **Dependencias:** UI-024, UI-028
- **Alcance:** marco invisible x-ui.imprimir que abre el diálogo de impresión al terminar una venta o una reparación nueva; volver a una venta o reparación nueva con foco; obligatorios con asterisco y error en rojo sin aviso flotante (ConObligatorios, lang/es/validation.php, x-ui.campo obligatorio, sin required del navegador); selector de sistema al Inicio
- **Fuera de alcance:** impresión automática de presupuestos y de ediciones
- **Invariantes:** mismos casos de uso; los avisos de éxito y de reglas de negocio siguen como aviso global
- **Contratos y archivos previstos:** src/Core/UI/Livewire/ConObligatorios.php, src/Core/UI/Views/components/ui/imprimir.blade.php, lang/es/validation.php, app/Providers/AppServiceProvider.php, src/Reparaciones/UI/*, src/Ventas/UI/Livewire/NuevaVenta.php y su vista, src/Productos/UI/Livewire/Productos.php, src/Stock/UI/Livewire/Stock.php
- **Criterios de aceptación:** ReparacionesLivewireTest (sin aviso con obligatorios vacíos, imprimirUrl y nueva reparación con foco), BaseVisualTailwindTest; prueba real de una venta y una reparación con el diálogo de impresión
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** storage/logs/pruebas-ui-029.txt — 405 pasadas, 0 fallas 2026-12-01 18:21: el usuario confirmó una venta y una reparación reales con el diálogo de impresión. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).
### [HECHO] UI-030 — Nueva reparación con la disposición de Nueva venta

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 17:03
- **Contexto propietario:** Reparaciones
- **Dependencias:** UI-028, UI-029
- **Alcance:** alta y edición de reparación con datos a la izquierda y panel de confirmación a la derecha (estado, ingreso, precio, seña, saldo); Confirmar con F1 y Cancelar con F2, cada uno con su modal de confirmación (F1/F2 de nuevo o Enter confirman, Esc vuelve); Esc cierra sugerencias o pide cancelar; todo usable sin mouse
- **Fuera de alcance:** cambios en los casos de uso de Reparaciones
- **Invariantes:** mismos permisos; obligatorios en rojo sin aviso flotante; al confirmar una nueva se imprime y queda otra vacía con foco en Cliente
- **Contratos y archivos previstos:** src/Reparaciones/UI/Livewire/Reparaciones.php, src/Reparaciones/UI/Views/livewire/reparaciones.blade.php, tests/Feature/UI/ReparacionesLivewireTest.php
- **Criterios de aceptación:** ReparacionesLivewireTest (test_f1_pide_confirmar_y_f2_pide_cancelar y alta por pedirConfirmar); prueba en el navegador a 1920 y 1280
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** storage/logs/pruebas-ui-031.txt — pruebas de UI-030 pasadas. 2026-11-30: probado en el navegador integrado: a 1920x950 y 1280x800 mide lo mismo que la pantalla y el foco queda en Cliente; F1 vacío marca en rojo Cliente, Teléfono, Marca y Modelo sin modal; F1 completo abre «Confirmar reparación» con foco en Confirmar y Esc vuelve con los datos; F2 pide descartar y F2 otra vez deja la reparación vacía con foco en Cliente. No se guardó una reparación real (cubierto por ReparacionesLivewireTest) 2026-12-01 18:21: el usuario confirmó una venta y una reparación reales con el diálogo de impresión. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).
### [HECHO] UI-031 — Pantallas comunes en cada sistema, configuración de Reparaciones, Diagnóstico y Backups claros

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-30-05 (pedido del usuario del 2026-11-30 17:12)
- **Contexto propietario:** Core, Reparaciones, Sistema, Backups, Auth
- **Dependencias:** ARQ-010, UI-030
- **Alcance:** menú del sistema activo en pantallas comunes (sesión sistema_activo); configuración de Reparaciones con Usuarios, Acceso y Datos del negocio; «Usar datos de Ventas»; sin Monedas en Reparaciones; Funcionalidades fuera del menú y la cuenta sistema al Inicio; Diagnóstico y Backups en cuadros sin detalle técnico; diagnóstico sin fallar con solo Ventas
- **Fuera de alcance:** borrar la pantalla Funcionalidades; copiar la imagen del encabezado
- **Invariantes:** mismos permisos y rutas; ningún sistema importa código del otro
- **Contratos y archivos previstos:** src/Core/UI/Navegacion/*, src/Auth/Application/ResolverRutaInicial.php, src/Auth/UI/Http/Controllers/AccesoAdministrativoController.php, src/Reparaciones/UI/Livewire/Configuracion.php y vista, src/Sistema/UI/Livewire/Diagnostico.php y vista, src/Sistema/Application/GenerarDiagnosticoSistema.php, src/Backups/UI/Views/livewire/backups.blade.php
- **Criterios de aceptación:** SistemasSeparadosTest (comunes quedan en el sistema, solo Reparaciones, menú de configuración), InicioTest, AccesoAdministrativoTest, ConfiguracionLivewireTest; revisión en el navegador
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** storage/logs/pruebas-ui-031.txt — 408 pasadas, 1 falla (HerramientasSistemaTest esperaba los textos viejos de Diagnóstico; corregida). 2026-12-01: suite 416 pasadas (pruebas-ui-038.txt). Probado en el navegador integrado a 1920x950: desde Reparaciones, Diagnóstico y Backups muestran el menú de Reparaciones; Diagnóstico «7 de 8 áreas correctas» en cuadros y qué hacer solo en Backups; Backups en cuadros con avisos cortos (se simplificaron: «No hay backups en la carpeta…», «El backup automático no está funcionando…», sin el aviso repetido); Reparaciones › Datos del negocio con «Usar datos de Ventas» copia CUIT, dirección y demás de Ventas sin guardar; Monedas solo en el menú de Ventas; «Terminadas» del menú de Reparaciones usa ?estado=TERMINADAS (entregadas y sin solución) 2026-12-02: cerraron ARQ-010 y UI-030 (dependencias); con solo Reparaciones, Configuración = Usuarios, Acceso y Datos del negocio sin «Usar datos de Ventas». Suite 431 pasadas, 0 fallas (pruebas-arq010.txt).

### [HECHO] UI-032 — Imprimir y ver detalles en la misma ventana

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 17:32 («cuando se apreta ticket no abrir otra ventana, abrir el centro de impresiones de Chrome sobre la misma … en ventas ver detalles en la misma ventana flotante»)
- **Contexto propietario:** Core, Reparaciones, Ventas, Presupuestos, CuentasCorrientes
- **Dependencias:** UI-028
- **Alcance:** trait ConImpresion + x-ui.imprimir con vez; Ticket, Reimprimir, Imprimir y Recibo abren el diálogo de impresión en la misma ventana (marco invisible); Consultar ventas muestra el detalle en una ventana flotante (parcial ventas::livewire.partes.detalle-venta); recibo con ?imprimir=1
- **Fuera de alcance:** reportes del Centro de reportes (siguen en otra pestaña)
- **Invariantes:** las direcciones las arma el servidor; mismos permisos de las rutas de documentos
- **Contratos y archivos previstos:** src/Core/UI/Livewire/ConImpresion.php, src/Core/UI/Views/components/ui/imprimir.blade.php, componentes y vistas de Reparaciones, Ventas, Presupuestos y CuentasCorrientes, CuentasCorrientesController::recibo
- **Criterios de aceptación:** VentasLivewireTest (sin _blank, detalle flotante, imprimirUrl/imprimirVez), ReparacionesLivewireTest (imprimirTicket); prueba real en Chrome
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno
- **Evidencia actual:** 2026-11-30: suite 410 pasadas y 1 falla (storage/logs/pruebas-ui-032.txt); la falla era AnulacionRecibosCuentaCorrienteTest, que buscaba el enlace viejo al recibo: ahora afirma el botón imprimirRecibo. Probado en el navegador integrado: Consultar ventas abre el detalle en ventana flotante, Escape la cierra, Imprimir carga ventas/1659/imprimir?auto_print=1 en la misma pestaña; Ticket de Reparaciones carga reparaciones/34/ticket?imprimir=1 en la misma pestaña; Usuarios entrando desde Reparaciones muestra el menú de Reparaciones. 2026-12-01: dependencia cambiada de UI-029 a UI-028: el marco x-ui.imprimir que usa ya está hecho y probado; lo que falta de UI-029 (una venta y una reparación reales) no afecta a esta tarea

### [HECHO] UI-033 — Elegir cuántas filas ver al pie de cada tabla

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 17:57 («poner al pie de la tabla cuantos datos quiero ver, en todas las tablas, predeterminado siempre 10, poner que se pueda ver 5, 15, 20, 25»)
- **Contexto propietario:** Core, Ventas, Reparaciones, Stock, Productos, Clientes, Usuarios, CuentasCorrientes, Presupuestos, Backups, Monedas
- **Dependencias:** UI-032
- **Alcance:** trait ConPorPagina (propiedad porPagina en la dirección, 10 de entrada, cualquier otro valor vuelve a 10) y componente x-ui.paginacion («Ver 5/10/15/20/25» y Anterior/Página/Siguiente) en todos los listados; Backups y Monedas pasan a tener páginas; ConsultarVentas y ListarReparaciones reciben por_pagina (tope 25)
- **Fuera de alcance:** tableros (Inicio, Estadísticas, Inicio de Reparaciones), Diagnóstico, renglones de Nueva venta y detalles, búsqueda de Contactos (hasta 10 resultados)
- **Invariantes:** mismos filtros y orden; cambiar la cantidad vuelve a la página 1
- **Contratos y archivos previstos:** src/Core/UI/Livewire/ConPorPagina.php, src/Core/UI/Livewire/PorPagina.php, src/Core/UI/Views/components/ui/paginacion.blade.php, componentes y vistas de los listados
- **Criterios de aceptación:** ClientesContactosLivewireTest (arranca en 10, 5, 15, 99 vuelve a 10; todos los listados con x-ui.paginacion); suite en verde; prueba en el navegador
- **Responsable:** Claude — chat session_01P8yBwipnMregFCPoghAFXT
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-11-30
- **Próximo paso:** ninguno
- **Evidencia actual:** 2026-11-30: probado en el navegador integrado: Consultar ventas arranca en 10 y con 5 muestra 5 filas y «Página 1 de 5» sin recargar (?porPagina=5); Reparaciones con 25; Backups y Monedas muestran el pie con 10; suite 413 pasadas, 0 fallas (storage/logs/pruebas-ui-033.txt)

### [HECHO] UI-034 — Altas y ediciones en la página, sin ventanas flotantes

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-30 18:08 («sacar todas las ventanas flotantes para cargar productos y demás … hacerlo normal en una pestaña … los flotantes dejar para confirmaciones e impresiones … conservar siempre el foco en la primera caja … ordenar todo lo máximo en forma horizontal que no tenga que desplazarme hacia abajo … Chrome al 100»)
- **Contexto propietario:** Core, Clientes, Contactos, Productos, Stock, Reparaciones, Usuarios, Monedas, CuentasCorrientes, Ventas
- **Dependencias:** UI-033
- **Alcance:** componente x-ui.formulario (en la página, a todo el ancho, Esc cierra, foco en el primer campo y al cerrar en el buscador); reemplaza las ventanas de Nuevo/Editar cliente, contacto, producto, stock, equipo, usuario y moneda, Ajustar stock, Cobrar cuota, Entregar reparación y Cambiar mi contraseña; mientras está abierto ocupa el lugar del listado. El buscador de artículos de Nueva venta ocupa el lugar de los renglones. Campos en grillas de 3 a 8 columnas; panel de Nueva venta y Nueva reparación ajustado para no pasar de la pantalla (100dvh − 6,5rem)
- **Fuera de alcance:** confirmaciones, detalles (venta, presupuesto, reparación, historial), Alertas de stock y Cuentas vencidas (consultas), Anular recibo (confirmación con motivo)
- **Invariantes:** mismos métodos Livewire, permisos y validaciones; nada de JavaScript propio
- **Contratos y archivos previstos:** src/Core/UI/Views/components/ui/formulario.blade.php, src/Core/UI/Views/layouts/base.blade.php, vistas de los listados
- **Criterios de aceptación:** BaseVisualTailwindTest::test_formularios_en_la_pagina_y_no_en_ventanas, GestionMonedasLivewireTest (edición con data-formulario); suite en verde; a 1920x950 sin desplazamiento vertical
- **Responsable:** Claude — chat session_01P8yBwipnMregFCPoghAFXT
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-11-30
- **Próximo paso:** ninguno
- **Evidencia actual:** 2026-11-30: probado en el navegador integrado a 1920x950: Nuevo cliente se abre en la página sin ventana, foco en «Nombre completo», sin desplazamiento; Esc vuelve al listado con el foco en el buscador; Nueva venta con el buscador abierto mide 950 px de 950 y el foco queda en la lista de artículos. Con las grillas compiladas (1920x950, 950 px de 950 y foco en el primer campo): Nuevo cliente, producto, stock, contacto, equipo, moneda y usuario; Ajustar stock, Cobrar cuota y Entregar reparación. Usuario medía 1016 px: permisos pasan a 8 columnas (queda en 950). Suite 415 pasadas, 0 fallas (storage/logs/pruebas-ui-034.txt)

### [HECHO] UI-036 — Ventanas flotantes para todo lo que no está en el menú lateral, y alertas sin leer con su número

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-12-01-01; pedido del usuario del 2026-12-01 07:51 («las alertas desaparecieron, no se muestran como no leídas y con el número en donde corresponde … lo que no tiene que ir en ventanas flotantes son los que aparecen en el panel lateral, el resto sí, las listas para seleccionar y demás sí … aplicar a todo el sistema»)
- **Contexto propietario:** Core, Clientes, Contactos, Productos, Stock, Reparaciones, Usuarios, Monedas, CuentasCorrientes, Ventas
- **Dependencias:** UI-034
- **Alcance:** corrige UI-034: x-ui.formulario es ventana flotante por defecto (prop ancho) y va en la página solo con en-pagina, que usan las altas del menú lateral (Nuevo cliente, Nuevo producto, Nuevo stock; Nueva venta y Nueva reparación ya son pantallas). Editar, Ajustar stock, Cobrar cuota, Entregar reparación, Nuevo/Editar contacto, equipo, usuario y moneda, y Cambiar mi contraseña vuelven a ventana sobre el listado. El buscador de artículos de Nueva venta (Tab) vuelve a ventana flotante. Campana en el encabezado con el total de alertas sin leer (stock bajo pendiente y cuotas vencidas no leídas, según permisos) que abre la lista; número también en «Ver stock» y «Ver cuentas» del menú y en su sección cerrada; ?alertas=1 abre las alertas de Stock y ?vencidas=1 las cuentas vencidas
- **Fuera de alcance:** casos de uso de alertas; actualización del número sin cambiar de pantalla
- **Invariantes:** mismos métodos Livewire, permisos y validaciones; sin JavaScript propio (la lista de la campana usa el atributo popover)
- **Contratos y archivos previstos:** src/Core/UI/Views/components/ui/formulario.blade.php, src/Core/UI/Views/layouts/base.blade.php, src/Core/UI/Navegacion/ComposicionLayout.php, src/Core/UI/Views/components/ui/icono.blade.php, Stock.php, CuentasCorrientes.php y vistas de los listados
- **Criterios de aceptación:** BaseVisualTailwindTest::test_formularios_flotantes_salvo_los_del_menu_lateral, ProductosStockLivewireTest::test_la_campana_abre_las_alertas_de_stock, GestionMonedasLivewireTest (edición en ventana); suite en verde; prueba en el navegador
- **Responsable:** Claude — chat session_01P8yBwgWSyukWdq9gpXw5a4
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: suite 416 pasadas, 0 fallas (storage/logs/pruebas-ui-038.txt, incluye las pruebas de UI-036). Probado en el navegador integrado a 1920x950: Editar cliente, Editar stock, Ajustar stock, Editar producto y Cobrar cuota abren en ventana con el listado detrás, foco en el primer campo y 950 px de 950; Nuevo cliente, Nuevo producto y Nuevo stock van en la página; Tab en Nueva venta abre la ventana «Buscar artículo» con el foco en el filtro. Campana con 13 (4 de stock + 9 cuotas), lista arriba a la derecha; «Stock bajo» lleva a /stock?alertas=1 y abre Alertas de stock; /cuentas-corrientes?vencidas=1 abre Cuentas vencidas; números 4 y 9 en el menú. Corregido en la prueba: al entrar con ?alertas=1 o ?vencidas=1 el foco quedaba en el buscador de atrás y Escape no cerraba; el layout ahora enfoca dentro de la ventana abierta al cargar

### [HECHO] UI-035 — Los buscadores no muestran nada hasta la primera letra

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-12-01 (registrado en LEEME-PRIMERO como UI-035; se agrega al plan ya hecha)
- **Contexto propietario:** Core, Stock, Clientes, Reparaciones, Monedas, Ventas
- **Dependencias:** UI-034
- **Alcance:** las listas de sugerencias (stock asociado, cliente, marca, modelo, catálogo de monedas, clientes de Nueva venta) solo consultan y se dibujan con texto no vacío, desde 1 letra
- **Fuera de alcance:** el listado de artículos de Nueva venta que se abre a propósito con Tab
- **Invariantes:** mismos casos de uso y permisos; tope de 30 sugerencias
- **Contratos y archivos previstos:** componentes Livewire con sugerencias y sus vistas
- **Criterios de aceptación:** suite en verde; prueba en el navegador
- **Responsable:** Claude — chat session_01P8yBwg5M7XQ3oMze7LgeEQ
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-11-30: suite 415 pasadas, 0 fallas (storage/logs/pruebas-ui-034.txt, incluye UI-035); 2026-12-01: suite 416 pasadas (pruebas-ui-038.txt)

### [HECHO] UI-037 — Un solo título arriba, nada solo en una línea y ventanas de edición más angostas

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-12-01-01; pedidos del usuario del 2026-12-01 08:06 a 08:16
- **Contexto propietario:** Core, Clientes, Productos, Stock, Usuarios, Monedas, Reparaciones, Ventas
- **Dependencias:** UI-036
- **Alcance:** en la página van las altas del menú lateral más Nuevo usuario y Nueva moneda; un solo título arriba (tituloPropio + x-ui.titulo-pantalla con teleport) que cambia según el estado; sin títulos repetidos dentro de las tarjetas; botones de acciones al final de la fila del buscador o de filtros en todas las pantallas; anchos de ventana: stock 3xl, producto, cliente, contacto, equipo y moneda 4xl, cobrar y entregar 3xl, usuario 7xl; buscador de Nueva venta con el cursor en el filtro y marca movida con flechas, RePág y AvPág, Enter carga la marcada
- **Fuera de alcance:** textos de ayuda de Nueva moneda (pregunta abierta)
- **Invariantes:** mismos métodos Livewire, permisos y validaciones; sin clases peer-* nuevas; solo atributos de Alpine para teclado
- **Contratos y archivos previstos:** src/Core/UI/Views/components/ui/titulo-pantalla.blade.php, src/Core/UI/Views/layouts/base.blade.php, vistas de los listados, NuevaVenta.php
- **Criterios de aceptación:** suite en verde; prueba en el navegador a 1920x950
- **Responsable:** Claude — chat session_01P8yBwg5M7XQ3oMze7LgeEQ
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: suite 416 pasadas, 0 fallas (storage/logs/pruebas-ui-038.txt). Probado en el navegador integrado: Clientes muestra «Clientes comerciales» y al abrir Nuevo cliente un solo título «Nuevo cliente», al cerrar vuelve; lo mismo en Productos y Stock; «Nueva reparación» sola; Editar stock mide 768 px de ancho y Ajustar 672; en Nueva venta el foco queda en #campo-filtro dentro de «Buscar artículo» y las flechas mueven la marca

### [HECHO] UI-038 — Todos los buscadores por comienzo de palabra

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-12-01-01; pedido del usuario del 2026-12-01 08:22
- **Contexto propietario:** Ventas, Clientes, Presupuestos, CuentasCorrientes, Productos, Contactos, Reparaciones, Stock, Usuarios, Monedas
- **Dependencias:** UI-035
- **Alcance:** Busqueda::coincide en PHP y Busqueda::patronSql con CONCAT(espacio, columna) LIKE en SQL; IDs, códigos, documentos y teléfonos por comienzo del valor; aplicado en clientes, presupuestos, cuentas corrientes, recibos, ventas, productos (listado y Nueva venta), contactos, equipos, reparaciones, stock y stock asociado, clientes de Nueva venta, usuarios y catálogo de monedas
- **Fuera de alcance:** búsquedas internas de reportes y estadísticas
- **Invariantes:** mismos resultados para texto que empieza una palabra; mismos permisos y paginación
- **Contratos y archivos previstos:** src/Ventas/Core/Domain/Servicios/Busqueda.php y repositorios o componentes de cada buscador
- **Criterios de aceptación:** suite en verde; prueba en el navegador
- **Responsable:** Claude — chat session_01P8yBwg5M7XQ3oMze7LgeEQ
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: suite 416 pasadas, 0 fallas (storage/logs/pruebas-ui-038.txt). Probado en el navegador integrado: «co» en Nueva venta y en Productos muestra solo COCA COLA; «la» en Productos no encuentra nada (COLA no empieza con «la»)

### [HECHO] UI-039 — Sistema lo más liviano posible

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-12-01-02; pedido del usuario del 2026-12-01 09:49
- **Contexto propietario:** Core, Sistema, todos los contextos con pantallas
- **Dependencias:** UI-033
- **Alcance:** respuestas comprimidas con gzip (middleware ComprimirRespuesta en el grupo web); caché de un año para public/build; cuadro «Velocidad» en Diagnóstico que avisa si OPcache está apagado; regla de peso por pantalla en AGENTS.md; tarea aparte para retirar las consultas de estructura en cada carga
- **Fuera de alcance:** cambiar php.ini de Laragon (lo hace el usuario); php artisan optimize en desarrollo
- **Invariantes:** mismas pantallas y acciones; descargas y archivos sin comprimir; las pruebas no envían Accept-Encoding y no cambian
- **Contratos y archivos previstos:** src/Core/UI/Http/Middleware/ComprimirRespuesta.php, bootstrap/app.php, public/.htaccess, src/Sistema/Application/GenerarDiagnosticoSistema.php, src/Sistema/Application/PresentarDiagnosticoSistema.php, AGENTS.md
- **Criterios de aceptación:** páginas con Content-Encoding gzip; Stock ≤ 15 KB transferidos; suite en verde; Diagnóstico › Velocidad correcto con OPcache activo
- **Responsable:** Claude — chat session_01P8yBwg5M7XQ3oMze7LgeEQ
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada (las consultas de estructura en cada carga quedan para una tarea aparte)
- **Evidencia actual:** 2026-12-01: medido en el navegador integrado. Antes: 25 a 84 KB por página sin comprimir, 0,56 a 1,07 s por pedido, 0,44 s una página inexistente (arranque sin OPcache). Después: Inicio 60 KB → 8,1 KB transferidos; Stock 84 KB → 8,3 KB; búsqueda en Productos (Livewire) 15 KB → 3 KB; app.css con Cache-Control de un año. Diagnóstico muestra «Velocidad: Revisar» (OPcache apagado). Con OPcache activado por el usuario (10:05): página inexistente 440 ms → 40 ms; Inicio 150–180 ms; Nueva venta 145–155 ms; Stock 195–250 ms; Reparaciones 170–210 ms; Productos 235–370 ms (antes 560–1075 ms). Diagnóstico › Velocidad: Correcto. Suite 418 pasadas, 0 fallas (storage/logs/pruebas-liviano.txt). Además, hora de Argentina en config/app.php (APP_TIMEZONE, predeterminado America/Argentina/Buenos_Aires): Nueva reparación propone 10:07 con la PC en 10:07

### [HECHO] UI-040 — Modo oscuro con botón luna/sol, guardado por usuario

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-12-01-03; pedido del usuario del 2026-12-01
- **Contexto propietario:** Usuarios, Core
- **Dependencias:** UI-026
- **Alcance:** botón luna/sol en el encabezado que cambia entre claro y oscuro al instante, sin recargar; clase «dark» en <html> según el usuario; el tema se guarda por usuario
- **Fuera de alcance:** temas de colores a elección; cambiar el menú lateral (queda fijo, .tema-fijo)
- **Invariantes:** mismas pantallas y acciones en los dos modos; sin JavaScript propio
- **Contratos y archivos previstos:** src/Usuarios/UI/Livewire/Tema.php, src/Usuarios/UI/Views/livewire/tema.blade.php, src/Usuarios/Application/{CambiarTemaUsuario,ObtenerTemaUsuario}.php, src/Usuarios/Domain/Repositorios/TemaUsuarioRepository.php, src/Usuarios/Infrastructure/Repositories/EloquentTemaUsuarioRepository.php, src/Core/UI/Views/layouts/base.blade.php
- **Criterios de aceptación:** ModoOscuroTest en verde; el tema elegido se conserva al volver a entrar
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: ModoOscuroTest en la suite (431 pasadas, 0 fallas, storage/logs/pruebas-ui042.txt). Recorridas en modo oscuro todas las pantallas de Ventas y Reparaciones a 1920x950 en el navegador integrado sin problemas de lectura.

### [HECHO] UI-041 — Listas como el explorador de Windows, con búsqueda por letra en todas las páginas

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-12-01 16:52; DEC-2026-11-30-01 (Alpine para teclado y foco)
- **Contexto propietario:** Core y todos los contextos con listados
- **Dependencias:** UI-033
- **Alcance:** clic marca la fila; flechas, RePág/AvPág, Inicio/Fin la mueven; letras sobre una fila van a la primera que empieza así (la misma letra repetida pasa a la siguiente, letras seguidas forman el comienzo); en listas paginadas busca en la lista completa con el mismo orden y filtros, va a la página y marca la fila (trait ConBusquedaPorLetra + <x-ui.tabla por-letra>)
- **Fuera de alcance:** Contactos, Backups y Diagnóstico (no paginan: búsqueda local de la tabla)
- **Invariantes:** sin JavaScript propio fuera de los métodos del x-data del layout; sin acentos ni mayúsculas en la comparación; no cambia el orden ni los filtros
- **Contratos y archivos previstos:** src/Core/UI/Livewire/ConBusquedaPorLetra.php, src/Core/UI/Views/components/ui/tabla.blade.php, src/Core/UI/Views/layouts/base.blade.php, componentes de Stock, Productos, Clientes, Usuarios, Cuentas corrientes, Recibos, Presupuestos, Monedas, Consultar ventas, Reparaciones y Equipos; ListarReparaciones::clientesEnOrden; MySQLVentaRepository::consultar (sin tope para la lista completa)
- **Criterios de aceptación:** ListasComoExploradorTest y BusquedaPorLetraTest en verde; probado en pantalla con los datos de ejemplo
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: probado en el navegador integrado: Productos pág. 3 «m» → pág. 102 primer «Maní»; «ye» → primera Yerba (se corrigió que la 2.ª letra saliera antes de la respuesta de la 1.ª: se busca desde la fila encontrada); Clientes «ro» → pág. 28 «Rocío Herrera»; Consultar ventas por cliente «ma» → pág. 328 «Marcelo» en 150–195 ms (se corrigió el tope de 100 filas en MySQLVentaRepository::consultar); Reparaciones pág. 2 «c» → pág. 1 «Cliente Prueba Claude»; Equipos «s», «s» → Samsung A52, Samsung A32 (pág. 3). Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).

### [HECHO] UI-042 — Misma altura en una línea y nada obliga a desplazarse a 1920x950

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-12-01; reglas de UI-037 (nada solo en una línea)
- **Contexto propietario:** Core, Exportaciones, Reparaciones
- **Dependencias:** UI-037
- **Alcance:** campos, listas y botones de una misma fila con la misma altura; revisar todas las pantallas de los dos sistemas a 1920x950; Exportaciones en tres columnas parejas (cada grupo a la columna más corta); en Reparaciones el resumen pasa al pie de la tabla (slot opcional de x-ui.paginacion) y los botones al final de la fila de filtros
- **Fuera de alcance:** con «Top 10» o «Top 20» Estadísticas puede pasarse (muchos datos: pedido del usuario del 2026-12-01 18:27, «si son muchos datos y no se puede, no»); relleno interno de Chrome en campos de hora (0,7 px)
- **Invariantes:** mismos textos y acciones; sin clases de Tailwind nuevas (no requiere npm run build)
- **Contratos y archivos previstos:** src/Core/UI/Views/components/ui/paginacion.blade.php, src/Exportaciones/UI/Views/livewire/centro-reportes.blade.php, src/Reparaciones/UI/Views/livewire/reparaciones.blade.php, src/Estadisticas/UI/Views/livewire/estadisticas.blade.php
- **Criterios de aceptación:** medición automática de todas las pantallas sin filas con alturas distintas y sin desplazamiento (salvo Estadísticas); PaginacionNumeradaTest en verde
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: medidas 27 pantallas (Ventas y Reparaciones) con un iframe de 1920x950: antes Exportaciones +41 px, Reparaciones +6 px con los botones solos en otra línea; después 0 px en todas menos Estadísticas (+661 px, pendiente de decisión del usuario). Filas de filtros de 60 px y pies de 36 px en todas las listas. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt). 18:35: Estadísticas en una pantalla (pedido 18:27, «todo en una pantalla ante lo posible»): debajo de los indicadores, dos filas de cuatro columnas (Actividad · Facturación · Formas de pago · Más vendidos; Ventas recientes 8 + Stock 6 · Cuentas corrientes + Clientes · Días y horarios + Menor movimiento), gráficos de 110 px, más vendidos y clientes en una línea por fila: de +661 px a 0 px con Top 5.

### [HECHO] UI-043 — Números de página al pie de cada lista

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-12-01 17:08
- **Contexto propietario:** Core
- **Dependencias:** UI-033
- **Alcance:** «Página X de Y · Anterior 1 … X-2 X-1 [X] X+1 X+2 … Y Siguiente» en x-ui.paginacion (todas las listas); la actual es botón primario con aria-current
- **Fuera de alcance:** saltar a una página escribiendo el número
- **Invariantes:** mismas filas por página; los números se corren con la página
- **Contratos y archivos previstos:** src/Core/UI/Views/components/ui/paginacion.blade.php, tests/Feature/UI/PaginacionNumeradaTest.php
- **Criterios de aceptación:** PaginacionNumeradaTest en verde; visto en Productos (152 páginas) y Consultar ventas (390)
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: probado en pantalla en Productos, Clientes, Stock y Consultar ventas con los datos de ejemplo. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).

### [HECHO] UI-044 — Productos más vendidos en Estadísticas

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-12-01 17:17
- **Contexto propietario:** Estadisticas
- **Dependencias:** UI-020
- **Alcance:** en Estadísticas, fila de tres: Actividad del período · Formas de pago · Productos más vendidos (puesto, nombre, facturación, barra y unidades; respeta «Top»)
- **Fuera de alcance:** enlace a Productos (habría que chequear permiso)
- **Invariantes:** mismo período y filtros que el resto del tablero
- **Contratos y archivos previstos:** src/Estadisticas/UI/Views/livewire/estadisticas.blade.php, src/Estadisticas/Application/ConsultarEstadisticas.php
- **Criterios de aceptación:** EstadisticasTest en verde; visto en pantalla
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: visto en el navegador integrado (Top 5: Coca Cola, Yogur Yogurísimo, Funda Xiaomi, Turrón Beldent, Azúcar). EstadisticasTest usa enero de 2001 para no chocar con los datos de ejemplo. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).

### [HECHO] CAL-005 — Comando de datos de ejemplo para probar con volumen real

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-12-01
- **Contexto propietario:** Sistema
- **Dependencias:** ninguna
- **Alcance:** php artisan datos:ejemplo {--productos=1500} {--clientes=350} {--ventas=4000} {--meses=12} con semilla fija (20261201)
- **Fuera de alcance:** borrar los datos de ejemplo
- **Invariantes:** no toca datos existentes; las pruebas usan fechas lejanas (2001) o sus propios ids para no depender de estos datos
- **Contratos y archivos previstos:** src/Sistema/UI/Consola/CargarDatosEjemplo.php
- **Criterios de aceptación:** el comando carga los datos y las pantallas los muestran paginados
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: cargados 1520 productos (152 páginas), 350 clientes (36), 3871 ventas en el año (390 páginas en Consultar ventas). Con ellos se probaron UI-041, UI-043 y la velocidad de Productos (página 165–216 ms). Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).
