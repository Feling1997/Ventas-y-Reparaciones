<?php

declare(strict_types=1);

namespace Tests\Unit\Reparaciones;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Ventas\Reparaciones\Application\GenerarTicketReparacion;

final class HorariosAtencionTicketTest extends TestCase
{
    public function test_json_invalido_o_no_lista_no_genera_horarios(): void
    {
        foreach ([null, '', 'no-json', '"texto"', '123'] as $valor) {
            self::assertSame('', $this->horarios($valor));
        }
    }

    public function test_muestra_solo_horarios_validos_y_escapa_el_contenido(): void
    {
        $html = $this->horarios(json_encode([
            ['dias' => 'Lunes a Viernes', 'desde' => '08:00', 'hasta' => '18:30'],
            ['dias' => 'Feriado', 'desde' => '08:00', 'hasta' => '12:00'],
            ['dias' => 'Sábado', 'desde' => '9:00', 'hasta' => '13:00'],
            'texto suelto',
            ['dias' => 'Domingo', 'desde' => '10:00', 'hasta' => '14:00'],
        ]));

        self::assertStringContainsString('<h2>Horario de atención</h2>', $html);
        self::assertSame(2, substr_count($html, 'class="horario-atencion"'));
        self::assertStringContainsString('<strong>Lunes a Viernes</strong><span>08:00 a 18:30</span>', $html);
        self::assertStringContainsString('<strong>Domingo</strong><span>10:00 a 14:00</span>', $html);
        self::assertStringNotContainsString('Feriado', $html);
        self::assertStringNotContainsString('9:00 a 13:00', $html);
    }

    public function test_sin_horarios_validos_devuelve_vacio(): void
    {
        self::assertSame('', $this->horarios(json_encode([['dias' => 'Lunes', 'desde' => '24:00', 'hasta' => '12:00']])));
    }

    private function horarios(mixed $valor): string
    {
        $reflexion = new ReflectionClass(GenerarTicketReparacion::class);
        $instancia = $reflexion->newInstanceWithoutConstructor();
        $metodo = $reflexion->getMethod('horariosAtencion');
        $html = (string) $metodo->invoke($instancia, $valor);

        return $html;
    }
}
