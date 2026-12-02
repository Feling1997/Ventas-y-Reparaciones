<?php

declare(strict_types=1);

namespace Tests\Unit\Backups;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use PharData;
use ReflectionClass;
use RuntimeException;
use Tests\TestCase;
use Ventas\Backups\Application\ConfiguracionBackups;
use Ventas\Backups\Application\ConsultarEstadoBackups;
use Ventas\Backups\Application\GestionarBackups;
use Ventas\Backups\Application\ProgramarBackupDiario;
use Ventas\Backups\Domain\Repositorios\BackblazeStorageRepository;
use Ventas\Backups\Domain\Repositorios\ExportadorBasesBackup;
use Ventas\Backups\Infrastructure\CatalogoBackups;
use Ventas\Backups\Infrastructure\DirectorioBackup;
use Ventas\Backups\Infrastructure\EstadoBackups;
use Ventas\Backups\Infrastructure\LaravelEntornoBackups;
use Ventas\Backups\Infrastructure\MysqlExportadorBasesBackup;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Sistema\Application\PresentarDiagnosticoSistema;

final class HerramientasSistemaTest extends TestCase
{
    private string $temporal;
    private array $datos;
    private ConfiguracionBackups $configuracion;
    private DirectorioBackup $directorio;
    private CatalogoBackups $catalogo;
    private EstadoBackups $estado;
    private GestionarBackups $backups;
    private bool $fallar = false;
    private bool $b2 = false;
    private int $exportaciones = 0;
    private BackblazeStorageRepository $externa;
    private LaravelEntornoBackups $entorno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporal = storage_path('framework/prueba-backups-' . bin2hex(random_bytes(6)));
        mkdir($this->temporal, 0700, true);
        config(['app.key' => 'clave-fixture-sin-secretos', 'backups.estado_directorio' => $this->temporal . '/estado', 'backups.archivos' => []]);
        $this->datos = ['backup_ruta_local' => $this->temporal . '/destino', 'backup_automatico' => '0', 'backup_hora' => '22:00', 'backup_zona_horaria' => 'America/Asuncion', 'backup_retencion' => '30'];
        $repo = $this->createMock(ConfiguracionRepository::class);
        $repo->method('obtenerGeneral')->willReturnCallback(fn (): array => $this->datos);
        $repo->method('guardar')->willReturnCallback(function (array $datos): bool {
            $this->datos = array_merge($this->datos, $datos);

            return true;
        });
        $this->directorio = new DirectorioBackup();
        $this->entorno = new LaravelEntornoBackups();
        $this->configuracion = new ConfiguracionBackups($repo, $this->directorio, $this->entorno);
        $this->catalogo = new CatalogoBackups();
        $this->estado = new EstadoBackups();
        $exportador = $this->createMock(ExportadorBasesBackup::class);
        $exportador->method('exportar')->willReturnCallback(function (string $ruta): array {
            if ($this->fallar) {
                throw new RuntimeException('Fallo controlado de exportación.');
            }
            $this->exportaciones++;
            $bases = [];
            foreach (['sistema_core', 'sistema_ventas', 'sistema_reparaciones'] as $base) {
                file_put_contents($ruta . '/' . $base . '.sql', '-- fixture SQL ' . $base);
                $bases[$base] = ['archivo' => $base . '.sql'];
            }

            return $bases;
        });
        $this->externa = $this->createMock(BackblazeStorageRepository::class);
        $this->externa->method('configurado')->willReturnCallback(fn (): bool => $this->b2);
        $this->externa->method('subir')->willReturn(['ok' => false]);
        $this->backups = new GestionarBackups($this->configuracion, $this->directorio, $this->catalogo, $exportador, $this->estado, $this->externa, $this->entorno);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        $real = realpath($this->temporal);
        $raiz = realpath(storage_path('framework'));
        if ($real !== false && $raiz !== false && str_starts_with($real, $raiz . DIRECTORY_SEPARATOR . 'prueba-backups-')) {
            File::deleteDirectory($real);
        }
        parent::tearDown();
    }

    public function test_configuracion_persistida_y_directorio_verificado(): void
    {
        $datos = $this->configuracion->guardar(['ruta' => $this->temporal . '/nuevo destino', 'automatico' => true, 'hora' => '21:35', 'zona' => 'America/Asuncion', 'retencion' => 30]);
        self::assertTrue($datos['automatico']);
        self::assertSame('21:35', $datos['hora']);
        self::assertDirectoryExists($datos['ruta']);
        self::assertSame([], glob($datos['ruta'] . '/.erp-escritura-*'));
        self::assertArrayHasKey('espacio', $this->directorio->validar($datos['ruta']));
    }

    public function test_rutas_manipuladas_y_destinos_no_utilizables_se_rechazan(): void
    {
        file_put_contents($this->temporal . '/archivo', 'no es carpeta');
        foreach ([$this->temporal . '/../ajena', 'relativa', 'C:/', 'D:/Backups/../Windows', '//servidor/recurso', 'C:/Backups/con.txt', public_path('backup'), $this->temporal . '/archivo'] as $ruta) {
            $rechazada = false;
            try {
                $this->directorio->validar($ruta, true);
            } catch (RuntimeException) {
                $rechazada = true;
            }
            self::assertTrue($rechazada, $ruta);
        }
    }

    public function test_archivo_real_catalogo_integridad_y_eliminacion_acotada(): void
    {
        $backup = $this->backups->crear();
        $ruta = $this->backups->ruta($backup['nombre']);
        self::assertGreaterThan(0, filesize($ruta));
        $archivo = new PharData($ruta);
        self::assertTrue($archivo->offsetExists('manifiesto.json'));
        foreach (['sistema_core', 'sistema_ventas', 'sistema_reparaciones'] as $base) {
            self::assertTrue($archivo->offsetExists('bases/' . $base . '.sql'));
        }
        unset($archivo);
        self::assertCount(1, $this->backups->listar());
        $this->backups->eliminar($backup['nombre']);
        self::assertCount(0, $this->backups->listar());
        self::assertFileDoesNotExist($ruta);
    }

    public function test_catalogo_no_admite_traversal_firmas_falsas_o_archivos_ajenos(): void
    {
        $backup = $this->backups->crear();
        $ruta = $this->backups->ruta($backup['nombre']);
        $meta = json_decode(file_get_contents($ruta . '.json'), true);
        $meta['nombre'] = '../ajeno.txt';
        file_put_contents($ruta . '.json', json_encode($meta));
        self::assertCount(0, $this->backups->listar());
        $this->expectException(RuntimeException::class);
        $this->backups->eliminar('../ajeno.txt');
    }

    public function test_retencion_conserva_ultimos_y_no_toca_ajenos(): void
    {
        $this->datos['backup_retencion'] = '2';
        $this->backups->crear();
        file_put_contents($this->datos['backup_ruta_local'] . '/ajeno.txt', 'conservar');
        $this->backups->crear();
        $this->backups->crear();
        self::assertCount(2, $this->backups->listar());
        self::assertSame('conservar', file_get_contents($this->datos['backup_ruta_local'] . '/ajeno.txt'));
    }

    public function test_fallo_real_no_deja_archivo_y_registra_resultado(): void
    {
        $this->fallar = true;
        try {
            $this->backups->crear();
            self::fail('No debe informar éxito.');
        } catch (RuntimeException) {
            self::assertSame('ERROR', $this->estado->leer('manual')['estado']);
            self::assertSame([], $this->backups->listar());
        }
    }

    public function test_exclusion_mutua_impide_segundo_backup(): void
    {
        $this->expectException(RuntimeException::class);
        $this->estado->exclusivo(fn (): array => $this->backups->crear());
    }

    public function test_scheduler_diario_hora_activacion_y_ultimo_resultado(): void
    {
        $programador = new ProgramarBackupDiario($this->configuracion, $this->backups, $this->estado);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-09-23 21:59:00', 'America/Asuncion'));
        $programador->ejecutar();
        self::assertSame(0, $this->exportaciones);
        $this->datos['backup_automatico'] = '1';
        $programador->ejecutar();
        self::assertSame(0, $this->exportaciones);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-09-23 22:00:00', 'America/Asuncion'));
        $programador->ejecutar();
        $programador->ejecutar();
        self::assertSame(1, $this->exportaciones);
        self::assertSame('OK', $this->estado->leer('automatico')['estado']);
    }

    public function test_backblaze_sin_configuracion_o_con_fallo_conserva_backup_local(): void
    {
        $archivo = $this->backups->crear();
        foreach ([false, true] as $configurado) {
            $this->b2 = $configurado;
            try {
                $this->backups->subir();
                self::fail('La subida no debe resultar exitosa.');
            } catch (RuntimeException) {
                self::assertFileExists($this->backups->ruta($archivo['nombre']));
            }
        }
    }

    public function test_estado_no_confunde_automatico_configurado_con_ejecucion(): void
    {
        $this->backups->crear();
        $this->datos['backup_automatico'] = '1';
        $consulta = new ConsultarEstadoBackups($this->configuracion, $this->directorio, $this->catalogo, $this->estado, $this->externa, new MysqlExportadorBasesBackup());
        $resultado = $consulta->ejecutar();
        self::assertSame('WARNING', $resultado['estado']);
        self::assertFalse($resultado['backblaze']);
        self::assertNotNull($resultado['proximo']);
    }

    public function test_diagnostico_separa_seis_incidentes_y_conserva_errores_actuales(): void
    {
        $datos = array_fill_keys(['php', 'extensiones', 'mariadb', 'bases', 'migraciones', 'storage', 'backups'], ['estado' => 'OK']);
        $datos['salud'] = ['estado' => 'ERROR', 'errores_criticos' => 6, 'checks' => ['base' => ['estado' => 'OK']]];
        $datos['incidentes_criticos'] = array_fill(0, 6, ['mensaje' => 'Attempt to read property "nombre" on string']);
        $presentador = new PresentarDiagnosticoSistema();
        $resultado = $presentador->ejecutar($datos);
        self::assertSame('OK', $resultado['estado_general']);
        self::assertCount(6, $resultado['historial']);
        $datos['storage'] = ['estado' => 'ERROR', 'mensaje' => 'SQLSTATE secreto interno'];
        $resultado = $presentador->ejecutar($datos);
        self::assertSame('ERROR', $resultado['estado_general']);
        self::assertStringNotContainsString('SQLSTATE', json_encode($resultado['detalle_tecnico']));
    }

    public function test_rutas_protegidas_y_mutaciones_exigen_permiso_existente(): void
    {
        $rutas = app('router')->getRoutes();
        foreach (['backups.index', 'backups.descargar', 'sistema.diagnostico'] as $nombre) {
            self::assertContains(\Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema::class, $rutas->getByName($nombre)->gatherMiddleware());
        }
        $ref = new ReflectionClass(\Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema::class);
        $objeto = $ref->newInstanceWithoutConstructor();
        self::assertSame('backups.crear', $ref->getMethod('permisoDeRuta')->invoke($objeto, 'backups.configuracion.guardar'));
        self::assertSame('backups.ver', $ref->getMethod('permisoDeRuta')->invoke($objeto, 'backups.descargar'));
    }

    public function test_vistas_utf8_sin_json_principal_y_feedback_unico(): void
    {
        // UI-013 y UI-015: Diagnóstico y Backups en Livewire, sin JavaScript propio; eliminar pide confirmación en un modal.
        // UI-031: sin detalle técnico ni textos largos (sin <details>, <pre> ni manifiestos).
        $diagnostico = file_get_contents(base_path('src/Sistema/UI/Views/livewire/diagnostico.blade.php'));
        $backups = file_get_contents(base_path('src/Backups/UI/Views/livewire/backups.blade.php'));
        self::assertStringContainsString('Diagnóstico del sistema', $diagnostico);
        self::assertStringContainsString('Últimos incidentes', $diagnostico);
        self::assertStringNotContainsString('<details', $diagnostico . $backups);
        self::assertStringNotContainsString('<pre', $diagnostico . $backups);
        self::assertStringNotContainsString('manifiesto', $backups);
        self::assertDoesNotMatchRegularExpression('/Ã|Â|SQLite de Reparaciones/', $diagnostico . $backups);
        self::assertStringNotContainsString('<script', $diagnostico . $backups);
        self::assertStringContainsString('¿Eliminar este backup? No se puede deshacer.', $backups);
    }

    public function test_backup_real_controlado_solo_lectura(): void
    {
        if (getenv('BACKUP_REAL_CONTROLADO') !== '1') {
            self::markTestSkipped('Prueba explícita de lectura de las bases reales; no se ejecuta en la suite ordinaria.');
        }
        $config = require config_path('backups.php');
        config(['backups.archivos' => $config['archivos']]);
        $servicio = new GestionarBackups($this->configuracion, $this->directorio, $this->catalogo, new MysqlExportadorBasesBackup(), $this->estado, $this->externa, $this->entorno);
        try {
            $backup = $servicio->crear();
        } catch (\Throwable $error) {
            $causa = $error->getPrevious() ?? $error;
            throw new RuntimeException(get_class($causa) . ' en ' . basename($causa->getFile()) . ':' . $causa->getLine(), 0, $error);
        }
        $ruta = $servicio->ruta($backup['nombre']);
        $archivo = new PharData($ruta);
        $manifiesto = json_decode($archivo['manifiesto.json']->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['sistema_core', 'sistema_ventas', 'sistema_reparaciones'], array_keys($manifiesto['bases']));
        foreach ($manifiesto['bases'] as $base) {
            self::assertGreaterThan(0, $base['bytes']);
            self::assertStringContainsString('CREATE TABLE', $archivo['bases/' . $base['archivo']]->getContent());
        }
        self::assertFalse($archivo->offsetExists('.env'));
        self::assertFalse($archivo->offsetExists('reparaciones_python/reparaciones.db'));
        self::assertStringNotContainsString("'backup_b2_application_key'", $archivo['bases/' . $manifiesto['bases']['sistema_ventas']['archivo']]->getContent());
        self::assertCount(1, $servicio->listar());
        foreach ($manifiesto['archivos'] as $incluido) {
            self::assertTrue($archivo->offsetExists('archivos/' . $incluido));
        }
        $evidencia = ['fecha' => date('c'), 'formato' => 'tar.gz', 'bytes' => $backup['tamano'], 'bases' => $manifiesto['bases'], 'archivos_incluidos' => count($manifiesto['archivos']), 'catalogo_verificado' => true, 'configuracion_real_modificada' => false];
        unset($archivo);
        $servicio->eliminar($backup['nombre']);
        self::assertSame([], $servicio->listar());
        self::assertFileDoesNotExist($ruta);
        $evidencia['backup_de_prueba_eliminado'] = true;
        file_put_contents(base_path('docs/prueba-backup-controlado.json'), json_encode($evidencia, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function test_mapeo_compartido_exporta_un_solo_archivo_y_conserva_tres_conexiones(): void
    {
        $conexiones = [];
        foreach (['sistema_core', 'sistema_ventas', 'sistema_reparaciones'] as $logica) {
            $conexiones[$logica] = ['conexion' => $logica, 'config' => ['host' => '127.0.0.1', 'port' => 3306, 'database' => 'base_fixture']];
        }
        $exportador = new MysqlExportadorBasesBackup();
        $mapa = $exportador->planificar($conexiones);
        self::assertCount(1, array_unique(array_column($mapa, 'archivo')));
        $fake = $this->createMock(ExportadorBasesBackup::class);
        $fake->method('exportar')->willReturnCallback(function (string $ruta) use ($mapa): array {
            file_put_contents($ruta . '/sistema_core.sql', 'CREATE TABLE fixture (id INT);');

            return $mapa;
        });
        $servicio = new GestionarBackups($this->configuracion, $this->directorio, $this->catalogo, $fake, $this->estado, $this->externa, $this->entorno);
        $backup = $servicio->crear();
        $archivo = new PharData($servicio->ruta($backup['nombre']));
        self::assertSame(1, $backup['dumps']);
        self::assertFalse($archivo->offsetExists('bases/sistema_ventas.sql'));
        self::assertSame($mapa, json_decode($archivo['manifiesto.json']->getContent(), true)['bases']);
        $conexiones['sistema_reparaciones']['config']['database'] = 'otra_base';
        self::assertCount(2, array_unique(array_column($exportador->planificar($conexiones), 'archivo')));
        $conexiones['sistema_ventas']['config']['host'] = 'otro_servidor';
        self::assertCount(3, array_unique(array_column($exportador->planificar($conexiones), 'archivo')));
    }
}
