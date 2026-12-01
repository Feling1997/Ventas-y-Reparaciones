<?php

declare(strict_types=1);

namespace Ventas\Core\Domain\Valores;

use InvalidArgumentException;

/**
 * Qué sistemas están instalados en esta copia (ARQ-010, DEC-2026-11-30-02).
 * Ventas y Reparaciones comparten la base pero funcionan por su cuenta: si uno no está instalado,
 * sus pantallas no existen, no aparece en el menú ni en el selector, y su Inicio no se usa.
 * PHP puro: sin Laravel. El valor lo arma CoreServiceProvider con config/sistemas.php.
 */
final class SistemasInstalados
{
    public const VENTAS = 'ventas';
    public const REPARACIONES = 'reparaciones';
    private const CONOCIDOS = [self::VENTAS, self::REPARACIONES];

    /** @var list<string> */
    private array $instalados;

    /** @param list<string> $instalados */
    public function __construct(array $instalados)
    {
        $validos = array_values(array_unique(array_intersect(self::CONOCIDOS, $instalados)));

        if ($validos === []) {
            throw new InvalidArgumentException('SISTEMAS_INSTALADOS tiene que incluir ventas, reparaciones o los dos.');
        }

        $this->instalados = $validos;
    }

    public function instalado(string $sistema): bool
    {
        $instalado = in_array($sistema, $this->instalados, true);

        return $instalado;
    }

    public function ambos(): bool
    {
        $ambos = count($this->instalados) === count(self::CONOCIDOS);

        return $ambos;
    }

    /** Sistema que se abre al entrar: Ventas si está instalado; si no, Reparaciones. */
    public function principal(): string
    {
        $principal = $this->instalado(self::VENTAS) ? self::VENTAS : self::REPARACIONES;

        return $principal;
    }

    public function rutaInicio(): string
    {
        $ruta = $this->principal() === self::VENTAS ? '/inicio' : '/reparaciones/inicio';

        return $ruta;
    }

    /** @return list<string> */
    public function lista(): array
    {
        $lista = $this->instalados;

        return $lista;
    }
}
