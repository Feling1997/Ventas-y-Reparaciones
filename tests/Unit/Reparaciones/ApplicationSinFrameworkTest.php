<?php

declare(strict_types=1);

namespace Tests\Unit\Reparaciones;

use PHPUnit\Framework\TestCase;

/**
 * ARQ-003: los casos de uso de Reparaciones no dependen de Laravel ni de Infrastructure; lo usan por puertos de Domain.
 */
final class ApplicationSinFrameworkTest extends TestCase
{
    private const PROHIBIDO = '/^use\s+(?:Illuminate|Carbon)\\\\|Reparaciones\\\\Infrastructure|\b(?:Cache|DB|Storage|Artisan|Str)::|(?<![\w>$])(?:collect|config|env|now|url|app|e)\(/m';

    public function test_application_de_reparaciones_no_usa_laravel(): void
    {
        $archivos = glob(dirname(__DIR__, 3).'/src/Reparaciones/Application/*.php') ?: [];

        self::assertNotSame([], $archivos);

        foreach ($archivos as $archivo) {
            self::assertDoesNotMatchRegularExpression(self::PROHIBIDO, (string) file_get_contents($archivo), basename($archivo));
        }
    }
}
