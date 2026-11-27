<?php

// Herramienta de desarrollo: revisa la sintaxis de los archivos PHP de src/Backups.
// Un solo inicio y un solo final (DEC-2026-11-26-02): sin exit ni continue.
$base = __DIR__ . '/../Backups';
$errores = [];
$iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));

foreach ($iterador as $archivo) {
    if ($archivo->isFile() && strtolower($archivo->getExtension()) === 'php') {
        $ruta = $archivo->getPathname();
        $salida = [];
        $codigo = 0;
        exec('php -l ' . escapeshellarg($ruta), $salida, $codigo);

        if ($codigo !== 0) {
            $errores[$ruta] = implode("\n", $salida);
        }
    }
}

if ($errores === []) {
    echo "No syntax errors in src/Backups\n";
} else {
    foreach ($errores as $ruta => $mensaje) {
        echo "FILE: $ruta\n" . $mensaje . "\n\n";
    }
}
