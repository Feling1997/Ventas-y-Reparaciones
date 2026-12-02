<?php

declare(strict_types=1);

namespace Ventas\Instalacion\Infrastructure;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PDO;
use Ventas\Instalacion\Domain\Repositorios\EntornoInstalacion;

final class LaravelEntornoInstalacion implements EntornoInstalacion
{
    public function sistemasInstalados(): array
    {
        return array_values((array) config('sistemas.instalados', []));
    }

    public function migracionesPorSistema(): array
    {
        return (array) config('sistemas.migraciones', []);
    }

    public function modoReparaciones(): mixed
    {
        return config('reparaciones.modo', 'laravel');
    }

    public function rutaAlmacenamiento(): string
    {
        return storage_path('app');
    }

    public function almacenamientoEscribible(string $ruta): bool
    {
        return File::isWritable($ruta);
    }

    public function baseConfigurada(): string
    {
        return (string) env('DB_DATABASE', 'sistema_ventas');
    }

    public function verificarServidor(): void
    {
        $this->pdoServidor();
    }

    public function baseExiste(string $base): bool
    {
        $sentencia = $this->pdoServidor()->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
        $sentencia->execute([$base]);

        return (bool) $sentencia->fetchColumn();
    }

    public function crearBase(string $base): void
    {
        $this->pdoServidor()->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $base) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    public function migrar(string $conexion, string $carpeta): int
    {
        return Artisan::call('migrate', ['--database' => $conexion, '--path' => $carpeta, '--force' => true]);
    }

    public function guardarModoReparaciones(string $contenido): string
    {
        $directorio = storage_path('app/instalacion');
        $ruta = $directorio . '/reparaciones_modo.json';
        File::ensureDirectoryExists($directorio);
        File::put($ruta, $contenido);

        return $ruta;
    }

    private function pdoServidor(): PDO
    {
        $host = (string) env('DB_HOST', '127.0.0.1');
        $port = (string) env('DB_PORT', '3306');
        $usuario = (string) env('DB_USERNAME', 'root');
        $clave = (string) env('DB_PASSWORD', '');

        return new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', $usuario, $clave, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }
}
