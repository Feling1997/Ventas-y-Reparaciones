# Preparación de Sistema de Ventas y Reparaciones

La instalación prepara las herramientas y la raíz `src/` con `.gitkeep` (en Go, también `cmd/.gitkeep`); las tareas siguientes requieren análisis del proyecto. El stack y las fuentes se consultan al iniciar, usando los datos ya informados. No se generaron funcionalidades.

## Tareas

### [HECHO] INI-001 — Relevar requisitos, fuentes y stack

- **Capa:** SOLICITADO
- **Fuente:** solicitud de preparación del proyecto registrada el 2026-11-26
- **Contexto propietario:** plataforma y definición del producto
- **Dependencias:** ninguna
- **Alcance:** relevar objetivo, actores, procesos, restricciones y decisiones tecnológicas confirmadas
- **Fuera de alcance:** implementar funcionalidades o elegir un stack por inferencia
- **Invariantes:** distinguir solicitud, propuesta, exclusión y evidencia; conservar decisiones confirmadas
- **Contratos y archivos previstos:** docs/proyecto.md, docs/fuentes/README.md y docs/decisiones
- **Criterios de aceptación:** consulta explícita de fuentes respondida y registrada en su índice, incluida la confirmación de no tener fuentes adicionales si corresponde; stack consultado, requisitos conocidos y preguntas materiales registradas sin inventar respuestas
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno; continuar con INI-002
- **Evidencia actual:** Kit-AI 1.8.0 instalado el 2026-11-26 con perfil laravel y raíz src/ (respaldo en .respaldos-kit/2026-11-26-pre-kit-1.8.0/). La consulta de fuentes fue respondida y registrada en docs/fuentes/README.md (fuente: Kit-AI 1.8.0 más las indicaciones del usuario; el código es evidencia). Stack Laravel 13/PHP 8.3/MySQL mantenido y capa visual cambiada a Tailwind CSS (DEC-2026-11-26-01); reglas de programación (DEC-2026-11-26-02); UI en src/ (DEC-2026-11-26-03). Preguntas materiales abiertas y registradas: destino de producción, reglas adicionales («etc.») y precisiones de DEC-2026-11-26-02

### [HECHO] INI-002 — Definir contextos, datos y contratos de arquitectura

- **Capa:** SOLICITADO
- **Fuente:** solicitud de preparación con arquitectura hexagonal y DDD del 2026-11-26
- **Contexto propietario:** plataforma y contextos identificados durante el relevamiento
- **Dependencias:** INI-001
- **Alcance:** definir lenguaje, fronteras, propiedad de datos y contratos, adaptando las capas al stack confirmado
- **Fuera de alcance:** construir servicios, instalar frameworks o suponer microservicios
- **Invariantes:** organización por contexto y stack confirmado, conservando las rutas registradas; dependencias hacia el núcleo, dominio independiente y escrituras por casos de uso
- **Contratos y archivos previstos:** docs/arquitectura/README.md y decisiones relacionadas
- **Criterios de aceptación:** contextos justificados por procesos y reglas bajo las rutas registradas por componente, contratos y dependencias explícitos, autoload/imports y composición previstos sin acoplar el núcleo al framework y decisiones abiertas identificadas; cualquier elección distinta del perfil tiene solicitud y fecha, y las rutas heredadas se concilian sin traslados automáticos
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno; seguir con INI-003 y las tareas ARQ
- **Evidencia actual:** [informe INI-002](informes/INI-002.md): análisis de solo lectura de 494 archivos PHP, rutas, vistas y migraciones. Se relevaron contextos y datos propios (sección 6), contratos objetivo (sección 7), dependencias reales (Domain sin framework; 27 casos de Application con dependencias) y 18 escrituras en tablas ajenas. La composición actual (Container propio, Registro* y providers) está documentada en el informe. Resumen en docs/arquitectura/README.md. Decisiones del usuario: DEC-2026-11-26-06 (UI compartida en src/Core/UI), DEC-2026-11-26-07 (usuarios en Core/Usuarios) y DEC-2026-11-26-08 (renombrar CuentasCorrientes). Queda abierta la agrupación «Catálogo» (ARQ-005). Correcciones en docs/plan-maestro/03-arquitectura.md. No se modificó código

### [HECHO] INI-003 — Consolidar un plan ejecutable con su visor

- **Capa:** SOLICITADO
- **Fuente:** solicitud de preparar plan maestro y visor del 2026-11-26
- **Contexto propietario:** planificación del proyecto
- **Dependencias:** INI-002
- **Alcance:** descomponer requisitos confirmados, propuestas y definiciones en tareas con criterios, dependencias y evidencia
- **Fuera de alcance:** comenzar desarrollo de producto por el solo hecho de listar tareas
- **Invariantes:** esquema común, IDs estables y correspondencia entre archivos, parser y visor
- **Contratos y archivos previstos:** docs/plan-maestro, plantillas y exportación HTML
- **Criterios de aceptación:** requisitos conocidos cubiertos por tareas, decisiones pendientes visibles, plan válido y visor generado sin atribuir entregas inexistentes
- **Responsable:** Claude — chat session_01P8yBwh7FVQQYaVbfBs6RRi
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno; las tareas nuevas se agregan al plan cuando el usuario las pide
- **Evidencia actual:** el plan se fue armando por pedido del usuario durante la migración: 65 tareas en 4 archivos (preparación, interfaz y calidad, acceso, arquitectura) con criterios, dependencias y evidencia; UI-003 se dividió en UI-008 a UI-044 por pantalla y las ARQ siguieron el orden del informe INI-002. Al 2026-12-02 roadmap.py check da plan válido (esquema 1): HECHO 60, PENDIENTE 4, EXCLUIDO 1; visualizacion.html se regenera en la PC del usuario. Decisiones pendientes visibles: sección «Preguntas abiertas» de docs/proyecto.md (destino de producción, agrupación «Catálogo» para ARQ-005, integraciones vigentes) y ARQ-003 a ARQ-006 en capa PROPUESTO, a la espera de autorización. La ficha docs/proyecto.md se puso al día con el estado real (Livewire 4.4, sin AdminLTE, UI en src/, dos sistemas en una base, verificadores de reglas)

