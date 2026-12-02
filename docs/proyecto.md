# Ficha de Sistema de Ventas y Reparaciones

Preparación iniciada el 2026-11-26. La instalación agrega herramientas y documentación, sin generar una aplicación ni declarar funciones terminadas.

- Perfil de adaptación: `laravel` — Laravel confirmado; versiones, UI, persistencia e integraciones se relevan en el proyecto
- Raíz principal del código propio: `src/`, relativa a este repositorio. La raíz predeterminada del perfil `laravel` es `src/`; en base es provisional hasta confirmar el stack. Documentar solicitud y fecha de una elección distinta; conservar rutas heredadas pendientes de conciliación sin atribuirles una autorización inexistente.
- Organización del perfil: `src/<Contexto>/{Domain,Application,Infrastructure,UI}`; configurar un prefijo PSR-4 propio hacia esta raíz.
- Fuentes: [índice](fuentes/README.md), que conserva la respuesta y estado de la consulta.
- Lenguaje/framework/versiones y rutas por componente (observado en `composer.json` el 2026-12-02; el usuario mantuvo el stack y solo cambió la capa visual): PHP `^8.3`, Laravel `^13.8`, Livewire `^4.4`, `laravel/tinker` `^3.0`, `dompdf/dompdf` `^3.1`; pruebas con PHPUnit `^12.5`. Componente único en la raíz del repositorio `laravel/`.
- Autoload PSR-4 existente: `Ventas\` → `src/`, `App\` → `app/`. Se conserva tal cual.
- Código propio en `src/` (2026-12-02): 26 carpetas de contexto (Auth, Backups, Clientes, Configuracion, Contactos, Core, CuentasCorrientes, Estadisticas, Exportaciones, Importacion, Impresoras, Inicio, Instalacion, ListasPrecios, Monedas, Permisos, Precios, Presupuestos, Productos, Reparaciones, Roles, Sistema, Stock, UnidadesMedida, Usuarios, Ventas) más `src/Tools/`, con `Domain/`, `Application/`, `Infrastructure/` y, las que tienen pantallas, `UI/` (rutas, componentes Livewire y vistas). Contextos y contratos en [arquitectura](arquitectura/README.md) (INI-002).
- Interfaz, plataformas y ejecución: aplicación web Laravel con Blade y Livewire. **Apariencia: solo Tailwind CSS 4** mediante `@tailwindcss/vite` ([DEC-2026-11-26-01](decisiones/DEC-2026-11-26-01.md)); AdminLTE ya se retiró (UI-003/UI-004). **La UI vive en `src/<Contexto>/UI/`** ([DEC-2026-11-26-03](decisiones/DEC-2026-11-26-03.md)); la base visual compartida está en `src/Core/UI` ([DEC-2026-11-26-06](decisiones/DEC-2026-11-26-06.md)). Entorno local: Laragon en Windows, Chrome. Producción: en una computadora del negocio, igual que el entorno local ([DEC-2026-12-02-01](decisiones/DEC-2026-12-02-01.md)).
- Interactividad: **Livewire 4 en todo el sistema y sin JavaScript propio** ([DEC-2026-11-26-04](decisiones/DEC-2026-11-26-04.md)), salvo atributos de Alpine para teclado y foco ([DEC-2026-11-30-01](decisiones/DEC-2026-11-30-01.md)); componentes en `src/<Contexto>/UI/Livewire/`. Lo controla `tests/Feature/UI/SinJavascriptPropioTest.php`.
- Reglas de programación ([DEC-2026-11-26-02](decisiones/DEC-2026-11-26-02.md)): un solo inicio y un solo final. Un `return` por función, al final; sin `exit`, `die`, `dd()`, `abort()` ni `goto`. `throw` y `catch` están permitidos ([DEC-2026-11-26-05](decisiones/DEC-2026-11-26-05.md)); las fallas no capturadas terminan en el manejador global de excepciones. Lo controla `tests/Feature/Calidad/UnSoloFinalTest.php` (CAL-002).
- Base de datos y persistencia: MySQL; tres conexiones lógicas Laravel (`sistema_core`, `mysql`, `sistema_reparaciones`) sobre una base física compartida `sistema_ventas`. **Ventas y Reparaciones son dos sistemas enlazados en una base** que se instalan por separado con `SISTEMAS_INSTALADOS` ([DEC-2026-11-30-02](decisiones/DEC-2026-11-30-02.md), registro en `config/sistemas.php`). La estructura de las tablas se arma con migraciones (ARQ-011).
- Integraciones y restricciones operativas (observado): backups locales en `almacenamiento/backups` con programación automática; scripts de prueba de Backblaze en `src/Tools/`; generación de PDF con dompdf. Backblaze y la lista de impresoras de Windows siguen siendo requisitos ([DEC-2026-12-02-01](decisiones/DEC-2026-12-02-01.md)).
- Pruebas: PHPUnit (`phpunit.xml`), script `composer test`.
- Objetivo, actores y procesos (según el código y lo pedido por el usuario): negocio con ventas de mostrador (contado, tarjetas, transferencia, QR y cuenta corriente con cuotas), presupuestos, stock con alertas, listas de precios y monedas; y servicio técnico de reparaciones de equipos con contactos, estados y tickets. Actores: usuarios con roles y permisos; el programador tiene el rol «Tecnico del sistema» con todos los permisos ([DEC-2026-11-30-03](decisiones/DEC-2026-11-30-03.md)).
- Autorización inicial: preparar requisitos, arquitectura, skills, plan y visor. Desarrollo funcional sujeto a un pedido posterior que lo incluya.

## Preguntas abiertas

- ARQ-003 a ARQ-006 (arquitectura interna) son propuestas: se empiezan solo con autorización del usuario.
- Respondidas el 2026-12-02 ([DEC-2026-12-02-01](decisiones/DEC-2026-12-02-01.md)): producción en una computadora; contexto «Catálogo» sí; Backblaze e impresoras siguen.

El agente consulta el stack y lee las fuentes durante el relevamiento inicial del proyecto. Una vez armado el plan, ejecuta sus tareas y criterios; vuelve a los requerimientos originales solo por pedido expreso del usuario. Si el usuario no eligió tecnología, conserva el perfil base hasta resolver la decisión. Un manifiesto existente es evidencia del stack observado, no una autorización para cambiarlo.

Esta ficha es la ubicación principal del stack/configuración operativa; actualizarla cuando cambien. Estado, responsable, fechas y siguiente paso pertenecen a la tarea, no a esta ficha.

Las decisiones se registran en [decisiones](decisiones/README.md); los contextos y contratos en [arquitectura](arquitectura/README.md). Las tareas y su estado viven en [plan maestro](plan-maestro/README.md).
