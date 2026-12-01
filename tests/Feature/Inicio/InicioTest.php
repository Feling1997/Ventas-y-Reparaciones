<?php

declare(strict_types=1);

namespace Tests\Feature\Inicio;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Tests\TestCase;
use Ventas\Auth\Application\ResolverRutaInicial;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Roles\Domain\Repositorios\RolRepository;
use Ventas\Usuarios\Domain\Entidades\UsuarioCore;
use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;
use Ventas\Estadisticas\Domain\Repositorios\EstadisticasRepository;
use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;
use Ventas\Estadisticas\Infrastructure\MySQLEstadisticasRepository;
use Ventas\Inicio\Application\ConsultarInicio;
use Ventas\Inicio\Domain\Repositorios\ResumenInicioRepository;
use Ventas\Inicio\Infrastructure\ResumenInicioExistenteRepository;
use Ventas\Inicio\Infrastructure\RutasInicio;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Usuarios\Domain\Entidades\PermisosUsuario;
use Ventas\Usuarios\Domain\Entidades\CredencialesUsuario;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;
use Ventas\Ventas\Infrastructure\MySQLVentaRepository;

final class InicioTest extends TestCase
{
    private array $permisos = [];
    private array $configuracion = [];
    private ?array $sesion = ['id' => 21, 'usuario' => 'operador'];
    private ResumenInicioRepository $resumen;
    private Container $container;
    private bool $tecnico = false;

    protected function setUp(): void
    {
        parent::setUp();
        // Aislamiento explícito: ninguna conexión de esta prueba apunta a MySQL real.
        foreach (array_keys(config('database.connections')) as $conexion) {
            config(['database.connections.'.$conexion => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($conexion);
        }
        config(['session.driver' => 'array', 'cache.default' => 'array']);
        DB::connection('sistema_core')->statement('CREATE TABLE roles (id INTEGER, nombre TEXT)');
        $usuarios = $this->createMock(UsuarioRepository::class);
        $usuarios->method('buscarPorId')->willReturnCallback(fn (): UsuarioCore => $this->usuario($this->tecnico));
        $usuarios->method('autenticarSistema')->willReturnCallback(fn (): UsuarioCore => $this->usuario(true));
        $usuarios->method('buscarCredencialesPorUsuario')->willReturn(new CredencialesUsuario(21, 'operador', password_hash('fixture-clave', PASSWORD_BCRYPT), 'VENDEDOR', true, PermisosUsuario::ninguno()));
        $this->app->instance(UsuarioRepository::class, $usuarios);
        $permisos = $this->createMock(PermisoRepository::class);
        $permisos->method('usuarioTienePermiso')->willReturnCallback(fn (int $id, string $permiso): bool => in_array($permiso, $this->permisos, true));
        $permisos->method('permisosDeRol')->willReturnCallback(fn (): array => $this->permisos);
        $this->app->instance(PermisoRepository::class, $permisos);
        $this->app->instance(RolRepository::class, $this->createMock(RolRepository::class));
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerGeneral')->willReturnCallback(fn (): array => $this->configuracion);
        $configuracion->method('obtenerAuth')->willReturnCallback(fn (): array => $this->configuracion);
        $this->app->instance(ConfiguracionRepository::class, $configuracion);
        $sesiones = $this->createMock(SesionAuthRepository::class);
        $sesiones->method('obtenerUsuario')->willReturnCallback(fn (): ?array => $this->sesion);
        $sesiones->method('guardarUsuario')->willReturnCallback(function (array $usuario): void { $this->sesion = $usuario; });
        $sesiones->method('limpiar')->willReturnCallback(function (): void { $this->sesion = null; });
        $this->container = $this->app->make(Container::class);
        $this->container->instance(ConfiguracionRepository::class, $configuracion);
        $this->container->instance(SesionAuthRepository::class, $sesiones);
        $this->container->instance(PDO::class, new PDO('sqlite::memory:'));
        $formateador = new FormateadorMoneda($this->createMock(MonedaRepository::class));
        $this->app->instance(FormateadorMoneda::class, $formateador);
        $this->resumen = $this->createMock(ResumenInicioRepository::class);
        $this->app->instance(ResumenInicioRepository::class, $this->resumen);
    }

    public function test_inicio_autenticado_sin_permisos_y_primera_opcion_del_menu(): void
    {
        foreach (['resumen', 'importes', 'evolucion', 'stock', 'recientes'] as $metodo) {
            $this->resumen->expects(self::never())->method($metodo);
        }
        $respuesta = $this->withSession(['usuario_logueado' => $this->sesion])->get('/inicio');
        $respuesta->assertOk()->assertSee('Bienvenido al sistema')->assertDontSee('Ganancia estimada');
        $dom = new \DOMDocument();
        @$dom->loadHTML($respuesta->getContent());
        $xpath = new \DOMXPath($dom);
        $primero = $xpath->query('//aside[@id="menu-lateral"]//nav//a')->item(0);
        self::assertSame('Inicio', trim($primero->textContent));
        self::assertSame('page', $primero->getAttribute('aria-current'));
        self::assertStringEndsWith('/inicio', $primero->getAttribute('href'));
        self::assertTrue($primero->hasAttribute('wire:navigate'));
    }

    public function test_anonimo_requiere_login_y_la_raiz_no_crea_un_bucle(): void
    {
        $this->sesion = null;
        $this->get('/inicio')->assertRedirect('/login');
        $this->get('/inicio', ['Accept' => 'application/json'])->assertUnauthorized();
        $this->sesion = ['id' => 21];
        $this->withSession(['usuario_logueado' => $this->sesion])->get('/')->assertRedirect('/inicio');
        $this->get('/inicio')->assertOk();
    }

    /** UI-026: Inicio es un componente Livewire con Tailwind; sin iframe, AdminLTE, Bootstrap, Chart.js ni JavaScript propio. */
    public function test_inicio_en_livewire_y_tailwind_sin_adminlte(): void
    {
        $this->permisos = ['ventas.ver', 'ventas.crear', 'estadisticas.ver', 'stock.ver'];
        $this->resumen->method('resumen')->willReturn(['ventas' => 3, 'unidades' => '2']);
        $this->resumen->method('stock')->willReturn(['bajo_minimo' => 2]);
        $this->resumen->method('evolucion')->willReturn([['indice' => 6, 'ventas' => 3], ['indice' => 5, 'ventas' => 1]]);
        $respuesta = $this->withSession(['usuario_logueado' => $this->sesion])->get('/inicio');
        $html = strtolower((string) $respuesta->getContent());
        $respuesta->assertOk()->assertSeeLivewire('inicio::inicio')->assertSee('Ventas · últimos 7 días')->assertSee('Nueva venta')->assertSee('Revisar stock');
        // Cada cuadro lleva a su listado ya filtrado: ventas de hoy, estadísticas de hoy y alertas de stock.
        $hoy = (new \DateTimeImmutable('now', new \DateTimeZone((string) config('app.timezone'))))->format('Y-m-d');
        self::assertStringContainsString('/ventas?fecha_desde=' . $hoy . '&amp;fecha_hasta=' . $hoy, $html);
        self::assertStringContainsString('/estadisticas?periodo=hoy', $html);
        self::assertStringContainsString('/stock?tipo=alertas', $html);
        foreach (['adminlte', 'bootstrap', '<iframe', 'chart.umd', 'inicio-dashboard.js', 'inicio-marco.js', 'inicio.css'] as $prohibido) {
            self::assertStringNotContainsString($prohibido, $html, $prohibido);
        }
        // La barra de hoy (3 ventas) mide el alto completo y la de ayer (1 venta) un tercio: 120 px y 40 px.
        self::assertStringContainsString('height: 120px', $html);
        self::assertStringContainsString('height: 40px', $html);
        foreach (['src/Inicio/UI/Http/Controllers/InicioController.php', 'src/Inicio/UI/Views/index.blade.php', 'src/Inicio/UI/Views/dashboard.blade.php',
            'src/Inicio/UI/Views/componentes/actividad.blade.php', 'public/js/inicio-dashboard.js', 'public/js/inicio-marco.js', 'public/css/inicio.css',
            'public/vendor/adminlte4/dist/css/adminlte.css', 'src/Core/UI/Views/layouts/app.blade.php'] as $archivo) {
            self::assertFileDoesNotExist(base_path($archivo), $archivo);
        }
    }

    public function test_login_redirige_a_inicio_y_conserva_url_intencional(): void
    {
        $this->sesion = null;
        $this->post('/login', ['usuario' => 'operador', 'clave' => 'fixture-clave'])->assertRedirect('/inicio');
        $this->withSession(['url.intended' => '/productos'])->post('/login', ['usuario' => 'operador', 'clave' => 'fixture-clave'])->assertRedirect('/productos');
    }

    public function test_acceso_local_y_retorno_despues_de_sistema(): void
    {
        $this->sesion = null;
        $this->configuracion = ['auth_modo' => 'local_directo', 'acceso_local_usuario_id' => '21'];
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/')->assertRedirect('/inicio');
        self::assertTrue($this->sesion['acceso_local']);
        $this->withSession(['usuario_logueado' => $this->sesion])->post('/acceso-administrativo', ['usuario' => 'sistema', 'clave' => 'fixture'])->assertRedirect('/inicio');
        $this->post('/logout')->assertRedirect('/');
        self::assertNull($this->sesion);
        $this->get('/')->assertRedirect('/inicio');
        self::assertTrue($this->sesion['acceso_local']);
    }

    public function test_usuario_sistema_entra_al_inicio(): void
    {
        $this->tecnico = true;
        // UI-031: Funcionalidades salió del menú; la cuenta «sistema» también entra al Inicio.
        self::assertSame('/inicio', $this->app->make(ResolverRutaInicial::class)->ejecutar(['id' => 21]));
        // Un programador (rol Técnico del sistema) que entra con su propio usuario va al Inicio.
        self::assertSame('/inicio', $this->app->make(ResolverRutaInicial::class)->ejecutar(['id' => 21, 'usuario' => 'franco']));
        $this->withSession(['usuario_logueado' => ['id' => 21]])->get('/')->assertRedirect('/inicio');
    }

    public function test_vendedor_solo_crea_ventas_sin_consultar_indicadores_ni_clientes(): void
    {
        $this->permisos = ['ventas.crear', 'productos.ver'];
        foreach (['resumen', 'importes', 'evolucion', 'stock', 'recientes'] as $metodo) {
            $this->resumen->expects(self::never())->method($metodo);
        }
        $datos = $this->consultar();
        self::assertSame(['Nueva venta', 'Productos'], array_column($datos['accesos'], 'titulo'));
        self::assertSame([], $datos['tarjetas']);
        self::assertNull($datos['actividad']);
    }

    public function test_modulos_desactivados_impiden_consultas_incluso_para_sistema(): void
    {
        $this->tecnico = true;
        foreach (['ventas', 'stock', 'productos', 'clientes', 'presupuestos', 'cuentascorrientes'] as $modulo) {
            $this->configuracion['modulo_'.$modulo.'_habilitado'] = '0';
        }
        foreach (['resumen', 'importes', 'evolucion', 'stock', 'recientes'] as $metodo) {
            $this->resumen->expects(self::never())->method($metodo);
        }
        $datos = $this->consultar();
        self::assertSame([], $datos['tarjetas']);
        self::assertSame([], $datos['accesos']);
        self::assertNull($datos['stock']);
    }

    public function test_sin_estadisticas_no_consulta_ni_expone_ganancias(): void
    {
        $this->permisos = ['ventas.ver', 'estadisticas.ver'];
        $this->configuracion['modulo_estadisticas_habilitado'] = '0';
        $this->resumen->method('resumen')->willReturn(['ventas' => 0, 'unidades' => '0']);
        $this->resumen->expects(self::never())->method('importes');
        $datos = $this->consultar();
        self::assertSame(['Ventas del día', 'Unidades vendidas'], array_column($datos['tarjetas'], 'titulo'));
        self::assertNull($datos['estadisticas_url']);
    }

    public function test_importes_separados_y_grafico_completa_dias_sin_ventas(): void
    {
        $this->permisos = ['ventas.ver', 'estadisticas.ver', 'stock.ver'];
        $this->resumen->expects(self::once())->method('resumen')->willReturn(['ventas' => 3, 'unidades' => '2.125']);
        $this->resumen->expects(self::once())->method('importes')->willReturn([
            $this->moneda('ARS') + ['facturacion' => '100', 'ganancia' => '30'],
            $this->moneda('USD') + ['facturacion' => '10', 'ganancia' => '2'],
        ]);
        $this->resumen->expects(self::once())->method('evolucion')->willReturn([['indice' => 6, 'ventas' => 2], ['indice' => 6, 'ventas' => 1]]);
        $this->resumen->method('stock')->willReturn(['bajo_minimo' => 4]);
        $this->resumen->method('recientes')->willReturn([$this->moneda('USD') + ['id' => 7, 'fecha' => '2026-10-10 09:00:00', 'cliente_nombre' => 'Cliente fixture', 'total' => '10', 'estado' => 'REGISTRADA']]);
        $datos = $this->consultar();
        self::assertSame(['ARS · $ 100,00', 'USD · US$ 10,00'], $datos['tarjetas'][2]['valores']);
        self::assertSame(['ARS · $ 30,00', 'USD · US$ 2,00'], $datos['tarjetas'][3]['valores']);
        self::assertSame(['2,125'], $datos['tarjetas'][1]['valores']);
        self::assertCount(7, $datos['grafico']['datos']['dias']);
        self::assertSame(0, $datos['grafico']['datos']['dias'][0]['ventas']);
        self::assertSame(3, $datos['grafico']['datos']['dias'][6]['ventas']);
        self::assertStringEndsWith('/ventas?ver=7', $datos['actividad']['datos'][0]['url']);
        self::assertSame('REGISTRADA', $datos['actividad']['datos'][0]['estado']);
        self::assertSame(4, $datos['stock']['cantidad']);
        self::assertSame('America/Asuncion', $datos['zona']);
    }

    public function test_error_de_consulta_no_se_convierte_en_cero_ni_expone_detalles(): void
    {
        $this->permisos = ['ventas.ver', 'estadisticas.ver', 'stock.ver'];
        foreach (['resumen', 'importes', 'evolucion', 'stock', 'recientes'] as $metodo) {
            $this->resumen->method($metodo)->willThrowException(new RuntimeException('SQL secreto fixture'));
        }
        $datos = $this->consultar();
        foreach ($datos['tarjetas'] as $tarjeta) {
            self::assertSame('error', $tarjeta['estado']);
            self::assertSame([], $tarjeta['valores']);
        }
        self::assertNull($datos['stock']['cantidad']);
        $this->withSession(['usuario_logueado' => $this->sesion])->get('/inicio')->assertOk()->assertSee('No disponible')->assertDontSee('SQL secreto');
    }

    public function test_estado_vacio_y_rutas_faltantes_no_generan_enlaces_rotos(): void
    {
        $this->permisos = ['ventas.ver', 'estadisticas.ver', 'stock.ver', 'productos.ver'];
        $this->resumen->method('resumen')->willReturn(['ventas' => 0, 'unidades' => '0']);
        $this->resumen->method('stock')->willReturn(['bajo_minimo' => 0]);
        $datos = $this->app->make(ConsultarInicio::class)->ejecutar(21, new DateTimeImmutable('2026-10-10'), []);
        self::assertSame([], $datos['accesos']);
        self::assertSame(0, $datos['grafico']['datos']['total']);
        $this->withSession(['usuario_logueado' => $this->sesion])->get('/inicio')->assertOk()
            ->assertSee('Sin ventas registradas hoy.')->assertSee('No hay actividad reciente.')->assertSee('Sin stock crítico');
    }

    public function test_consultas_reales_en_sqlite_usan_historia_y_no_escriben(): void
    {
        $pdo = $this->fixtureSql();
        $this->container->instance(EstadisticasRepository::class, new MySQLEstadisticasRepository($pdo));
        $this->container->instance(VentaRepository::class, new MySQLVentaRepository($pdo));
        $repository = new ResumenInicioExistenteRepository($this->container);
        $periodo = PeriodoEstadisticas::desdeFiltros(['periodo' => 'hoy'], new DateTimeImmutable('2026-10-10'));
        self::assertSame(2, $repository->resumen($periodo)['ventas']);
        self::assertEquals(2.125, $repository->resumen($periodo)['unidades']);
        $importes = array_column($repository->importes($periodo), null, 'moneda_codigo');
        self::assertEquals(100, $importes['ARS']['facturacion']);
        self::assertEquals(77.5, $importes['ARS']['ganancia']);
        self::assertEquals(10, $importes['USD']['facturacion']);
        self::assertEquals(6, $importes['USD']['ganancia']);
        self::assertCount(2, $repository->recientes($periodo));
        self::assertSame('REGISTRADA', $repository->recientes($periodo)[0]['estado']);
        self::assertSame(1, $repository->stock()['bajo_minimo']);
        self::assertSame(3, (int) $pdo->query('SELECT COUNT(*) FROM ventas')->fetchColumn());
    }

    public function test_respuesta_incompleta_es_error_y_ganancia_negativa_no_es_verde(): void
    {
        $this->permisos = ['ventas.ver', 'estadisticas.ver', 'stock.ver'];
        $this->resumen->method('resumen')->willReturn([]);
        $this->resumen->method('stock')->willReturn([]);
        $this->resumen->method('importes')->willReturn([$this->moneda('ARS') + ['facturacion' => '10', 'ganancia' => '-5']]);
        $datos = $this->consultar();
        self::assertSame('error', $datos['tarjetas'][0]['estado']);
        self::assertSame('error', $datos['stock']['estado']);
        self::assertNull($datos['stock']['cantidad']);
        self::assertSame('neutro', $datos['tarjetas'][3]['color']);
        self::assertSame(['ARS · $ -5,00'], $datos['tarjetas'][3]['valores']);
    }

    public function test_evolucion_real_agrupa_monedas_solo_como_cantidades_y_limita_actividad(): void
    {
        $pdo = $this->fixtureSql();
        $pdo->sqliteCreateFunction('DATEDIFF', static fn (string $fin, string $inicio): int => (int) (new DateTimeImmutable($inicio))->diff(new DateTimeImmutable($fin))->format('%r%a'), 2);
        $pdo->sqliteCreateFunction('DATE_FORMAT', static fn (string $fecha, string $formato): string => (new DateTimeImmutable($fecha))->format($formato === '%d/%m' ? 'd/m' : 'm/Y'), 2);
        $this->container->instance(EstadisticasRepository::class, new MySQLEstadisticasRepository($pdo));
        $this->container->instance(VentaRepository::class, new MySQLVentaRepository($pdo));
        $this->app->instance(ResumenInicioRepository::class, new ResumenInicioExistenteRepository($this->container));
        $this->permisos = ['ventas.ver', 'estadisticas.ver'];
        $datos = $this->consultar();
        self::assertSame('ok', $datos['grafico']['estado']);
        self::assertSame(2, $datos['grafico']['datos']['total']);
        self::assertSame(2, $datos['grafico']['datos']['dias'][6]['ventas']);
        self::assertCount(2, $datos['actividad']['datos']);
        self::assertSame(2, $datos['actividad']['datos'][0]['id']);
        self::assertSame(1, $datos['actividad']['datos'][1]['id']);
    }

    private function fixtureSql(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('CREATE TABLE ventas (id INTEGER, fecha TEXT, id_cliente INTEGER, id_forma_pago INTEGER, tipo_comprobante INTEGER, plan_pago TEXT, total NUMERIC, moneda_id INTEGER, moneda_codigo TEXT, moneda_nombre TEXT, moneda_simbolo TEXT, moneda_decimales INTEGER, moneda_separador_decimal TEXT, moneda_separador_miles TEXT, moneda_posicion_simbolo TEXT)');
        $pdo->exec('CREATE TABLE detalle_venta (id_venta INTEGER, cantidad NUMERIC, subtotal NUMERIC, costo_unit NUMERIC)');
        $pdo->exec('CREATE TABLE clientes (id INTEGER, nombre TEXT, numero_documento TEXT)');
        $pdo->exec('CREATE TABLE formas_pago (id INTEGER, nombre TEXT)');
        $pdo->exec('CREATE TABLE stock (id INTEGER, activo INTEGER, cantidad NUMERIC, stock_minimo NUMERIC, tipo_stock TEXT)');
        $pdo->exec('CREATE TABLE productos (id INTEGER, id_stock INTEGER, activo INTEGER, costo NUMERIC)');
        $pdo->exec("INSERT INTO clientes VALUES (1, 'Fixture', '')");
        $pdo->exec("INSERT INTO stock VALUES (1, 1, 1, 2, 'propio')");
        $pdo->exec('INSERT INTO productos VALUES (1, 1, 1, 999999)');
        $stmt = $pdo->prepare('INSERT INTO ventas VALUES (?, ?, 1, NULL, 97, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ([[1, '2026-10-10 09:00:00', 'ARS', 100], [2, '2026-10-10 10:00:00', 'USD', 10], [3, '2025-01-01 10:00:00', 'ARS', 9000]] as [$id, $fecha, $codigo, $total]) {
            $stmt->execute(array_merge([$id, $fecha, 'CONTADO', $total], array_values($this->moneda($codigo))));
        }
        $pdo->exec('INSERT INTO detalle_venta VALUES (1, 1.125, 100, 20), (2, 1, 10, 4), (3, 1, 9000, 1)');
        // Impide físicamente cualquier escritura de las consultas bajo prueba.
        $pdo->exec('PRAGMA query_only = ON');

        return $pdo;
    }

    private function consultar(): array
    {
        return $this->app->make(ConsultarInicio::class)->ejecutar(21, new DateTimeImmutable('2026-10-10 10:00:00', new \DateTimeZone('America/Asuncion')), $this->app->make(RutasInicio::class)->obtener());
    }

    private function moneda(string $codigo): array
    {
        return ['moneda_id' => $codigo === 'ARS' ? 1 : 2, 'moneda_codigo' => $codigo, 'moneda_nombre' => $codigo,
            'moneda_simbolo' => $codigo === 'ARS' ? '$' : 'US$', 'moneda_decimales' => 2,
            'moneda_separador_decimal' => ',', 'moneda_separador_miles' => '.', 'moneda_posicion_simbolo' => 'antes'];
    }

    private function usuario(bool $tecnico): UsuarioCore
    {
        return new UsuarioCore(21, null, null, 'Fixture', $tecnico ? 'sistema' : 'operador', null, null, true, null,
            [['id' => 3, 'nombre' => $tecnico ? 'Tecnico del sistema' : 'Vendedor', 'activo' => true]], null);
    }
}
