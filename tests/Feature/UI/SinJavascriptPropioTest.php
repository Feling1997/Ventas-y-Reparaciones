<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Tests\TestCase;

/**
 * UI-006 (DEC-2026-11-26-04): sin JavaScript propio. Solo el que carga Livewire y los atributos de Alpine para teclado
 * y foco (DEC-2026-11-30-01). Única excepción: los documentos imprimibles (ticket de venta, presupuesto, recibo, ticket
 * de reparación y reporte), que abren el diálogo de impresión con window.print() (DEC-2026-11-30-04, UI-032).
 */
final class SinJavascriptPropioTest extends TestCase
{
    private const DOCUMENTOS_IMPRIMIBLES = [
        'src/CuentasCorrientes/UI/Views/recibo.blade.php',
        'src/Exportaciones/UI/Views/reporte.blade.php',
        'src/Presupuestos/Infrastructure/HtmlPdfPresupuestoRepository.php',
        'src/Reparaciones/UI/Http/Controllers/ReparacionesController.php',
        'src/Ventas/Infrastructure/HtmlPdfComprobanteVentaRepository.php',
    ];

    public function test_no_hay_archivos_js_propios_ni_entrada_js_en_vite(): void
    {
        self::assertFileDoesNotExist(base_path('resources/js/app.js'));
        self::assertFileDoesNotExist(base_path('resources/views/welcome.blade.php'));
        self::assertDirectoryDoesNotExist(base_path('public/js'));
        self::assertSame([], $this->archivos(base_path('src'), '.js'));
        self::assertStringNotContainsString('.js\'', (string) file_get_contents(base_path('vite.config.js')));
    }

    public function test_ninguna_vista_ni_clase_tiene_script_ni_eventos_en_linea(): void
    {
        $encontrados = [];

        foreach (array_merge($this->archivos(base_path('src'), '.php'), $this->archivos(base_path('app'), '.php'), $this->archivos(base_path('resources/views'), '.php')) as $archivo) {
            $relativo = str_replace('\\', '/', substr($archivo, strlen(base_path()) + 1));
            $codigo = (string) file_get_contents($archivo);

            if (! in_array($relativo, self::DOCUMENTOS_IMPRIMIBLES, true) && preg_match('/<script\b|\son(click|load|change|submit|input|keydown|keyup)\s*=/i', $codigo) === 1) {
                $encontrados[] = $relativo;
            }
        }

        self::assertSame([], $encontrados, 'JavaScript propio en: ' . implode(', ', $encontrados));
    }

    public function test_los_documentos_imprimibles_solo_imprimen_o_cierran(): void
    {
        foreach (self::DOCUMENTOS_IMPRIMIBLES as $relativo) {
            $codigo = (string) file_get_contents(base_path($relativo));
            preg_match_all('/<script>(.*?)<\/script>/s', $codigo, $scripts);
            preg_match_all('/\sonclick=["\']([^"\']*)["\']/i', $codigo, $eventos);

            foreach (array_merge($scripts[1], $eventos[1]) as $js) {
                self::assertMatchesRegularExpression('/^\s*(window\.(print|close)\(\);?|window\.addEventListener\(\'load\', function ?\(\) ?\{ setTimeout\(function ?\(\) ?\{ window\.print\(\); \}, 250\); \}\);)\s*$/', $js, $relativo);
            }
        }
    }

    /** @return list<string> */
    private function archivos(string $carpeta, string $extension): array
    {
        $archivos = [];

        if (is_dir($carpeta)) {
            $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($carpeta, \FilesystemIterator::SKIP_DOTS));

            foreach ($iterador as $archivo) {
                if ($archivo->isFile() && str_ends_with($archivo->getFilename(), $extension)) {
                    $archivos[] = $archivo->getPathname();
                }
            }
        }

        return $archivos;
    }
}
