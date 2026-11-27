# Ficha de Sistema de Ventas y Reparaciones

Preparación iniciada el 2026-11-26. La instalación agrega herramientas y documentación, sin generar una aplicación ni declarar funciones terminadas.

- Perfil de adaptación: `laravel` — Laravel confirmado; versiones, UI, persistencia e integraciones se relevan en el proyecto
- Raíz principal del código propio: `src/`, relativa a este repositorio. La raíz predeterminada del perfil `laravel` es `src/`; en base es provisional hasta confirmar el stack. Documentar solicitud y fecha de una elección distinta; conservar rutas heredadas pendientes de conciliación sin atribuirles una autorización inexistente.
- Organización del perfil: `src/<Contexto>/{Domain,Application,Infrastructure,UI}`; configurar un prefijo PSR-4 propio hacia esta raíz.
- Fuentes: [índice](fuentes/README.md), que conserva la respuesta y estado de la consulta.
- Lenguaje/framework/versiones y rutas por componente (observado en `composer.json` el 2026-11-26; el usuario mantuvo el stack y solo cambió la capa visual): PHP `^8.3`, Laravel `^13.8`, `laravel/tinker` `^3.0`, `dompdf/dompdf` `^3.1`. Componente único en la raíz del repositorio `laravel/`.
- Autoload PSR-4 existente: `Ventas\` → `src/`, `App\` → `app/`. Se conserva tal cual.
- Código propio observado en `src/`: 23 carpetas de contexto (Auth, Backups, Clientes, Configuracion, Core, Cuentascorrientes, Estadisticas, Exportaciones, Importacion, Impresoras, Inicio, Instalacion, ListasPrecios, Monedas, Precios, Presupuestos, Productos, Reparaciones, Sistema, Stock, UnidadesMedida, Usuarios, Ventas) más `src/Tools/`, en su mayoría con `Domain/`, `Application/` e `Infrastructure/`; ninguna tiene carpeta `UI/`. Es evidencia del estado actual, no una arquitectura validada (ver INI-002).
- Interfaz, plataformas y ejecución: aplicación web Laravel con Blade. **Apariencia: Tailwind CSS 4** mediante `@tailwindcss/vite`, ya declarado en `package.json` y `vite.config.js` ([DEC-2026-11-26-01](decisiones/DEC-2026-11-26-01.md)). AdminLTE 4.10.0 (`public/vendor/adminlte4/`) sigue en uso hasta que se migren las pantallas (UI-003/UI-004). **La UI vive en `src/<Contexto>/UI/`** ([DEC-2026-11-26-03](decisiones/DEC-2026-11-26-03.md)); hoy está en `app/` y `resources/views/`. Entorno local: Laragon en Windows. Destino de producción: pendiente de confirmar.
- Interactividad: **Livewire 4 en todo el sistema y sin JavaScript propio** ([DEC-2026-11-26-04](decisiones/DEC-2026-11-26-04.md)); componentes en `src/<Contexto>/UI/Livewire/`. Livewire todavía no está instalado (UI-005).
- Reglas de programación ([DEC-2026-11-26-02](decisiones/DEC-2026-11-26-02.md)): un solo inicio y un solo final. Un `return` por función, al final; sin `exit`, `die`, `dd()`, `abort()` ni `goto`. `throw` y `catch` están permitidos ([DEC-2026-11-26-05](decisiones/DEC-2026-11-26-05.md)); las fallas no capturadas terminan en el manejador global de excepciones.
- Base de datos y persistencia (observado en `docs/herramientas-sistema-backups.md`): MySQL; tres conexiones lógicas Laravel (`sistema_core`, `mysql`, `sistema_reparaciones`) sobre una base física compartida `sistema_ventas`.
- Integraciones y restricciones operativas (observado): backups locales en `almacenamiento/backups` con programación automática; scripts de prueba de Backblaze en `src/Tools/`; generación de PDF con dompdf. Pendiente de confirmar cuáles son requisitos vigentes.
- Pruebas: PHPUnit (`phpunit.xml`), script `composer test`.
- Objetivo, actores, procesos y vocabulario: por relevar con el usuario y sus fuentes.
- Autorización inicial: preparar requisitos, arquitectura, skills, plan y visor. Desarrollo funcional sujeto a un pedido posterior que lo incluya.

El agente consulta el stack y lee las fuentes durante el relevamiento inicial del proyecto. Una vez armado el plan, ejecuta sus tareas y criterios; vuelve a los requerimientos originales solo por pedido expreso del usuario. Si el usuario no eligió tecnología, conserva el perfil base hasta resolver la decisión. Un manifiesto existente es evidencia del stack observado, no una autorización para cambiarlo.

Esta ficha es la ubicación principal del stack/configuración operativa; actualizarla cuando cambien. Estado, responsable, fechas y siguiente paso pertenecen a la tarea, no a esta ficha.

Las decisiones se registran en [decisiones](decisiones/README.md); los contextos y contratos en [arquitectura](arquitectura/README.md). Las tareas y su estado viven en [plan maestro](plan-maestro/README.md).
