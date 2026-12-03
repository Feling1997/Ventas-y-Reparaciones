<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

/**
 * ARQ-005: cada contexto escribe solo sus tablas; lo de otro contexto pasa por el contrato de ese contexto.
 */
final class ContratosEntreContextosTest extends TestCase
{
    private const ESCRITURAS_AJENAS = [
        'src/Ventas/Infrastructure/MySQLVentaRepository.php' => ['stock', 'productos', 'producto_precios', 'cuentas_corrientes', 'usuarios'],
        'src/CuentasCorrientes/Infrastructure/MySQLCuentaCorrienteRepository.php' => ['ventas', 'ventas_pagos', 'detalle_venta'],
        'src/CuentasCorrientes/Infrastructure/MySQLCuentaCorrienteVentaRepository.php' => ['ventas', 'ventas_pagos', 'detalle_venta'],
        'src/CuentasCorrientes/Infrastructure/MySQLAplicarSaldoFavorRepository.php' => ['ventas', 'ventas_pagos', 'detalle_venta'],
        'src/CuentasCorrientes/Infrastructure/MySQLSaldoFavorClienteRepository.php' => ['ventas', 'ventas_pagos', 'detalle_venta'],
        'src/Importacion/Infrastructure/MySQLImportacionExcelRepository.php' => ['productos', 'stock', 'producto_precios', 'historial_precios'],
        'src/Importacion/Infrastructure/MySQLImportacionLogRepository.php' => ['productos', 'stock', 'producto_precios', 'historial_precios'],
    ];

    public function test_ningun_contexto_escribe_tablas_ajenas_con_sql(): void
    {
        foreach (self::ESCRITURAS_AJENAS as $archivo => $tablas) {
            $contenido = $this->leer($archivo);
            $patron = '/(?:INSERT\s+INTO|UPDATE|DELETE\s+FROM|REPLACE\s+INTO)\s+`?(?:'.implode('|', $tablas).')\b/i';

            self::assertDoesNotMatchRegularExpression($patron, $contenido, $archivo);
        }
    }

    public function test_monedas_recalcula_precios_por_el_contrato_de_catalogo(): void
    {
        $contenido = $this->leer('src/Monedas/Infrastructure/EloquentMonedaRepository.php');

        self::assertDoesNotMatchRegularExpression("/table\\(\\s*'(?:stock|productos|producto_precios)/", $contenido);
        self::assertStringContainsString('RecalculoPreciosMonedaRepository', $contenido);
    }

    public function test_los_adaptadores_de_importacion_que_escriben_catalogo_son_de_catalogo(): void
    {
        foreach (['Productos', 'Precios', 'Historial'] as $nombre) {
            self::assertFileDoesNotExist($this->ruta('src/Importacion/Infrastructure/MySQLImportacion'.$nombre.'Repository.php'));
            self::assertFileExists($this->ruta('src/Productos/Infrastructure/MySQLImportacion'.$nombre.'Repository.php'));
        }
    }

    private function leer(string $archivo): string
    {
        $contenido = (string) file_get_contents($this->ruta($archivo));

        return $contenido;
    }

    private function ruta(string $archivo): string
    {
        $ruta = dirname(__DIR__, 3).'/'.$archivo;

        return $ruta;
    }
}
