# Acceso y usuarios

## Propósito y fuentes

Recuperar el acceso al sistema cuando se pierden las credenciales, sin depender de la interfaz web ni de conocer una contraseña anterior. Fuente: pedido del usuario del 2026-11-26 17:54 («perdí las credenciales de inicio de sesión; si podés crear una y dármela, o dejame crear una»). Se eligió que el usuario cree su propia contraseña: no pasa por el chat ni queda en el historial de la terminal.

## Lenguaje y fronteras

Contexto propietario: Core/Usuarios (usuarios, roles y permisos sobre la conexión `sistema_core`). El login web (`app/Http/Controllers/Auth/LoginController.php`) prueba primero la tabla legacy y luego los usuarios Core con `Hash::check`; esta área no lo modifica.

## Reglas y recorridos

- El comando `php artisan usuarios:restablecer-acceso [usuario]` crea el usuario o restablece su contraseña, lo activa y le asigna el rol Administrador con los permisos del rol.
- La contraseña se pide dos veces sin mostrarla. Mínimo 8 caracteres, sin espacios al inicio ni al final.
- El usuario técnico `sistema` queda excluido.
- Un solo inicio y un solo final (DEC-2026-11-26-02): el comando devuelve 0 o 1 en un único `return`.

## Estado observado y límites

Observado el 2026-11-26: no existía un comando de recuperación. Las pruebas del proyecto usan la base MySQL real dentro de transacciones que se revierten (`phpunit.xml`, `DB_DATABASE=sistema_ventas`).

## Tareas

### [HECHO] AUTH-001 — Comando para crear o restablecer un administrador

- **Capa:** SOLICITADO
- **Fuente:** pedido del usuario del 2026-11-26 17:54
- **Contexto propietario:** Core/Usuarios
- **Dependencias:** ninguna
- **Alcance:** caso de uso RestablecerAccesoAdministrador, puerto AccesoAdministradorRepository, adaptador Eloquent y comando de consola usuarios:restablecer-acceso, con pruebas unitarias y de integración
- **Fuera de alcance:** cambiar el login, los providers, las tablas o la administración de usuarios existente; restablecer el usuario técnico sistema
- **Invariantes:** la contraseña se guarda solo como hash (Hash::make); escritura en una transacción de sistema_core; no se duplica un usuario existente; sin cambios en el código que ya funciona; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Core/Usuarios/Domain/Repositorios/AccesoAdministradorRepository.php, src/Core/Usuarios/Application/RestablecerAccesoAdministrador.php, src/Core/Usuarios/Infrastructure/Repositories/EloquentAccesoAdministradorRepository.php, routes/console.php (comando agregado), tests/Unit/Core/Usuarios/RestablecerAccesoAdministradorTest.php, tests/Feature/Usuarios/RestablecerAccesoAdministradorTest.php
- **Criterios de aceptación:** php -l sin errores; pruebas unitarias en verde; verificador de reglas sin hallazgos en los archivos nuevos; php artisan test --filter RestablecerAccesoAdministrador en verde contra la base del proyecto; php artisan test completo sin regresiones; el usuario inicia sesión en el navegador con el administrador creado
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** archivos copiados al proyecto el 2026-11-26; respaldo previo de routes/console.php en .respaldos-kit/2026-11-26-auth-001/. En el espacio de trabajo del agente (PHP 8.3.6, sin vendor): php -l correcto en los 6 archivos; 8/8 comprobaciones de la lógica del caso de uso correctas con un repositorio falso; verificador de reglas sin hallazgos (validado antes con casos positivos y negativos). El 2026-11-26 18:13 el usuario confirmó que creó el nuevo acceso con el comando y puede seguir trabajando. Resultado del 2026-11-26 18:17: pasaron las 3 pruebas de integración (crea un administrador que inicia sesión, restablece sin duplicar y rechaza una confirmación distinta) y 3 de las 4 unitarias. La cuarta falló con ArgumentCountError porque la prueba usaba la anotación @dataProvider, que PHPUnit 12 ya no lee; se cambió por el atributo #[DataProvider]. El código del comando no cambió. Suite completa: 276 pasadas y esa única falla. Nueva ejecución del 2026-11-26 18:19 con php artisan test --filter RestablecerAccesoAdministrador: 11 pasadas (41 aserciones), 8 unitarias (incluidos los 5 casos inválidos) y 3 de integración. El usuario inició sesión con el administrador creado. Todos los criterios se cumplen

### [HECHO] AUTH-002 — Programador con todos los permisos, que nadie le puede quitar

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-30-03 (pedido del usuario del 2026-11-30 09:26)
- **Contexto propietario:** Usuarios
- **Dependencias:** AUTH-001
- **Alcance:** comando usuarios:programador que agrega el rol Técnico del sistema a un usuario existente; impedir desactivar o eliminar a un usuario con ese rol desde la administración; el programador que entra con su usuario va al Inicio
- **Fuera de alcance:** cambiar el modelo de roles y permisos
- **Invariantes:** el rol Técnico del sistema sigue teniendo todos los permisos; la cuenta «sistema» sigue abriendo Funcionalidades
- **Contratos y archivos previstos:** src/Usuarios/Application/DesignarProgramador.php, src/Usuarios/Domain/Repositorios/ProgramadorRepository.php, src/Usuarios/Infrastructure/Repositories/EloquentProgramadorRepository.php, routes/console.php, src/Usuarios/Infrastructure/Repositories/EloquentUsuarioCoreRepository.php, src/Auth/Application/ResolverRutaInicial.php
- **Criterios de aceptación:** DesignarProgramadorTest en verde; después de correr el comando, el usuario abre «Nueva reparación» sin aviso de permiso; desde Usuarios no se lo puede desactivar ni eliminar
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** el aviso «No tiene permiso» sale de ConPermisos::exigirPermiso('reparaciones.crear'): la cuenta del usuario no tenía el rol Técnico del sistema ni ese permiso en su rol o lista individual 2026-12-01 18:21: el usuario corrió `php artisan usuarios:programador "Franco Feling"`; en el navegador integrado, con su usuario, /reparaciones?nuevo=1 abre «Nueva reparación» sin aviso de permiso y con el foco en Cliente; en Usuarios su fila no muestra acciones de desactivar ni eliminar. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).