<?php

declare(strict_types=1);

return [
    'mysqldump' => env('BACKUP_MYSQLDUMP', ''),
    'archivos' => [
        'storage/app/private/reparaciones',
        'storage/app/private/ventas',
        'storage/app/public',
        'almacenamiento/tickets',
        'publico/assets/img',
    ],
];
