<?php

declare(strict_types=1);

namespace Tests\Unit\Clientes;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ventas\Clientes\Domain\Servicios\DocumentoCliente;

final class DocumentoClienteTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function documentosValidos(): array
    {
        return [
            'dni con puntos' => ['DNI', '20.123.456', '20123456'],
            'dni sin separadores' => ['DNI', '20123456', '20123456'],
            'cuit con guiones indicado en requisitos' => ['CUIT', '20-12345678-3', '20123456783'],
        ];
    }

    #[DataProvider('documentosValidos')]
    public function test_normaliza_y_valida_los_formatos_requeridos(string $tipo, string $numero, string $esperado): void
    {
        DocumentoCliente::validar($tipo, $numero);

        self::assertSame($esperado, DocumentoCliente::normalizar($numero));
    }

    public function test_rechaza_dni_con_cantidad_incorrecta_de_digitos(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentoCliente::validar('DNI', '123');
    }

    public function test_rechaza_tipo_de_documento_desconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentoCliente::validar('PASAPORTE', '20123456');
    }
}
