<?php

declare(strict_types=1);

namespace Ventas\Backups\Infrastructure;

use RuntimeException;
use Ventas\Backups\Domain\Repositorios\DirectorioBackups;

final class DirectorioBackup implements DirectorioBackups
{
    public function validar(string $ruta, bool $crear = false): array
    {
        $ruta = rtrim(str_replace('\\', '/', trim($ruta)), '/');
        $windows = preg_match('/^[A-Za-z]:\//', $ruta) === 1;
        $partes = explode('/', $windows ? substr($ruta, 3) : ltrim($ruta, '/'));
        if ((!$windows && !str_starts_with($ruta, '/')) || str_starts_with($ruta, '//') || strlen($ruta) < 4
            || preg_match('/[\x00-\x1F<>"|?*]/', $ruta) || str_contains($windows ? substr($ruta, 2) : $ruta, ':')) {
            throw new RuntimeException('Ingresá una ruta absoluta local válida para los backups.');
        }
        foreach ($partes as $parte) {
            if ($parte === '' || in_array($parte, ['.', '..'], true) || preg_match('/[. ]$/', $parte)
                || preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(?:\.|$)/i', $parte)) {
                throw new RuntimeException('La ruta contiene componentes no permitidos.');
            }
        }
        $publico = strtolower(str_replace('\\', '/', public_path()));
        $normal = strtolower($ruta);
        foreach (['SystemRoot', 'ProgramFiles', 'ProgramFiles(x86)'] as $variable) {
            $protegida = strtolower(str_replace('\\', '/', (string) getenv($variable)));
            if ($protegida !== '' && ($normal === $protegida || str_starts_with($normal, $protegida . '/'))) {
                throw new RuntimeException('No se permite usar una carpeta del sistema operativo como destino de backups.');
            }
        }
        if ($normal === $publico || str_starts_with($normal, $publico . '/')
            || in_array($normal, array_map(static fn (string $p): string => strtolower(str_replace('\\', '/', $p)), [base_path(), storage_path(), config_path()]), true)) {
            throw new RuntimeException('Elegí una carpeta exclusiva de backups fuera del directorio público.');
        }
        $ancestro = $ruta;
        while (!file_exists($ancestro) && dirname($ancestro) !== $ancestro) {
            $ancestro = dirname($ancestro);
        }
        $real = realpath($ancestro);
        if ($real === false || !is_dir($ancestro) || is_link($ancestro)
            || strtolower(str_replace('\\', '/', $real)) !== strtolower($ancestro)) {
            throw new RuntimeException('La carpeta debe estar en una unidad local accesible, sin enlaces ni redirecciones.');
        }
        if (!is_dir($ruta) && $crear && !@mkdir($ruta, 0700, true) && !is_dir($ruta)) {
            throw new RuntimeException('No se pudo crear la carpeta. Revisá la unidad y los permisos.');
        }
        if (!is_dir($ruta) || !is_writable($ruta)) {
            throw new RuntimeException('La carpeta de backups no existe o no permite escritura.');
        }
        $prueba = $ruta . '/.erp-escritura-' . bin2hex(random_bytes(8));
        $archivo = @fopen($prueba, 'x+b');
        if ($archivo === false) {
            throw new RuntimeException('No se pudo crear un archivo de prueba en la carpeta de backups.');
        }
        try {
            if (fwrite($archivo, 'erp') !== 3 || !fflush($archivo)) {
                throw new RuntimeException('La carpeta no permite guardar archivos completos.');
            }
            rewind($archivo);
            if (fread($archivo, 3) !== 'erp') {
                throw new RuntimeException('No se pudo leer el archivo de comprobación en el destino.');
            }
        } finally {
            fclose($archivo);
            @unlink($prueba);
        }
        $espacio = @disk_free_space($ruta);

        return ['ruta' => $ruta, 'espacio' => $espacio === false ? null : (int) $espacio];
    }
}
