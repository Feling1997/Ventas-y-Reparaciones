<?php

declare(strict_types=1);

namespace Ventas\Backups\Application;

use Carbon\CarbonImmutable;
use FilesystemIterator;
use Phar;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use Ventas\Backups\Domain\Repositorios\BackblazeStorageRepository;
use Ventas\Backups\Domain\Repositorios\CatalogoBackupsRepository;
use Ventas\Backups\Domain\Repositorios\DirectorioBackups;
use Ventas\Backups\Domain\Repositorios\EntornoBackups;
use Ventas\Backups\Domain\Repositorios\EstadoBackupsRepository;
use Ventas\Backups\Domain\Repositorios\ExportadorBasesBackup;

final class GestionarBackups
{
    public function __construct(
        private readonly ConfiguracionBackups $configuracion,
        private readonly DirectorioBackups $directorios,
        private readonly CatalogoBackupsRepository $catalogo,
        private readonly ExportadorBasesBackup $exportador,
        private readonly EstadoBackupsRepository $estado,
        private readonly BackblazeStorageRepository $externa,
        private readonly EntornoBackups $entorno,
    ) {
    }

    public function crear(string $origen = 'manual'): array
    {
        if (!in_array($origen, ['manual', 'automatico'], true)) {
            throw new RuntimeException('Origen de backup inválido.');
        }
        $resultado = $this->estado->exclusivo(function () use ($origen): array {
            set_time_limit(1800);
            $inicio = ['fecha' => CarbonImmutable::now()->toIso8601String(), 'estado' => 'procesando'];
            $this->estado->guardar($origen, $inicio);
            try {
                $archivo = $this->generar($origen);
                $this->estado->guardar($origen, array_merge($inicio, ['estado' => 'OK', 'archivo' => $archivo['nombre'], 'tamano' => $archivo['tamano']]));
            } catch (Throwable $error) {
                $mensaje = get_class($error) === RuntimeException::class ? $error->getMessage() : 'No se pudo completar el backup. Revisá permisos, espacio y conexión a las bases.';
                $this->estado->guardar($origen, array_merge($inicio, ['estado' => 'ERROR', 'mensaje' => $mensaje]));
                throw new RuntimeException($mensaje, 0, $error);
            }

            return $archivo;
        });

        return $resultado;
    }

    public function listar(): array
    {
        $ruta = $this->configuracion->obtener()['ruta'];
        $archivos = is_dir($ruta) ? $this->catalogo->listar($this->directorios->validar($ruta)['ruta']) : [];

        return $archivos;
    }

    public function ruta(string $nombre): string
    {
        $directorio = $this->directorios->validar($this->configuracion->obtener()['ruta'])['ruta'];
        $this->catalogo->obtener($directorio, $nombre, true);

        return $directorio . '/' . $nombre;
    }

    public function eliminar(string $nombre): void
    {
        $this->estado->exclusivo(function () use ($nombre): void {
            $directorio = $this->directorios->validar($this->configuracion->obtener()['ruta'])['ruta'];
            $this->catalogo->eliminar($directorio, $nombre);
        });
    }

    public function subir(): array
    {
        $resultado = $this->estado->exclusivo(function (): array {
            $config = $this->configuracion->externa();
            if (!$this->externa->configurado($config)) {
                throw new RuntimeException('Backblaze no está configurado. El backup local permanece disponible.');
            }
            $ultimo = $this->listar()[0] ?? null;
            if ($ultimo === null) {
                throw new RuntimeException('Primero creá un backup local válido.');
            }
            $subida = $this->externa->subir($this->ruta($ultimo['nombre']), $config);
            $ok = ($subida['ok'] ?? false) && !empty($subida['fileId']);
            $this->estado->guardar('externa', ['fecha' => CarbonImmutable::now()->toIso8601String(), 'estado' => $ok ? 'OK' : 'ERROR', 'archivo' => $ultimo['nombre']]);
            if (!$ok) {
                throw new RuntimeException('No se pudo confirmar la copia en Backblaze. Revisá credenciales, permisos del bucket y conexión. El backup local se conserva.');
            }

            return ['ok' => true, 'mensaje' => 'Copia externa confirmada en Backblaze.', 'archivo' => $ultimo['nombre']];
        });

        return $resultado;
    }

    private function generar(string $origen): array
    {
        $config = $this->configuracion->obtener();
        $directorio = $this->directorios->validar($config['ruta'], true)['ruta'];
        $nombre = 'erp_backup_' . CarbonImmutable::now()->format('Ymd_His') . '_' . bin2hex(random_bytes(8));
        $temporal = $this->estado->directorio() . '/' . $nombre;
        if (!mkdir($temporal, 0700)) {
            throw new RuntimeException('No se pudo crear el espacio temporal del backup.');
        }
        $tar = $temporal . '/respaldo.tar';
        $destino = $directorio . '/' . $nombre . '.tar.gz';
        try {
            $bases = $this->exportador->exportar($temporal);
            $archivo = new PharData($tar);
            $agregadas = [];
            foreach ($bases as $base) {
                if (!isset($agregadas[$base['archivo']])) {
                    $archivo->addFile($temporal . '/' . $base['archivo'], 'bases/' . $base['archivo']);
                    $agregadas[$base['archivo']] = true;
                }
            }
            $incluidos = [];
            $raizSistema = $this->entorno->raizSistema();
            foreach ($this->entorno->carpetasIncluidas() as $relativo) {
                $raiz = $this->entorno->rutaAbsoluta($relativo);
                if (is_dir($raiz) && !is_link($raiz)) {
                    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS));
                    foreach ($iterador as $item) {
                        if ($item->isFile() && !$item->isLink() && !preg_match('~(?:^|[\\\/])(?:\.env|[^\\\/]+\.(?:php|key|pem|p12|pfx))$~i', $item->getPathname())) {
                            $local = str_replace('\\', '/', substr($item->getPathname(), strlen($raizSistema) + 1));
                            $archivo->addFile($item->getPathname(), 'archivos/' . $local);
                            $incluidos[] = $local;
                        }
                    }
                }
            }
            $manifiesto = ['formato' => 'erp-backup-v1', 'fecha' => CarbonImmutable::now()->format('Y-m-d\TH:i:s.uP'), 'origen' => $origen,
                'version' => $this->entorno->versionSistema(), 'bases' => $bases, 'archivos' => $incluidos,
                'excluido' => ['Código y dependencias', '.env y credenciales de infraestructura', 'Sesiones, cachés y colas', 'Secretos de configuraciones', 'Antiguo módulo Python/SQLite'],
                'consistencia' => 'Snapshot independiente por base; crear sin operaciones comerciales para una copia coordinada de las tres bases.'];
            $archivo->addFromString('manifiesto.json', json_encode($manifiesto, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $archivo->compress(Phar::GZ);
            unset($archivo);
            $comprobacion = new PharData($tar . '.gz');
            if (!$comprobacion->offsetExists('manifiesto.json') || count($bases) !== 3) {
                throw new RuntimeException('El archivo de backup no contiene todas las bases esperadas.');
            }
            foreach ($bases as $base) {
                if (!$comprobacion->offsetExists('bases/' . $base['archivo']) || $comprobacion['bases/' . $base['archivo']]->getSize() <= 0) {
                    throw new RuntimeException('Una base quedó vacía en el archivo de respaldo.');
                }
            }
            unset($comprobacion);
            if (!copy($tar . '.gz', $destino) || !is_file($destino) || filesize($destino) <= 0
                || !hash_equals(hash_file('sha256', $tar . '.gz'), hash_file('sha256', $destino))) {
                throw new RuntimeException('No se pudo verificar la copia en el destino configurado.');
            }
            $datos = ['nombre' => basename($destino), 'fecha' => $manifiesto['fecha'], 'origen' => $origen, 'tamano' => filesize($destino),
                'sha256' => hash_file('sha256', $destino), 'estado' => 'Verificado', 'bases' => array_keys($bases), 'mapeo' => $bases, 'dumps' => count($agregadas), 'archivos' => count($incluidos)];
            $this->catalogo->registrar($directorio, $datos);
            try {
                $this->catalogo->retener($directorio, $config['retencion']);
            } catch (Throwable) {
                $datos['advertencia'] = 'Backup creado; no se pudo completar la retención. Revisá los permisos de los backups anteriores.';
            }
        } catch (Throwable $error) {
            if (is_file($destino)) {
                @unlink($destino);
                @unlink($destino . '.json');
            }
            throw $error;
        } finally {
            // Sólo archivos del directorio temporal aleatorio creado por esta ejecución.
            foreach (glob($temporal . '/*') ?: [] as $residuo) {
                if (is_file($residuo)) {
                    @unlink($residuo);
                }
            }
            @rmdir($temporal);
        }

        return $datos;
    }
}
