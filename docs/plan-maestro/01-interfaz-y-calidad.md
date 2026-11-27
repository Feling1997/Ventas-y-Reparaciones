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

### [PENDIENTE] UI-003 — Migrar las pantallas de cada contexto a src/<Contexto>/UI con Tailwind

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-01, DEC-2026-11-26-03 y DEC-2026-11-26-04, mensajes del usuario del 2026-11-26
- **Contexto propietario:** cada contexto dueño de sus pantallas
- **Dependencias:** UI-001, UI-002
- **Alcance:** reescribir cada pantalla de app/ y resources/views/ como componente Livewire en src/<Contexto>/UI/Livewire con los componentes de UI-001, reemplazando el AJAX y el JavaScript de la pantalla por acciones Livewire que invocan casos de uso; se dividirá en una tarea por contexto en INI-003
- **Fuera de alcance:** cambiar reglas de negocio o esquemas de base de datos
- **Invariantes:** mismo comportamiento funcional y mismos permisos; escrituras por casos de uso; sin JavaScript propio; un solo inicio y un solo final en el código tocado
- **Contratos y archivos previstos:** src/<Contexto>/UI/**, eliminación de las vistas y controladores trasladados en resources/views/ y app/
- **Criterios de aceptación:** por contexto, pantallas Livewire sin referencias a AdminLTE ni <script> propio, pruebas Livewire::test y del contexto en verde, revisión visual registrada con capturas y sin pérdida de acciones respecto del inventario de docs/feedback-operaciones.md
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** se ejecuta por contexto en tareas propias (UI-008 Monedas primero); INI-003 consolida el resto del plan
- **Evidencia actual:** las pantallas actuales usan AdminLTE 4.10.0; sin migrar. Referencia visual del usuario del 2026-11-27 para Nueva venta (solo visual, no funcional): [captura](informes/referencias/nueva-venta-referencia.png) de otro sistema propio; menú lateral a la izquierda, al centro cliente, código de barras, cantidad, descuento, precio, stock y botón Agregar sobre la lista de artículos, y a la derecha un panel fijo de cobro con medios de pago (Efectivo, Tarjeta de débito, Transferencia, Dividir pago), monto recibido, Requiere factura, vuelto, totales (original, descuentos, total final) y los botones Vaciar venta (F2) y Cobrar (F1); la captura usa tema oscuro con selector Tema. Rehacerla con Tailwind y los componentes x-ui, mejorada

### [PENDIENTE] UI-004 — Retirar AdminLTE 4

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-01, mensaje del usuario del 2026-11-26
- **Contexto propietario:** UI compartida
- **Dependencias:** UI-003
- **Alcance:** quitar public/vendor/adminlte4/, tools/adminlte4/ y las referencias restantes, y marcar docs/inicio-adminlte4.md como histórico
- **Fuera de alcance:** borrar documentación histórica o respaldos
- **Invariantes:** ninguna pantalla debe depender de AdminLTE antes del borrado; borrado confirmado por el usuario
- **Contratos y archivos previstos:** public/vendor/adminlte4/, tools/adminlte4/, docs/inicio-adminlte4.md
- **Criterios de aceptación:** una búsqueda de adminlte en src/, app/, resources/ y public/ (excepto lo histórico) no devuelve resultados; npm run build y las pruebas en verde; recorrido visual de todas las pantallas sin estilos rotos
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** esperar el cierre de UI-003
- **Evidencia actual:** AdminLTE 4.10.0 instalado y en uso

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

### [PENDIENTE] UI-006 — Eliminar el JavaScript propio

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-04, mensaje del usuario del 2026-11-26 17:49
- **Contexto propietario:** UI compartida
- **Dependencias:** UI-003
- **Alcance:** retirar public/js/operaciones-erp.js, el contenido propio de resources/js/app.js y los bloques <script> de las vistas, ya reemplazados por Livewire
- **Fuera de alcance:** el JavaScript que incluye Livewire; borrar documentación histórica
- **Invariantes:** ninguna pantalla depende del JavaScript eliminado; borrado confirmado por el usuario
- **Contratos y archivos previstos:** public/js/, resources/js/app.js, vite.config.js (entrada JS), vistas
- **Criterios de aceptación:** una búsqueda de <script y de archivos .js propios en src/, resources/ y public/ (excepto vendor/livewire y lo histórico) no devuelve resultados; npm run build y las pruebas en verde; recorrido de todas las pantallas sin errores en la consola
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** esperar el cierre de UI-003
- **Evidencia actual:** existe JavaScript propio en public/js/operaciones-erp.js, resources/js/app.js y en vistas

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

### [PENDIENTE] CAL-002 — Verificador automático de las reglas en composer test

- **Capa:** PROPUESTO
- **Fuente:** propuesta del agente del 2026-11-26 derivada de DEC-2026-11-26-02; requiere autorización del usuario
- **Contexto propietario:** calidad transversal
- **Dependencias:** ninguna
- **Alcance:** script o regla de análisis estático (por ejemplo, prueba PHPUnit que recorra los tokens de src/ y app/) que falle ante más de un return por función, un return que no sea la última instrucción, exit, die, dd(), abort*(), goto o JavaScript propio
- **Fuera de alcance:** dependencias nuevas sin aprobación; corregir el código existente
- **Invariantes:** el verificador cumple él mismo las reglas; no produce falsos verdes con archivos ilegibles
- **Contratos y archivos previstos:** tests/ o tools/, composer.json (script) solo si se aprueba
- **Criterios de aceptación:** detecta los casos de prueba positivos y negativos; integrado a composer test; documentado en AGENTS.md
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** pedir autorización al usuario
- **Evidencia actual:** propuesta sin autorizar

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
