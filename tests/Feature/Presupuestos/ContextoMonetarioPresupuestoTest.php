<?php

declare(strict_types=1);

namespace Tests\Feature\Presupuestos;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Application\BuscarPresupuestoPorId;
use Ventas\Presupuestos\Application\ListarPresupuestosVista;
use Ventas\Presupuestos\Application\RenderizarTicketPresupuesto;
use Ventas\Presupuestos\Domain\Entidades\Presupuesto;

final class ContextoMonetarioPresupuestoTest extends TestCase
{
    public function test_columnas_monetarias_tienen_precision_segura_sin_alterar_cantidades_ni_porcentajes(): void
    {
        $tipos = DB::table('information_schema.columns')
            ->selectRaw('TABLE_NAME AS tabla, COLUMN_NAME AS columna, COLUMN_TYPE AS tipo')
            ->whereRaw('table_schema = DATABASE()')
            ->whereIn('table_name', ['presupuestos', 'detalle_presupuesto'])
            ->whereIn('column_name', ['total', 'precio_unit', 'subtotal', 'cantidad', 'descuento'])
            ->get()
            ->keyBy(static fn (object $fila): string => $fila->tabla.'.'.$fila->columna);

        self::assertSame('decimal(65,30)', strtolower((string) $tipos['presupuestos.total']->tipo));
        self::assertSame('decimal(65,30)', strtolower((string) $tipos['detalle_presupuesto.precio_unit']->tipo));
        self::assertSame('decimal(65,30)', strtolower((string) $tipos['detalle_presupuesto.subtotal']->tipo));
        self::assertSame('decimal(10,3)', strtolower((string) $tipos['detalle_presupuesto.cantidad']->tipo));
        self::assertSame('decimal(10,2)', strtolower((string) $tipos['detalle_presupuesto.descuento']->tipo));
    }

    public function test_presupuesto_historico_conserva_importe_y_snapshot_ars(): void
    {
        $registro = DB::table('presupuestos')->where('id', 2)->firstOrFail();
        $contexto = ContextoMonetario::desdeDatosPersistidos((array) $registro);

        self::assertSame(0, bccomp('225', (string) $registro->total, 30));
        self::assertSame('ARS', $contexto->codigo());
        self::assertSame('$', $contexto->simbolo());
        self::assertSame(2, $contexto->decimales());
    }

    public function test_listado_y_entidad_usan_snapshot_historico(): void
    {
        $container = app(Container::class);
        /** @var ListarPresupuestosVista $listar */
        $listar = $container->get(ListarPresupuestosVista::class);
        /** @var BuscarPresupuestoPorId $buscar */
        $buscar = $container->get(BuscarPresupuestoPorId::class);
        $filas = $listar->ejecutar('2', 'id', 'desc');
        $presupuesto = $buscar->ejecutar(2);

        // Buscar «2» también trae otros presupuestos (20, 21…): se toma el número 2.
        $fila = collect($filas)->first(static fn (array $fila): bool => (int) ($fila['id'] ?? 0) === 2);

        self::assertNotNull($fila);
        self::assertSame('ARS', $fila['moneda_codigo']);
        self::assertSame('$ 225,00', $fila['total_formateado']);
        self::assertInstanceOf(Presupuesto::class, $presupuesto);
        self::assertSame('ARS', $presupuesto->contextoMonetario()->codigo());
        self::assertSame('225.000000000000000000000000000000', $presupuesto->total());
    }

    public function test_ticket_e_impresion_pdf_interna_usan_snapshot_historico(): void
    {
        $container = app(Container::class);
        /** @var RenderizarTicketPresupuesto $renderizar */
        $renderizar = $container->get(RenderizarTicketPresupuesto::class);
        $resultado = $renderizar->ejecutar(2, false);
        $html = (string) ($resultado['html'] ?? '');

        self::assertTrue($resultado['ok']);
        self::assertStringContainsString('<b>Moneda:</b> ARS', $html);
        self::assertStringContainsString('$ 225,00', $html);
        self::assertStringNotContainsString('Intl.NumberFormat', $html);
    }

    public function test_detalles_heredan_contexto_sin_duplicar_columnas(): void
    {
        self::assertFalse(Schema::hasColumn('detalle_presupuesto', 'moneda_codigo'));
        self::assertFalse(Schema::hasColumn('detalle_presupuesto', 'moneda_simbolo'));
        self::assertFalse(Schema::hasColumn('detalle_presupuesto', 'moneda_decimales'));
    }

    public function test_vistas_y_comprobante_no_contienen_formato_ars_monetario_fijo(): void
    {
        $archivos = [
            base_path('src/Presupuestos/UI/Views/livewire/gestion-presupuestos.blade.php'),
            base_path('src/Presupuestos/UI/Views/livewire/partes/detalle.blade.php'),
            base_path('src/Presupuestos/Infrastructure/HtmlPdfPresupuestoRepository.php'),
        ];

        foreach ($archivos as $archivo) {
            $contenido = (string) file_get_contents($archivo);

            self::assertStringNotContainsString('Intl.NumberFormat', $contenido, $archivo);
            self::assertStringNotContainsString("number_format((float)", $contenido, $archivo);
            self::assertStringNotContainsString("return '$ '", $contenido, $archivo);
        }
    }
}
