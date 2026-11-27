<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class PresentacionVisualGlobalTest extends TestCase
{
    public function test_cuentas_corrientes_normaliza_venta_documento_e_importe_de_cobro(): void
    {
        $vista = (string) file_get_contents(base_path('src/CuentasCorrientes/UI/Views/index.blade.php'));

        self::assertStringContainsString('etiqueta="Cliente"', $vista);
        self::assertStringContainsString('<th>Venta</th>', $vista);
        self::assertStringContainsString('PresentacionVisual::identificador', $vista);
        self::assertStringContainsString('PresentacionVisual::documento', $vista);
        self::assertStringContainsString('data-pendiente-visual', $vista);
        self::assertStringContainsString('boton.dataset.pendienteVisual', $vista);
        self::assertStringNotContainsString("'#' + boton.dataset.venta", $vista);
    }

    public function test_recibos_ventas_y_presupuestos_no_reiteran_entidad_en_columnas_identificadoras(): void
    {
        $recibos = (string) file_get_contents(base_path('src/CuentasCorrientes/UI/Views/recibos.blade.php'));
        $ventas = (string) file_get_contents(base_path('src/Ventas/UI/Views/consultar.blade.php'));
        $presupuestos = (string) file_get_contents(base_path('src/Presupuestos/UI/Views/index.blade.php'));

        self::assertStringContainsString('PresentacionVisual::identificador($idVenta)', $recibos);
        self::assertStringContainsString("'id' => 'Venta'", $ventas);
        self::assertStringContainsString('PresentacionVisual::identificador($venta[\'id\'])', $ventas);
        self::assertStringContainsString('campo="id" etiqueta="Presupuesto"', $presupuestos);
        self::assertStringContainsString('PresentacionVisual::identificador($presupuesto[\'id\']', $presupuestos);
    }

    public function test_stock_productos_y_clientes_utilizan_presentacion_comun(): void
    {
        $stock = (string) file_get_contents(base_path('src/Stock/UI/Views/index.blade.php'));
        $productos = (string) file_get_contents(base_path('src/Productos/UI/Views/index.blade.php'));
        $clientes = (string) file_get_contents(base_path('src/Clientes/UI/Views/livewire/gestion-clientes.blade.php'));
        $layout = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/app.blade.php'));

        self::assertStringContainsString('PresentacionVisual::unidad($stock->unidad())', $stock);
        self::assertStringContainsString('sistemaPresentacionVisual.unidad(item.unidad)', $stock);
        self::assertStringContainsString("\$producto['stock_unidad']", $productos);
        self::assertStringContainsString('PresentacionVisual::documento(', $clientes);
        self::assertStringContainsString('decimalEntrada:', $layout);
    }
}
