<?php

declare(strict_types=1);

namespace Ventas\Backups\Domain\Repositorios;

/**
 * ARQ-004: datos de la instalación que necesitan los backups, sin depender del framework.
 */
interface EntornoBackups
{
    /** Carpeta del sistema; las rutas relativas se resuelven desde acá. */
    public function raizSistema(): string;

    public function rutaAbsoluta(string $relativa): string;

    public function rutaPredeterminada(): string;

    public function zonaHoraria(): string;

    /** @return list<string> carpetas relativas a la raíz que se incluyen en el backup */
    public function carpetasIncluidas(): array;

    public function versionSistema(): mixed;
}
