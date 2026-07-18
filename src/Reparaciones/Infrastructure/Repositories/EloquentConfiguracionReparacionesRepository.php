<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Illuminate\Support\Facades\Cache;
use Ventas\Reparaciones\Domain\Repositorios\ConfiguracionReparacionesRepository;
use Ventas\Reparaciones\Infrastructure\Models\ConfiguracionReparacionesModel;

final class EloquentConfiguracionReparacionesRepository implements ConfiguracionReparacionesRepository
{
    /**
     * @return array<string, string>
     */
    public function obtenerTodo(): array
    {
        $configuracion = Cache::remember('reparaciones.configuracion', 300, function (): array {
            $datos = $this->defaults();
            $valoresGuardados = ConfiguracionReparacionesModel::query()
                ->pluck('valor', 'clave')
                ->map(static fn (mixed $valor): string => (string) $valor)
                ->all();

            foreach ($valoresGuardados as $clave => $valor) {
                if (array_key_exists($clave, $datos)) {
                    $datos[$clave] = $valor;
                }
            }

            return $this->aplicarCompatibilidad($datos, $valoresGuardados);
        });

        return $configuracion;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, string>
     */
    public function guardar(array $datos): array
    {
        $configuracion = $this->defaults();

        foreach ($configuracion as $clave => $valorInicial) {
            $valor = array_key_exists($clave, $datos) ? (string) $datos[$clave] : $valorInicial;
            ConfiguracionReparacionesModel::query()->updateOrCreate(
                ['clave' => $clave],
                [
                    'valor' => $valor,
                    'tipo' => $this->tipo($clave),
                    'grupo' => 'tickets',
                ]
            );
            $configuracion[$clave] = $valor;
        }
        Cache::forget('reparaciones.configuracion');

        return $configuracion;
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        $defaults = [
            'modo_encabezado' => 'datos',
            'nombre_comercio' => 'Reparaciones',
            'razon_social' => '',
            'cuit' => '',
            'ingresos_brutos' => '',
            'direccion_comercio' => '',
            'ciudad' => '',
            'provincia' => '',
            'codigo_postal' => '',
            'telefono_comercio' => '',
            'whatsapp' => '',
            'email' => '',
            'instagram' => '',
            'facebook' => '',
            'sitio_web' => '',
            'horario_comercial' => '',
            'imagen_encabezado' => '',
            'adaptar_imagen_monocromatica' => '0',
            'formato_impresion' => '80',
            'imprimir_nombre_comercio' => '1',
            'imprimir_razon_social' => '1',
            'imprimir_cuit' => '1',
            'imprimir_ingresos_brutos' => '1',
            'imprimir_direccion_comercio' => '1',
            'imprimir_ciudad' => '1',
            'imprimir_provincia' => '1',
            'imprimir_codigo_postal' => '1',
            'imprimir_telefono_comercio' => '1',
            'imprimir_whatsapp' => '1',
            'imprimir_email' => '1',
            'imprimir_instagram' => '1',
            'imprimir_facebook' => '1',
            'imprimir_sitio_web' => '1',
            'imprimir_horario_comercial' => '1',
            'texto_ticket' => 'Gracias por su visita',
        ];

        return $defaults;
    }

    /**
     * @param  array<string, string>  $datos
     * @param  array<string, string>  $guardados
     * @return array<string, string>
     */
    private function aplicarCompatibilidad(array $datos, array $guardados): array
    {
        $equivalencias = [
            'imprimir_nombre_comercio' => 'imagen_contiene_nombre_comercio',
            'imprimir_razon_social' => 'imagen_contiene_razon_social',
            'imprimir_cuit' => 'imagen_contiene_cuit',
            'imprimir_ingresos_brutos' => 'imagen_contiene_cuit',
            'imprimir_direccion_comercio' => 'imagen_contiene_direccion',
            'imprimir_ciudad' => 'imagen_contiene_direccion',
            'imprimir_provincia' => 'imagen_contiene_direccion',
            'imprimir_codigo_postal' => 'imagen_contiene_direccion',
            'imprimir_telefono_comercio' => 'imagen_contiene_telefono',
            'imprimir_whatsapp' => 'imagen_contiene_whatsapp',
            'imprimir_email' => 'imagen_contiene_email',
            'imprimir_instagram' => 'imagen_contiene_instagram',
            'imprimir_facebook' => 'imagen_contiene_facebook',
            'imprimir_sitio_web' => 'imagen_contiene_sitio_web',
            'imprimir_horario_comercial' => 'imagen_contiene_horario_comercial',
        ];

        foreach ($equivalencias as $actual => $anterior) {
            $sinValorActual = ! array_key_exists($actual, $guardados);

            if ($sinValorActual && array_key_exists($anterior, $guardados)) {
                $datos[$actual] = $guardados[$anterior] === '1' ? '0' : '1';
            }
        }

        return $datos;
    }

    private function tipo(string $clave): string
    {
        $tipo = str_starts_with($clave, 'imprimir_') ? 'boolean' : 'string';

        return $tipo;
    }
}
