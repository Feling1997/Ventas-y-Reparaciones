<?php

declare(strict_types=1);

/*
 * Sistemas del producto (ARQ-010, DEC-2026-11-30-02): Ventas y Reparaciones son dos sistemas enlazados
 * que comparten UNA sola base de datos. Cada uno se puede instalar sin el otro.
 *
 * - instalados: SISTEMAS_INSTALADOS en el .env, separados por coma (ventas, reparaciones o los dos).
 * - contextos: qué carpeta de src/ pertenece a cada sistema. Lo que no figura es común
 *   (acceso, usuarios, roles, permisos, backups, instalación). Monedas, Financiación y Datos del negocio de Ventas
 *   son de Ventas; Reparaciones tiene sus propios Datos del negocio (DEC-2026-11-30-02).
 * - tablas: de quién es cada tabla. Los nombres NO se cambian; esto es el registro de propiedad.
 *   Ningún sistema escribe tablas del otro.
 */

return [
    'instalados' => array_values(array_filter(array_map(
        static fn (string $sistema): string => strtolower(trim($sistema)),
        explode(',', (string) env('SISTEMAS_INSTALADOS', 'ventas,reparaciones'))
    ))),

    'contextos' => [
        'ventas' => ['Ventas', 'Productos', 'Stock', 'Clientes', 'Presupuestos', 'CuentasCorrientes', 'Estadisticas',
            'Exportaciones', 'Importacion', 'Inicio', 'ListasPrecios', 'Precios', 'UnidadesMedida', 'Impresoras', 'Monedas'],
        'reparaciones' => ['Reparaciones', 'Contactos'],
    ],

    'tablas' => [
        'comun' => ['usuarios', 'roles', 'permisos', 'rol_permiso', 'usuario_rol', 'configuraciones', 'monedas', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations'],
        'ventas' => ['ventas', 'detalle_venta', 'ventas_pagos', 'formas_pago', 'clientes', 'productos', 'stock', 'stock_movimientos',
            'presupuestos', 'cuentas_corrientes', 'cuentas_corrientes_cuotas', 'cuentas_corrientes_historial',
            'cuentas_corrientes_recibos', 'cuentas_corrientes_vencidas_leidas'],
        'reparaciones' => ['reparaciones', 'reparaciones_estados', 'reparaciones_equipos', 'reparaciones_adjuntos',
            'reparaciones_tickets', 'reparaciones_auditoria', 'configuracion_reparaciones', 'contactos'],
    ],

    // Migraciones propias de cada sistema que corre la Instalación (las comunes siempre).
    'migraciones' => [
        'reparaciones' => [
            'database/migrations/2026_06_20_000001_create_core_contactos_table.php',
            'database/migrations/2026_06_21_000001_create_reparaciones_estados_table.php',
            'database/migrations/2026_06_21_000002_create_reparaciones_equipos_table.php',
            'database/migrations/2026_06_21_000003_create_reparaciones_table.php',
            'database/migrations/2026_06_21_000004_create_reparaciones_adjuntos_table.php',
            'database/migrations/2026_06_21_000005_create_reparaciones_tickets_table.php',
            'database/migrations/2026_06_22_000001_create_configuracion_reparaciones_table.php',
            'database/migrations/2026_06_22_000002_create_reparaciones_auditoria_table.php',
            'database/migrations/2026_06_22_000003_add_production_indexes_reparaciones.php',
            'database/migrations/2026_06_22_000004_add_miniatura_to_reparaciones_adjuntos_table.php',
            'database/migrations/2026_07_13_000001_add_prioridad_fecha_estimada_to_reparaciones_table.php',
            'database/migrations/2026_07_15_000001_add_pin_telefono_to_reparaciones_table.php',
            'database/migrations/2026_07_15_000002_add_entrega_parcial_to_reparaciones_table.php',
        ],
    ],
];
