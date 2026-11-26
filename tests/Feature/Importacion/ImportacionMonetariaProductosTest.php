<?php

declare(strict_types=1);

namespace Tests\Feature\Importacion;

use App\Models\Moneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Importacion\Application\ImportarProductosDesdeExcel;

final class ImportacionMonetariaProductosTest extends TestCase
{
    use DatabaseTransactions;

    /** @var string[] */
    private array $archivosTemporales = [];

    /** @var string[] */
    private array $codigosTemporales = [];

    public function test_csv_antiguo_sin_moneda_usa_principal_ars(): void
    {
        $this->configurarPrincipal('ARS');
        $codigo = 'B36-ARS-SIN';
        $resultado = $this->importar(['Codigo', 'Nombre', 'Costo'], [$codigo, 'Producto B36 ARS', '1234,56']);

        self::assertTrue($resultado['ok'], json_encode($resultado['errores'] ?? [], JSON_UNESCAPED_UNICODE));
        self::assertSame('1234.560000000000000000000000000000', $this->precioProducto($codigo));
    }

    public function test_csv_con_usd_convierte_el_precio_a_principal_ars(): void
    {
        $this->configurarPrincipal('ARS');
        $codigo = 'B36-USD';
        $resultado = $this->importar(['Codigo', 'Nombre', 'Moneda', 'Costo'], [$codigo, 'Producto B36 USD', 'USD', '10']);

        self::assertTrue($resultado['ok'], json_encode($resultado['errores'] ?? [], JSON_UNESCAPED_UNICODE));
        self::assertSame('10000.000000000000000000000000000000', $this->precioProducto($codigo));
        self::assertSame('USD', $resultado['filas'][0]['precios'][0]['moneda_origen']);
    }

    public function test_csv_antiguo_sin_moneda_usa_principal_usd(): void
    {
        $this->configurarPrincipal('USD');
        $codigo = 'B36-USD-SIN';
        $resultado = $this->importar(['Codigo', 'Nombre', 'Costo'], [$codigo, 'Producto B36 principal USD', '25.50']);

        self::assertTrue($resultado['ok'], json_encode($resultado['errores'] ?? [], JSON_UNESCAPED_UNICODE));
        self::assertSame('25.500000000000000000000000000000', $this->precioProducto($codigo));
        self::assertSame('USD', $resultado['filas'][0]['moneda_origen']);
    }

    public function test_csv_con_moneda_inactiva_se_rechaza_sin_escrituras(): void
    {
        $this->configurarPrincipal('ARS');
        Moneda::query()->where('codigo', 'BRL')->update(['activa' => false]);
        $codigo = 'B36-INACTIVA';
        $resultado = $this->importar(['Codigo', 'Nombre', 'Moneda', 'Costo'], [$codigo, 'Producto B36 inactivo', 'BRL', '10']);

        self::assertFalse($resultado['ok']);
        self::assertStringContainsString('moneda "BRL" inactiva', $resultado['errores'][0]['mensaje']);
        self::assertFalse(DB::table('productos')->where('cod_barras', $codigo)->exists());
    }

    public function test_csv_con_precio_invalido_informa_fila_campo_y_valor(): void
    {
        $this->configurarPrincipal('ARS');
        $codigo = 'B36-INVALIDO';
        $resultado = $this->importar(['Codigo', 'Nombre', 'Costo'], [$codigo, 'Producto B36 inválido', '12x5']);
        $error = $resultado['errores'][0];

        self::assertFalse($resultado['ok']);
        self::assertSame(2, $error['fila']);
        self::assertSame('12x5', $error['valor']);
        self::assertStringContainsString('precio "12x5" inválido', $error['mensaje']);
    }

    protected function tearDown(): void
    {
        $this->eliminarRegistrosTemporales();

        foreach ($this->archivosTemporales as $archivo) {
            @unlink($archivo);
        }

        parent::tearDown();
    }

    /** @param string[] $encabezados @param string[] $fila */
    private function importar(array $encabezados, array $fila): array
    {
        $temporal = tempnam(sys_get_temp_dir(), 'b36_import_');
        $ruta = $temporal.'.csv';
        rename($temporal, $ruta);
        $recurso = fopen($ruta, 'wb');
        fputcsv($recurso, $encabezados);
        fputcsv($recurso, $fila);
        fclose($recurso);
        $this->archivosTemporales[] = $ruta;
        $this->codigosTemporales[] = (string) ($fila[0] ?? '');
        /** @var Container $container */
        $container = app(Container::class);
        /** @var ImportarProductosDesdeExcel $importar */
        $importar = $container->get(ImportarProductosDesdeExcel::class);
        $idUsuario = (int) DB::table('usuarios')->orderBy('id')->value('id');
        $resultado = $importar->ejecutar($ruta, 0, basename($ruta), $idUsuario);

        return $resultado;
    }

    private function configurarPrincipal(string $codigo): void
    {
        Moneda::query()->update(['es_base' => false]);
        Moneda::query()->where('codigo', 'ARS')->update([
            'activa' => true,
            'es_base' => $codigo === 'ARS',
            'valor_conversion' => $codigo === 'ARS' ? '1' : '0.001',
        ]);
        Moneda::query()->where('codigo', 'USD')->update([
            'activa' => true,
            'es_base' => $codigo === 'USD',
            'valor_conversion' => $codigo === 'USD' ? '1' : '1000',
        ]);
        Moneda::query()->where('codigo', 'BRL')->update([
            'activa' => true,
            'valor_conversion' => $codigo === 'USD' ? '0.2' : '200',
        ]);
    }

    private function precioProducto(string $codigo): string
    {
        /** @var Container $container */
        $container = app(Container::class);
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);
        $statement = $pdo->prepare('SELECT precio_final FROM productos WHERE cod_barras = ? LIMIT 1');
        $statement->execute([$codigo]);
        $precio = (string) ($statement->fetchColumn() ?: '');

        return $precio;
    }

    private function eliminarRegistrosTemporales(): void
    {
        /** @var Container $container */
        $container = app(Container::class);
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);

        foreach ($this->codigosTemporales as $codigo) {
            $statement = $pdo->prepare('SELECT id, id_stock FROM productos WHERE cod_barras = ? LIMIT 1');
            $statement->execute([$codigo]);
            $producto = $statement->fetch(PDO::FETCH_ASSOC);

            if (is_array($producto)) {
                $idProducto = (int) $producto['id'];
                $idStock = (int) $producto['id_stock'];
                $pdo->prepare('DELETE FROM historial_precios WHERE id_producto = ?')->execute([$idProducto]);
                $pdo->prepare('DELETE FROM producto_precios WHERE id_producto = ?')->execute([$idProducto]);
                $pdo->prepare('DELETE FROM productos WHERE id = ?')->execute([$idProducto]);
                $pdo->prepare('DELETE FROM stock WHERE id = ?')->execute([$idStock]);
            }
        }
    }
}
