<?php

declare(strict_types=1);

namespace Ventas\Monedas\Infrastructure;

use NumberFormatter;
use ResourceBundle;
use RuntimeException;
use Ventas\Monedas\Domain\Repositorios\CatalogoMonedasRepository;

final class CatalogoMonedasIcuRepository implements CatalogoMonedasRepository
{
    private const PAISES_NO_ISO = [
        'AC', 'CP', 'DG', 'EA', 'EU', 'EZ', 'IC', 'QO', 'TA', 'UN', 'XA', 'XB', 'XK', 'ZZ',
    ];

    /** @var array<string, string> */
    private const SIMBOLOS_PREFERIDOS = [
        'ARS' => '$',
        'AUD' => 'A$',
        'BRL' => 'R$',
        'CAD' => 'C$',
        'CLP' => 'CL$',
        'COP' => 'COL$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
        'MXN' => 'MX$',
        'NZD' => 'NZ$',
        'PYG' => '₲',
        'USD' => 'US$',
        'UYU' => '$U',
    ];

    /** @var array<int, array<string, int|string>>|null */
    private ?array $catalogoMonedas = null;

    public function monedas(): array
    {
        if ($this->catalogoMonedas === null) {
            $this->catalogoMonedas = $this->crearCatalogoMonedas();
        }

        return $this->catalogoMonedas;
    }

    public function paises(): array
    {
        $regiones = ResourceBundle::create('es', 'ICUDATA-region');

        if (! $regiones instanceof ResourceBundle) {
            throw new RuntimeException('No fue posible cargar el catálogo internacional de países.');
        }

        $nombres = $regiones->get('Countries');

        if (! $nombres instanceof ResourceBundle) {
            throw new RuntimeException('El catálogo internacional de países no está disponible.');
        }

        $monedasPorCodigo = [];

        foreach ($this->monedas() as $moneda) {
            $monedasPorCodigo[(string) $moneda['codigo']] = $moneda;
        }

        $paises = [];

        foreach ($nombres as $codigo => $nombre) {
            $codigoPais = (string) $codigo;
            $esPaisIso = preg_match('/^[A-Z]{2}$/D', $codigoPais) === 1
                && ! in_array($codigoPais, self::PAISES_NO_ISO, true);

            if ($esPaisIso) {
                $codigoMoneda = $this->monedaOficialPais($codigoPais);
                $moneda = $monedasPorCodigo[$codigoMoneda] ?? null;
                $paises[] = [
                    'codigo' => $codigoPais,
                    'nombre' => (string) $nombre,
                    'moneda_codigo' => $moneda['codigo'] ?? null,
                    'moneda_nombre' => $moneda['nombre'] ?? null,
                    'simbolo' => $moneda['simbolo'] ?? null,
                    'decimales' => $moneda['decimales'] ?? null,
                ];
            }
        }

        usort(
            $paises,
            static fn (array $primero, array $segundo): int => strcasecmp(
                (string) $primero['nombre'],
                (string) $segundo['nombre']
            )
        );

        return $paises;
    }

    /** @return array<int, array<string, int|string>> */
    private function crearCatalogoMonedas(): array
    {
        $recursos = ResourceBundle::create('es', 'ICUDATA-curr');

        if (! $recursos instanceof ResourceBundle) {
            throw new RuntimeException('No fue posible cargar el catálogo internacional de monedas.');
        }

        $monedasIcu = $recursos->get('Currencies');

        if (! $monedasIcu instanceof ResourceBundle) {
            throw new RuntimeException('El catálogo ISO 4217 no está disponible.');
        }

        $monedas = [];

        foreach ($monedasIcu as $codigo => $datos) {
            $codigoMoneda = (string) $codigo;
            $esCodigoValido = preg_match('/^[A-Z]{3}$/D', $codigoMoneda) === 1;

            if ($esCodigoValido && $datos instanceof ResourceBundle) {
                $valores = iterator_to_array($datos);
                $nombre = trim((string) ($valores[1] ?? $codigoMoneda));
                $simboloIcu = trim((string) ($valores[0] ?? $codigoMoneda));
                $monedas[] = $this->datosMoneda(
                    $codigoMoneda,
                    $nombre !== '' ? ucfirst($nombre) : $codigoMoneda,
                    $simboloIcu
                );
            }
        }

        $monedas[] = $this->datosCriptomoneda('BTC', 'Bitcoin', '₿');
        $monedas[] = $this->datosCriptomoneda('ETH', 'Ethereum', 'Ξ');
        usort(
            $monedas,
            static fn (array $primera, array $segunda): int => strcasecmp(
                (string) $primera['nombre'],
                (string) $segunda['nombre']
            )
        );

        return $monedas;
    }

    /** @return array<string, int|string> */
    private function datosMoneda(string $codigo, string $nombre, string $simboloIcu): array
    {
        $formateador = new NumberFormatter('es_AR', NumberFormatter::CURRENCY);
        $formateador->setTextAttribute(NumberFormatter::CURRENCY_CODE, $codigo);
        $decimales = (int) $formateador->getAttribute(NumberFormatter::FRACTION_DIGITS);
        $simbolo = self::SIMBOLOS_PREFERIDOS[$codigo] ?? $simboloIcu;
        $simbolo = $simbolo !== '' && $simbolo !== '¤' ? $simbolo : $codigo;
        $resultado = [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'simbolo' => $simbolo,
            'decimales' => max(0, min(8, $decimales)),
            'separador_decimal' => ',',
            'separador_miles' => '.',
            'posicion_simbolo' => 'antes',
        ];

        return $resultado;
    }

    /** @return array<string, int|string> */
    private function datosCriptomoneda(string $codigo, string $nombre, string $simbolo): array
    {
        $resultado = [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'simbolo' => $simbolo,
            'decimales' => 8,
            'separador_decimal' => ',',
            'separador_miles' => '.',
            'posicion_simbolo' => 'antes',
        ];

        return $resultado;
    }

    private function monedaOficialPais(string $codigoPais): string
    {
        $formateador = new NumberFormatter('es_'.$codigoPais, NumberFormatter::CURRENCY);
        $codigo = strtoupper(trim((string) $formateador->getTextAttribute(
            NumberFormatter::CURRENCY_CODE
        )));
        $resultado = preg_match('/^[A-Z]{3}$/D', $codigo) === 1 ? $codigo : 'XXX';

        return $resultado;
    }
}
