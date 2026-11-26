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

### [PENDIENTE] INI-002 — Definir contextos, datos y contratos de arquitectura

- **Capa:** SOLICITADO
- **Fuente:** solicitud de preparación con arquitectura hexagonal y DDD del 2026-11-26
- **Contexto propietario:** plataforma y contextos identificados durante el relevamiento
- **Dependencias:** INI-001
- **Alcance:** definir lenguaje, fronteras, propiedad de datos y contratos, adaptando las capas al stack confirmado
- **Fuera de alcance:** construir servicios, instalar frameworks o suponer microservicios
- **Invariantes:** organización por contexto y stack confirmado, conservando las rutas registradas; dependencias hacia el núcleo, dominio independiente y escrituras por casos de uso
- **Contratos y archivos previstos:** docs/arquitectura/README.md y decisiones relacionadas
- **Criterios de aceptación:** contextos justificados por procesos y reglas bajo las rutas registradas por componente, contratos y dependencias explícitos, autoload/imports y composición previstos sin acoplar el núcleo al framework y decisiones abiertas identificadas; cualquier elección distinta del perfil tiene solicitud y fecha, y las rutas heredadas se concilian sin traslados automáticos
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** relevar con el usuario el estado real de src/, app/ y resources/views por contexto; contrastar dependencias e imports de Domain/Application y proponer el mapa de contextos y la ubicación de la UI compartida (DEC-2026-11-26-03)
- **Evidencia actual:** las skills y principios están disponibles; no se declararon contextos de negocio por defecto

### [PENDIENTE] INI-003 — Consolidar un plan ejecutable con su visor

- **Capa:** SOLICITADO
- **Fuente:** solicitud de preparar plan maestro y visor del 2026-11-26
- **Contexto propietario:** planificación del proyecto
- **Dependencias:** INI-002
- **Alcance:** descomponer requisitos confirmados, propuestas y definiciones en tareas con criterios, dependencias y evidencia
- **Fuera de alcance:** comenzar desarrollo de producto por el solo hecho de listar tareas
- **Invariantes:** esquema común, IDs estables y correspondencia entre archivos, parser y visor
- **Contratos y archivos previstos:** docs/plan-maestro, plantillas y exportación HTML
- **Criterios de aceptación:** requisitos conocidos cubiertos por tareas, decisiones pendientes visibles, plan válido y visor generado sin atribuir entregas inexistentes
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** completar INI-002 y crear las especificaciones por área necesarias
- **Evidencia actual:** el plan inicial solo contiene las tareas de preparación; el producto se planifica al relevar sus requisitos
