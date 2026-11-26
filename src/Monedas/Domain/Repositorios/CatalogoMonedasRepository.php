<?php

declare(strict_types=1);

namespace Ventas\Monedas\Domain\Repositorios;

interface CatalogoMonedasRepository
{
    /** @return array<int, array<string, int|string>> */
    public function monedas(): array;

    /** @return array<int, array<string, int|string|null>> */
    public function paises(): array;
}
