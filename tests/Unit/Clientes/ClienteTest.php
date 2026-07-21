<?php

declare(strict_types=1);

namespace Tests\Unit\Clientes;

use PHPUnit\Framework\TestCase;
use Ventas\Clientes\Domain\Entidades\Cliente;

final class ClienteTest extends TestCase
{
    public function test_consumidor_final_de_sistema_no_puede_eliminarse(): void
    {
        $cliente = new Cliente(
            id: 1,
            nombre: 'Consumidor Final',
            numeroDocumento: null,
            esSistema: true
        );

        self::assertTrue($cliente->esConsumidorFinal());
        self::assertFalse($cliente->puedeEliminarse());
        self::assertFalse($cliente->puedeEditarse());
    }

    public function test_expone_todos_los_datos_comerciales(): void
    {
        $cliente = new Cliente(
            id: 8,
            nombre: 'Ana',
            numeroDocumento: '20.123.456',
            tipoDocumento: 'DNI',
            email: 'ana@example.test',
            telefono: '111',
            direccion: 'Calle 1',
            idListaPrecio: 2,
            apellido: 'Pérez',
            celular: '222',
            ciudad: 'Asunción',
            provincia: 'Central',
            codigoPostal: '1000',
            condicionComercial: 'Cuenta Corriente',
            limiteCredito: 150000
        );
        $datos = $cliente->comoArray();

        self::assertSame('Ana Pérez', $datos['nombre_completo']);
        self::assertSame('20123456', $datos['numero_documento_normalizado']);
        self::assertSame('Cuenta Corriente', $datos['condicion_comercial']);
        self::assertSame(150000.0, $datos['limite_credito']);
    }
}
