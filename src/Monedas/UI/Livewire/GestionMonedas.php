<?php

declare(strict_types=1);

namespace Ventas\Monedas\UI\Livewire;

use Ventas\Core\Domain\Servicios\Busqueda;
use Collator;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Monedas\Application\ActualizarMoneda;
use Ventas\Monedas\Application\CambiarMonedaPrincipal;
use Ventas\Monedas\Application\CrearMoneda;
use Ventas\Monedas\Application\ListarMonedas;
use Ventas\Monedas\Application\ObtenerCatalogoMonedas;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

/**
 * Pantalla Configuración › Monedas en Livewire (UI-008). Reemplaza a MonedasController y su vista con JavaScript.
 * Alta con catálogo internacional, edición, activar/desactivar y cambio de moneda principal con confirmación.
 * Toda escritura pasa por los casos de uso de Monedas; nunca recarga la página (DEC-2026-11-27-01).
 */
final class GestionMonedas extends Component
{
    use ConAvisos;
    use ConPorPagina;
    use ConBusquedaPorLetra;
    use WithPagination;

    private const NUEVA = [
        'nombre' => '',
        'codigo' => '',
        'simbolo' => '',
        'decimales' => '2',
        'separador_decimal' => ',',
        'separador_miles' => '.',
        'posicion_simbolo' => 'antes',
        'valor_conversion' => '',
        'activa' => true,
    ];

    private const AVISO_PRINCIPAL = 'La moneda principal fue actualizada. Los costos y precios actuales fueron convertidos correctamente.';

    public bool $creando = false;

    /** @var array<string, bool|string> */
    public array $nueva = self::NUEVA;

    public string $busquedaCatalogo = '';

    public ?int $editandoId = null;

    /** @var array<string, bool|string> */
    public array $edicion = [];

    public bool $confirmandoPrincipal = false;

    public function abrirNueva(): void
    {
        $this->nueva = self::NUEVA;
        $this->busquedaCatalogo = '';
        $this->resetValidation();
        $this->creando = true;
    }

    public function cerrarNueva(): void
    {
        $this->creando = false;
    }

    public function completarDesdeCatalogo(string $codigo): void
    {
        foreach ($this->catalogo() as $moneda) {
            if ((string) $moneda['codigo'] === $codigo) {
                $this->nueva = array_merge($this->nueva, [
                    'nombre' => (string) $moneda['nombre'],
                    'codigo' => (string) $moneda['codigo'],
                    'simbolo' => (string) $moneda['simbolo'],
                    'decimales' => (string) $moneda['decimales'],
                    'separador_decimal' => (string) $moneda['separador_decimal'],
                    'separador_miles' => (string) $moneda['separador_miles'],
                    'posicion_simbolo' => (string) $moneda['posicion_simbolo'],
                ]);
                $this->busquedaCatalogo = $moneda['codigo'] . ' - ' . $moneda['nombre'];
            }
        }
    }

    public function crear(): void
    {
        $this->validate($this->reglas('nueva', null), [], $this->atributos('nueva'));
        $datos = $this->normalizar($this->nueva, false);
        $creada = $this->ejecutarConAviso(function () use ($datos): void {
            $this->casoDeUso(CrearMoneda::class)->ejecutar($datos);
        }, 'Moneda creada correctamente.', campoError: ['codigo' => 'nueva.codigo', 'simbolo' => 'nueva.simbolo', 'conversion' => 'nueva.valor_conversion', '*' => 'general']);

        if ($creada) {
            $this->creando = false;
            $this->nueva = self::NUEVA;
            $this->busquedaCatalogo = '';
        }
    }

    public function editar(int $id): void
    {
        $moneda = $this->buscar($id);

        if ($moneda !== null) {
            $this->editandoId = $id;
            $this->edicion = [
                'nombre' => $moneda->nombre(),
                'codigo' => $moneda->codigo(),
                'simbolo' => $moneda->simbolo(),
                'decimales' => (string) $moneda->decimales(),
                'separador_decimal' => $moneda->separadorDecimal(),
                'separador_miles' => $moneda->separadorMiles(),
                'posicion_simbolo' => $moneda->posicionSimbolo(),
                'valor_conversion' => $this->formatearValor($moneda->valorConversion(), $moneda->separadorDecimal(), $moneda->separadorMiles(), false),
                'activa' => $moneda->activa(),
                'es_base' => $moneda->esBase(),
            ];
            $this->resetValidation();
        }
    }

    public function cerrarEdicion(): void
    {
        $this->editandoId = null;
        $this->confirmandoPrincipal = false;
    }

    public function guardarEdicion(): void
    {
        $moneda = $this->buscar((int) $this->editandoId);
        $this->validate($this->reglas('edicion', $this->editandoId), [], $this->atributos('edicion'));

        if ($moneda !== null && ! $moneda->esBase() && (bool) $this->edicion['es_base']) {
            $this->confirmandoPrincipal = true;
        } elseif ($moneda !== null && $moneda->esBase()) {
            // Igual que la pantalla anterior: la principal se guarda por CambiarMonedaPrincipal, sin confirmación.
            $this->confirmarPrincipal();
        } elseif ($moneda !== null) {
            $this->actualizar($moneda, $this->normalizar($this->edicion, $moneda->esBase()));
        }
    }

    public function cancelarPrincipal(): void
    {
        $this->confirmandoPrincipal = false;
    }

    public function confirmarPrincipal(): void
    {
        $id = (int) $this->editandoId;
        $datos = $this->normalizar($this->edicion, true);
        $cambiada = $this->ejecutarConAviso(function () use ($id, $datos): void {
            $this->casoDeUso(CambiarMonedaPrincipal::class)->ejecutar($id, $datos);
        }, self::AVISO_PRINCIPAL);
        $this->confirmandoPrincipal = false;

        if ($cambiada) {
            $this->editandoId = null;
        }
    }

    public function alternarActiva(int $id): void
    {
        $moneda = $this->buscar($id);

        if ($moneda !== null && ! $moneda->esBase()) {
            $datos = $this->datosDe($moneda);
            $datos['activa'] = ! $moneda->activa();
            $this->actualizar($moneda, $datos);
        }
    }

    public function render(): View
    {
        $monedas = [];

        foreach ($this->listar() as $moneda) {
            $monedas[] = [
                'id' => (int) $moneda->id(),
                'nombre' => $moneda->nombre(),
                'codigo' => $moneda->codigo(),
                'simbolo' => $moneda->simbolo(),
                'decimales' => $moneda->decimales(),
                'valor' => $this->formatearValor($moneda->valorConversion(), $moneda->separadorDecimal(), $moneda->separadorMiles(), true),
                'activa' => $moneda->activa(),
                'es_base' => $moneda->esBase(),
            ];
        }

        $this->aplicarLetra($monedas, static fn (array $moneda): string => (string) ($moneda['nombre'] ?? ''));
        $paginas = max(1, (int) ceil(count($monedas) / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $vista = view('monedas::livewire.gestion-monedas', [
            'monedas' => array_slice($monedas, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'pagina' => $pagina,
            'paginas' => $paginas,
            'sugerencias' => $this->sugerencias(),
            'editandoEsBase' => $this->editandoId !== null && $this->buscar($this->editandoId)?->esBase() === true,
        ])->extends('core::layouts.base', ['title' => 'Monedas', 'tituloPropio' => true])->section('contenido');

        return $vista;
    }

    /** @param array<string, bool|int|string> $datos */
    private function actualizar(Moneda $moneda, array $datos): void
    {
        $id = (int) $moneda->id();
        $guardada = $this->ejecutarConAviso(function () use ($id, $datos): void {
            $this->casoDeUso(ActualizarMoneda::class)->ejecutar($id, $datos);
        }, 'Moneda actualizada correctamente.', campoError: ['codigo' => 'edicion.codigo', 'simbolo' => 'edicion.simbolo', 'conversion' => 'edicion.valor_conversion', '*' => 'general']);

        if ($guardada) {
            $this->editandoId = null;
        }
    }

    /** @return array<string, array<int, mixed>> */
    private function reglas(string $prefijo, ?int $id): array
    {
        $codigoUnico = function (string $atributo, mixed $valor, \Closure $fallar) use ($id): void {
            $existente = $this->contenedor()->get(MonedaRepository::class)->buscarPorCodigo(strtoupper(trim((string) $valor)));

            if ($existente !== null && $existente->id() !== $id) {
                $fallar('Ya existe una moneda con ese código.');
            }
        };
        $valorPositivo = function (string $atributo, mixed $valor, \Closure $fallar): void {
            $texto = str_replace(',', '.', trim((string) $valor));
            $valido = preg_match('/^\d{1,35}(?:\.\d{1,3})?$/D', $texto) === 1 && bccomp($texto, '0', 30) === 1;

            if (! $valido) {
                $fallar('El valor de conversión debe ser un decimal positivo con hasta 3 decimales.');
            }
        };
        $reglas = [
            $prefijo . '.nombre' => ['required', 'string', 'max:60'],
            $prefijo . '.codigo' => ['required', 'string', 'size:3', $codigoUnico],
            $prefijo . '.simbolo' => ['required', 'string', 'max:10'],
            $prefijo . '.decimales' => ['required', 'integer', 'between:0,8'],
            $prefijo . '.separador_decimal' => ['required', 'string', 'size:1', 'different:' . $prefijo . '.separador_miles'],
            $prefijo . '.separador_miles' => ['required', 'string', 'size:1', 'different:' . $prefijo . '.separador_decimal'],
            $prefijo . '.posicion_simbolo' => ['required', 'in:antes,despues'],
            $prefijo . '.valor_conversion' => ['required', $valorPositivo],
        ];

        return $reglas;
    }

    /** @return array<string, string> */
    private function atributos(string $prefijo): array
    {
        $atributos = [
            $prefijo . '.nombre' => 'nombre',
            $prefijo . '.codigo' => 'código',
            $prefijo . '.simbolo' => 'símbolo',
            $prefijo . '.decimales' => 'decimales',
            $prefijo . '.separador_decimal' => 'separador decimal',
            $prefijo . '.separador_miles' => 'separador de miles',
            $prefijo . '.posicion_simbolo' => 'posición del símbolo',
            $prefijo . '.valor_conversion' => 'valor de conversión',
        ];

        return $atributos;
    }

    /**
     * @param array<string, bool|string> $formulario
     * @return array<string, bool|int|string>
     */
    private function normalizar(array $formulario, bool $esBase): array
    {
        $datos = [
            'nombre' => trim((string) $formulario['nombre']),
            'codigo' => strtoupper(trim((string) $formulario['codigo'])),
            'simbolo' => trim((string) $formulario['simbolo']),
            'decimales' => (int) $formulario['decimales'],
            'separador_decimal' => (string) $formulario['separador_decimal'],
            'separador_miles' => (string) $formulario['separador_miles'],
            'posicion_simbolo' => (string) $formulario['posicion_simbolo'],
            'valor_conversion' => str_replace(',', '.', trim((string) $formulario['valor_conversion'])),
            'activa' => $esBase || (bool) $formulario['activa'],
            'es_base' => $esBase,
        ];

        return $datos;
    }

    /** @return array<string, bool|int|string> */
    private function datosDe(Moneda $moneda): array
    {
        $datos = [
            'nombre' => $moneda->nombre(),
            'codigo' => $moneda->codigo(),
            'simbolo' => $moneda->simbolo(),
            'decimales' => $moneda->decimales(),
            'separador_decimal' => $moneda->separadorDecimal(),
            'separador_miles' => $moneda->separadorMiles(),
            'posicion_simbolo' => $moneda->posicionSimbolo(),
            'valor_conversion' => $moneda->valorConversion(),
            'activa' => $moneda->activa(),
            'es_base' => $moneda->esBase(),
        ];

        return $datos;
    }

    private function formatearValor(string $valor, string $separadorDecimal, string $separadorMiles, bool $agrupar): string
    {
        $partes = explode('.', str_replace(',', '.', trim($valor)), 2);
        $entero = (string) preg_replace('/^0+(?=\d)/', '', $partes[0] === '' ? '0' : $partes[0]);
        $decimales = rtrim(substr($partes[1] ?? '', 0, 3), '0');

        if ($agrupar) {
            $entero = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', $separadorMiles, $entero);
        }

        $resultado = $decimales === '' ? $entero : $entero . $separadorDecimal . $decimales;

        return $resultado;
    }

    /** @return list<array<string, int|string|null>> */
    private function sugerencias(): array
    {
        $consulta = $this->normalizarTexto(trim($this->busquedaCatalogo));
        $resultado = [];

        if ($consulta !== '') {
            foreach ($this->catalogo() as $moneda) {
                $texto = $this->normalizarTexto($moneda['nombre'] . ' ' . $moneda['codigo'] . ' ' . $moneda['simbolo']);

                if (count($resultado) < 30 && Busqueda::coincide($texto, $consulta)) {
                    $resultado[] = $moneda;
                }
            }
        }

        return $resultado;
    }

    private function normalizarTexto(string $texto): string
    {
        $sinAcentos = (string) preg_replace('/\p{Mn}/u', '', (string) \Normalizer::normalize($texto, \Normalizer::FORM_D));
        $resultado = mb_strtolower($sinAcentos, 'UTF-8');

        return $resultado;
    }

    /** @return list<array<string, int|string|null>> */
    private function catalogo(): array
    {
        $catalogo = $this->casoDeUso(ObtenerCatalogoMonedas::class)->ejecutar();
        $resultado = array_values($catalogo['monedas'] ?? []);

        return $resultado;
    }

    /** @return Moneda[] */
    private function listar(): array
    {
        $monedas = $this->casoDeUso(ListarMonedas::class)->ejecutar();
        $ordenador = class_exists(Collator::class) ? new Collator('es') : null;
        usort($monedas, static function (Moneda $primera, Moneda $segunda) use ($ordenador): int {
            $porBase = (int) $segunda->esBase() - (int) $primera->esBase();
            $porNombre = $ordenador !== null
                ? (int) $ordenador->compare($primera->nombre(), $segunda->nombre())
                : strcmp($primera->nombre(), $segunda->nombre());
            $orden = $porBase !== 0 ? $porBase : $porNombre;

            return $orden;
        });

        return $monedas;
    }

    private function buscar(int $id): ?Moneda
    {
        $encontrada = null;

        foreach ($this->listar() as $moneda) {
            if ($encontrada === null && $moneda->id() === $id) {
                $encontrada = $moneda;
            }
        }

        return $encontrada;
    }

    /**
     * @template T of object
     * @param class-string<T> $clase
     * @return T
     */
    private function casoDeUso(string $clase): object
    {
        $caso = $this->contenedor()->get($clase);

        return $caso;
    }

    private function contenedor(): Container
    {
        $contenedor = app(Container::class);

        return $contenedor;
    }
}
