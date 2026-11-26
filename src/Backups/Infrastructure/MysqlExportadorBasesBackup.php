<?php

declare(strict_types=1);

namespace Ventas\Backups\Infrastructure;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Ventas\Backups\Domain\Repositorios\ExportadorBasesBackup;

final class MysqlExportadorBasesBackup implements ExportadorBasesBackup
{
    public function exportar(string $directorio): array
    {
        $binario = $this->binario();
        $version = new Process([$binario, '--version']);
        $version->mustRun();
        $mysql = !str_contains(strtolower($version->getOutput()), 'mariadb');
        $bases = [];
        $exportadas = [];
        $mapa = $this->mapa();
        foreach (['sistema_core' => 'sistema_core', 'sistema_ventas' => 'mysql', 'sistema_reparaciones' => 'sistema_reparaciones'] as $etiqueta => $conexion) {
            $referencia = $mapa[$etiqueta];
            if (!isset($exportadas[$referencia['archivo']])) {
                $db = DB::connection($conexion);
                $config = $db->getConfig();
                $base = (string) $config['database'];
                $tablas = $db->getPdo()->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
                if ($tablas === []) {
                    throw new RuntimeException('Una de las bases del sistema está vacía; no se generó un backup completo.');
                }
                $credenciales = $directorio . '/.mysql-' . bin2hex(random_bytes(8)) . '.cnf';
                $escape = static fn (string $v): string => '"' . str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', '\\r'], $v) . '"';
                $contenido = "[client]\nuser=" . $escape((string) $config['username']) . "\npassword=" . $escape((string) $config['password'])
                    . "\nhost=" . $escape((string) $config['host']) . "\nport=" . (int) $config['port'] . "\n";
                if (file_put_contents($credenciales, $contenido, LOCK_EX) === false) {
                    throw new RuntimeException('No se pudo preparar la conexión privada para exportar las bases.');
                }
                @chmod($credenciales, 0600);
                $archivo = $directorio . '/' . $referencia['archivo'];
                try {
                    $argumentos = [$binario, '--defaults-extra-file=' . $credenciales, '--single-transaction', '--skip-lock-tables',
                        '--routines', '--events', '--triggers', '--hex-blob', '--default-character-set=utf8mb4', '--result-file=' . $archivo];
                    if ($mysql) {
                        array_push($argumentos, '--no-tablespaces', '--column-statistics=0', '--set-gtid-purged=OFF');
                    }
                    $omitidas = [];
                    foreach ($tablas as $tabla) {
                        if (in_array($tabla[0], ['configuraciones', 'sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches'], true)) {
                            $argumentos[] = '--ignore-table=' . $base . '.' . $tabla[0];
                            $omitidas[] = $tabla[0];
                        }
                    }
                    $argumentos[] = $base;
                    $proceso = new Process($argumentos);
                    $proceso->setTimeout(900);
                    $proceso->run();
                    if (!$proceso->isSuccessful() || !is_file($archivo) || filesize($archivo) === 0) {
                        throw new RuntimeException('No se pudo exportar ' . $etiqueta . '. Verificá conexión, permisos de lectura y compatibilidad de mysqldump.');
                    }
                    if (in_array('configuraciones', $omitidas, true)) {
                        $this->configuracionSinSecretos($db->getPdo(), $archivo);
                    }
                    clearstatcache(true, $archivo);
                    $exportadas[$referencia['archivo']] = ['archivo' => $referencia['archivo'], 'base_real' => $base, 'tablas_detectadas' => count($tablas), 'exclusiones' => $omitidas, 'bytes' => filesize($archivo)];
                } finally {
                    @unlink($credenciales);
                }
            }
            $bases[$etiqueta] = array_merge($exportadas[$referencia['archivo']], $referencia);
        }

        return $bases;
    }

    public function mapa(): array
    {
        $conexiones = [];
        foreach (['sistema_core' => 'sistema_core', 'sistema_ventas' => 'mysql', 'sistema_reparaciones' => 'sistema_reparaciones'] as $logica => $conexion) {
            $conexiones[$logica] = ['conexion' => $conexion, 'config' => DB::connection($conexion)->getConfig()];
        }

        return $this->planificar($conexiones);
    }

    public function planificar(array $conexiones): array
    {
        $fisicas = [];
        $mapa = [];
        foreach ($conexiones as $logica => $datos) {
            $config = $datos['config'];
            $identidad = json_encode([$config['driver'] ?? 'mysql', $config['host'] ?? '', (string) ($config['port'] ?? '3306'), $config['unix_socket'] ?? '', $config['database']], JSON_THROW_ON_ERROR);
            $fisicas[$identidad] ??= $logica . '.sql';
            $mapa[$logica] = ['conexion' => $datos['conexion'], 'base_real' => $config['database'], 'archivo' => $fisicas[$identidad]];
        }

        return $mapa;
    }

    public function binario(): string
    {
        $ruta = (string) config('backups.mysqldump', '');
        if ($ruta === '') {
            $ruta = (new ExecutableFinder())->find('mysqldump') ?? '';
        }
        if ($ruta === '' && PHP_OS_FAMILY === 'Windows') {
            $candidatos = glob(dirname(PHP_BINARY, 3) . '/mysql/*/bin/mysqldump.exe') ?: [];
            $ruta = $candidatos[0] ?? '';
        }
        if ($ruta === '' || !is_file($ruta)) {
            throw new RuntimeException('No se encontró mysqldump. Configurá BACKUP_MYSQLDUMP con la ruta del ejecutable compatible.');
        }

        return $ruta;
    }

    private function configuracionSinSecretos(PDO $pdo, string $archivo): void
    {
        $crear = $pdo->query('SHOW CREATE TABLE `configuraciones`')->fetch(PDO::FETCH_ASSOC);
        $salida = fopen($archivo, 'ab');
        if ($salida === false) {
            throw new RuntimeException('No se pudo agregar la configuración al respaldo.');
        }
        try {
            $this->escribir($salida, "\nSET NAMES utf8mb4;\nDROP TABLE IF EXISTS `configuraciones`;\n" . $crear['Create Table'] . ";\n");
            $consulta = $pdo->query('SELECT * FROM `configuraciones`');
            while (($fila = $consulta->fetch(PDO::FETCH_ASSOC)) !== false) {
                if (!preg_match('/(?:password|secret|token|application_key|key_id|clave_privada)/i', (string) ($fila['clave'] ?? ''))) {
                    $columnas = array_map(static fn (string $c): string => '`' . str_replace('`', '``', $c) . '`', array_keys($fila));
                    $valores = array_map(static fn (mixed $v): string => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($fila));
                    $this->escribir($salida, 'INSERT INTO `configuraciones` (' . implode(',', $columnas) . ') VALUES (' . implode(',', $valores) . ");\n");
                }
            }
        } finally {
            fclose($salida);
        }
    }

    private function escribir(mixed $salida, string $texto): void
    {
        if (fwrite($salida, $texto) !== strlen($texto)) {
            throw new RuntimeException('No se pudo escribir el dump completo. Revisá el espacio disponible.');
        }
    }
}
