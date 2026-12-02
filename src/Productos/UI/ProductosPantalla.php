<?php

declare(strict_types=1);

namespace Ventas\Productos\UI;

use Ventas\Core\Domain\Servicios\Busqueda;
use PDO;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\GuardarPrecioProducto;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\ListasPrecios\Application\ObtenerPrecioProductoCompleto;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ListarMonedasActivas;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Productos\Application\ActualizarProducto;
use Ventas\Productos\Application\BuscarProductoFormularioPorId;
use Ventas\Productos\Application\BuscarProductoPorId;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Productos\Application\CrearProductoRetornandoId;
use Ventas\Productos\Application\EliminarProducto;
use Ventas\Productos\Application\ListarProductosVista;
use Ventas\Productos\Application\PuedeEliminarProducto;
use Ventas\Stock\Application\ActualizarStock;
use Ventas\Stock\Application\BuscarStockPorId;
use Ventas\Stock\Application\CrearStockRetornandoId;
use Ventas\Stock\Application\ListarStock;
use Ventas\Stock\Application\ObtenerStockPorProducto;
use Ventas\Stock\Domain\Entidades\Stock;

/**
 * Datos y escrituras de la pantalla de Productos (UI-021). Es la lógica que tenía ProductosController, sin cambios de reglas:
 * listado con filtros y orden, formulario con listas de precios, stock general o único, alta y edición en una transacción,
 * cambio de estado y eliminación. La usa el componente Livewire Productos; recibe los datos del formulario como arreglo.
 */
final class ProductosPantalla
{
    private const LIMITE_BUSQUEDA = 20;

    private const LIMITE_STOCKS = 30;

    /** @var array<int, mixed>|null */
    private ?array $listasCargadas = null;

    private ?CalculadorCambioBaseMonetaria $calculador = null;

    public function __construct(private readonly Container $container) {}

    /**
     * Productos filtrados, con costo y tipo de stock, ordenados. Sin listas ni permiso de eliminar (ver completarPagina).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listar(string $q, string $codigo, string $stock, string $activo, string $sort, string $direction): array
    {
        // Una sola consulta para toda la lista (con o sin búsqueda) y el filtro en memoria: buscar ya no corta en 20
        // ni consulta la base por cada producto (pedido 2026-12-01 17:08, «la búsqueda es muy lenta»).
        $productos = $this->listarProductos($this->container, $sort, $direction);
        $productos = $this->filtrarPorTexto($productos, $q);
        $productos = $this->filtrarProductos($productos, $codigo, $stock, $activo);
        $productos = $this->productosConCosto($this->container, $productos);
        $productos = $this->ordenarProductos($productos, $sort, $direction);

        return $productos;
    }

    /**
     * Comienzo de palabra en la descripción (UI-038); con números, también comienzo del código o el ID exacto.
     *
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function filtrarPorTexto(array $productos, string $q): array
    {
        $q = trim($q);
        $filtrados = $productos;

        if ($q !== '') {
            $esCodigo = $this->modoBusqueda($q) === 'codigo';
            $filtrados = array_values(array_filter($productos, static function (array $producto) use ($q, $esCodigo): bool {
                $codigo = (string) ($producto['cod_barras'] ?? '');
                $coincide = Busqueda::coincide((string) ($producto['nombre'] ?? ''), $q)
                    || stripos($codigo, $q) === 0
                    || ($esCodigo && (string) ($producto['id'] ?? '') === $q);

                return $coincide;
            }));
        }

        return $filtrados;
    }

    /**
     * Agrega a la página visible los precios por lista y si se puede eliminar.
     *
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    public function completarPagina(array $productos): array
    {
        $productos = $this->productosConFormatoMoneda($this->container, $productos);
        $productos = $this->listasPreciosHabilitadas($this->container)
            ? $this->productosConListas($this->container, $productos)
            : $productos;
        $productos = $this->productosConPermisoEliminar($this->container, $productos);

        return $productos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array{total: int, sin_stock: int, alertas: int, inactivos: int}
     */
    public function resumen(array $productos): array
    {
        $resumen = ['total' => count($productos), 'sin_stock' => 0, 'alertas' => 0, 'inactivos' => 0];

        foreach ($productos as $producto) {
            $cantidad = (float) ($producto['stock_cantidad'] ?? 0);
            $minimo = (float) ($producto['stock_minimo'] ?? 0);
            $resumen['sin_stock'] += $cantidad <= 0 ? 1 : 0;
            $resumen['alertas'] += $minimo > 0 && $cantidad <= $minimo ? 1 : 0;
            $resumen['inactivos'] += (bool) ($producto['activo'] ?? true) ? 0 : 1;
        }

        return $resumen;
    }

    /**
     * Datos para abrir el formulario de edición (antes GET /productos/{id}).
     *
     * @return array<string, mixed>|null
     */
    public function formulario(int $id): ?array
    {
        /** @var BuscarProductoPorId $buscarProductoPorId */
        $buscarProductoPorId = $this->container->get(BuscarProductoPorId::class);
        $producto = $buscarProductoPorId->ejecutar($id);
        $datos = $this->productoFormulario($this->container, $id);
        $datos = $datos !== [] ? $datos : null;

        if ($producto !== null && $datos === null) {
            $datos = [
                'id' => $producto->id(),
                'cod_barras' => $producto->codBarras(),
                'nombre' => $producto->nombre(),
                'precio_final' => $producto->precioFinal(),
                'activo' => $producto->activo(),
            ];
        }

        if (is_array($datos)) {
            $datos['listas_precios'] = $this->listasPreciosHabilitadas($this->container)
                ? $this->preciosProductoListas($this->container, $id)
                : [];
        }

        return $datos;
    }

    /**
     * Alta (id null) o edición, con los mismos mensajes que POST y PUT /productos.
     *
     * @param  array<string, mixed>  $entrada
     * @return array{ok: bool, mensaje: string}
     */
    public function guardar(?int $id, array $entrada): array
    {
        $resultado = $id === null ? $this->crear($entrada) : $this->actualizar($id, $entrada);

        return $resultado;
    }

    /** @return array{ok: bool, mensaje: string} */
    public function cambiarActivo(int $id, bool $activo): array
    {
        /** @var BuscarProductoPorId $buscarProductoPorId */
        $buscarProductoPorId = $this->container->get(BuscarProductoPorId::class);
        $producto = $buscarProductoPorId->ejecutar($id);
        $ok = false;
        $mensaje = 'Producto no encontrado.';

        if ($producto !== null) {
            /** @var ActualizarProducto $actualizarProducto */
            $actualizarProducto = $this->container->get(ActualizarProducto::class);
            $ok = $actualizarProducto->ejecutar(
                $id,
                $producto->nombre(),
                (string) $producto->codBarras(),
                $producto->idStock(),
                $producto->factorConversion(),
                $producto->ganancia(),
                $producto->precioFinal(),
                $activo ? 1 : 0
            );
            $mensaje = $ok ? 'Producto actualizado.' : 'No se pudo actualizar el producto.';
        }

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    /** @return array{ok: bool, mensaje: string} */
    public function eliminar(int $id): array
    {
        /** @var EliminarProducto $eliminarProducto */
        $eliminarProducto = $this->container->get(EliminarProducto::class);
        $resultado = $eliminarProducto->ejecutar($id);
        $mensaje = 'No se pudo eliminar el producto.';

        if (! $resultado['encontrado']) {
            $mensaje = 'Producto no encontrado.';
        } elseif ($resultado['protegido']) {
            $mensaje = 'No se puede eliminar el producto porque posee información histórica relacionada. Solo puede editarse.';
        } elseif ($resultado['eliminado']) {
            $mensaje = 'Producto eliminado.';
        }

        return ['ok' => (bool) $resultado['eliminado'], 'mensaje' => $mensaje];
    }

    /**
     * Stocks generales para asociar (antes GET /stock/autocompletar filtrado en el navegador), hasta 30.
     *
     * @return list<array{id: int, nombre: string, cantidad: float, unidad: string, costo_origen: float, moneda_costo: string}>
     */
    public function stocksGenerales(string $texto): array
    {
        /** @var ListarStock $listarStock */
        $listarStock = $this->container->get(ListarStock::class);
        $texto = mb_strtolower(trim($texto));
        $stocks = [];

        foreach ($listarStock->ejecutar('nombre', 'asc') as $stock) {
            $coincide = $stock instanceof Stock
                && $stock->tipoStock() === Stock::TIPO_GENERAL
                && (Busqueda::coincide($stock->nombre(), $texto) || (string) $stock->id() === $texto);

            if ($coincide && count($stocks) < self::LIMITE_STOCKS) {
                $stocks[] = [
                    'id' => (int) $stock->id(),
                    'nombre' => $stock->nombre(),
                    'cantidad' => $stock->cantidad(),
                    'unidad' => $stock->unidad(),
                    'costo_origen' => $stock->costoOrigen() > 0 ? $stock->costoOrigen() : $stock->precioCosto(),
                    'moneda_costo' => $stock->monedaCosto(),
                ];
            }
        }

        return $stocks;
    }

    /**
     * Costo del producto y precio de cada lista según lo cargado en el formulario (antes se calculaba con JavaScript).
     *
     * @param  array<string, mixed>  $formulario
     * @param  array<int|string, string>  $porcentajes
     * @return array{costo: string, listas: array<int, string>}
     */
    public function vistaPrevia(array $formulario, array $porcentajes): array
    {
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $this->container->get(CalculadorCambioBaseMonetaria::class);
        /** @var FormateadorMoneda $formateador */
        $formateador = $this->container->get(FormateadorMoneda::class);
        $costoTexto = trim(str_replace(',', '.', (string) ($formulario['precio_costo'] ?? '')));
        $costoTexto = preg_match('/^\d+(?:\.\d+)?$/D', $costoTexto) === 1 ? $costoTexto : '0';
        $moneda = (string) ($formulario['moneda_costo'] ?? '');
        $general = ($formulario['tipo_stock_producto'] ?? '') === 'general' && $this->stockGeneralHabilitado($this->container);
        $factor = trim(str_replace(',', '.', (string) ($formulario['factor_conversion'] ?? '1')));
        $factor = $general && preg_match('/^\d+(?:\.\d+)?$/D', $factor) === 1 && (float) $factor > 0 ? $factor : '1';
        $costoPrincipal = $this->monedaCostoValida($this->container, $moneda)
            ? $this->convertirCostoPrincipal($this->container, $costoTexto, $moneda)
            : '0';
        $costoProducto = $calculador->calcularCostoProducto($costoPrincipal, $factor, $general);
        $listas = [];

        foreach ($porcentajes as $idLista => $porcentaje) {
            $porcentaje = trim(str_replace(',', '.', (string) $porcentaje));
            $listas[(int) $idLista] = preg_match('/^-?\d+(?:\.\d+)?$/D', $porcentaje) === 1
                ? $formateador->formatearPrincipal($calculador->aplicarPorcentaje($costoProducto, $porcentaje))
                : 'SIN PRECIO EN ESTA LISTA';
        }

        return ['costo' => $formateador->formatearPrincipal($costoProducto), 'listas' => $listas];
    }

    public function stockGeneralActivo(): bool
    {
        $activo = $this->stockGeneralHabilitado($this->container);

        return $activo;
    }

    public function listasActivas(): bool
    {
        $activas = $this->listasPreciosHabilitadas($this->container);

        return $activas;
    }

    /** @return array<int, array{id: int, nombre: string, activo: bool}> */
    public function listas(): array
    {
        $listas = $this->listasPreciosHabilitadas($this->container) ? $this->listasPrecios($this->container) : [];

        return $listas;
    }

    /** @return list<array{codigo: string, nombre: string, simbolo: string}> */
    public function monedas(): array
    {
        $monedas = [];

        foreach ($this->monedasActivas($this->container) as $moneda) {
            $monedas[] = ['codigo' => $moneda->codigo(), 'nombre' => $moneda->nombre(), 'simbolo' => $moneda->simbolo()];
        }

        return $monedas;
    }

    public function codigoMonedaPrincipal(): string
    {
        $codigo = $this->monedaPrincipal($this->container)->codigo();

        return $codigo;
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array{ok: bool, mensaje: string}
     */
    private function crear(array $entrada): array
    {
        $container = $this->container;
        /** @var CrearProductoRetornandoId $crearProductoRetornandoId */
        $crearProductoRetornandoId = $container->get(CrearProductoRetornandoId::class);
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);
        $datos = ['valido' => false, 'mensaje' => 'No se pudo validar el producto.'];
        $codigoDuplicado = false;
        $idProducto = 0;
        $preciosGuardados = false;
        $ok = $this->ejecutarTransaccionProducto(
            $pdo,
            'crear_producto_completo',
            function () use ($entrada, $container, $crearProductoRetornandoId, &$datos, &$codigoDuplicado, &$idProducto, &$preciosGuardados): bool {
                $datos = $this->datosProducto($entrada, $container);
                $codigoDuplicado = $datos['valido']
                    && ! $this->codigoBarrasDisponible($container, (string) $datos['codigo_barras'], null);
                $idProducto = ! $codigoDuplicado && $datos['valido']
                    ? $crearProductoRetornandoId->ejecutar(
                        (string) $datos['nombre'],
                        (string) $datos['codigo_barras'],
                        (int) $datos['id_stock'] > 0 ? (int) $datos['id_stock'] : null,
                        (float) $datos['factor_conversion'],
                        (float) $datos['ganancia'],
                        (float) $datos['precio_final'],
                        (int) $datos['activo']
                    )
                    : 0;
                $preciosGuardados = $idProducto > 0 && $this->guardarPreciosListas($container, $idProducto, $datos);
                $resultado = ! $codigoDuplicado && $datos['valido'] && $idProducto > 0 && $preciosGuardados;

                return $resultado;
            }
        );
        $mensaje = 'Producto guardado.';

        if (! $datos['valido']) {
            $mensaje = (string) $datos['mensaje'];
        } elseif ($codigoDuplicado) {
            $mensaje = 'El código de barras ya está en uso.';
        } elseif ($idProducto <= 0) {
            $mensaje = 'No se pudo crear el producto.';
        } elseif (! $preciosGuardados) {
            $mensaje = 'No se pudieron guardar las listas de precios.';
        }

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array{ok: bool, mensaje: string}
     */
    private function actualizar(int $id, array $entrada): array
    {
        $container = $this->container;
        /** @var ActualizarProducto $actualizarProducto */
        $actualizarProducto = $container->get(ActualizarProducto::class);
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);
        $datos = ['valido' => false, 'mensaje' => 'No se pudo validar el producto.'];
        $codigoDuplicado = false;
        $ok = $this->ejecutarTransaccionProducto(
            $pdo,
            'actualizar_producto_completo',
            function () use ($id, $entrada, $container, $actualizarProducto, &$datos, &$codigoDuplicado): bool {
                $datos = $this->datosProducto($entrada, $container, $id);
                $codigoDuplicado = $datos['valido']
                    && ! $this->codigoBarrasDisponible($container, (string) $datos['codigo_barras'], $id);
                $actualizado = ! $codigoDuplicado && $datos['valido']
                    && $actualizarProducto->ejecutar(
                        $id,
                        (string) $datos['nombre'],
                        (string) $datos['codigo_barras'],
                        (int) $datos['id_stock'] > 0 ? (int) $datos['id_stock'] : null,
                        (float) $datos['factor_conversion'],
                        (float) $datos['ganancia'],
                        (float) $datos['precio_final'],
                        (int) $datos['activo']
                    );
                $resultado = $actualizado && $this->guardarPreciosListas($container, $id, $datos);

                return $resultado;
            }
        );
        $mensaje = $codigoDuplicado ? 'El código de barras ya está en uso.' : ($ok ? 'Producto actualizado.' : (string) $datos['mensaje']);

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    private function codigoBarrasDisponible(Container $container, string $codigoBarras, ?int $idActual): bool
    {
        $productos = $codigoBarras !== '' ? $this->buscarProductos($container, $codigoBarras, self::LIMITE_BUSQUEDA) : [];
        $disponible = true;

        foreach ($productos as $producto) {
            $codigo = (string) ($producto['cod_barras'] ?? ($producto['codigo_barras'] ?? ''));
            $id = (int) ($producto['id'] ?? 0);

            if ($codigo === $codigoBarras && ($idActual === null || $id !== $idActual)) {
                $disponible = false;
            }
        }

        return $disponible;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buscarProductos(Container $container, string $texto, int $limite): array
    {
        $productos = [];

        if ($texto !== '') {
            /** @var BuscarProductosParaVenta $buscarProductosParaVenta */
            $buscarProductosParaVenta = $container->get(BuscarProductosParaVenta::class);
            $productos = $buscarProductosParaVenta->ejecutar(
                $texto,
                $this->modoBusqueda($texto),
                $this->idListaPredeterminada($container),
                $limite
            );
        }

        return $productos;
    }

    private function idListaPredeterminada(Container $container): int
    {
        /** @var ObtenerListaPrecioPredeterminada $obtenerListaPrecioPredeterminada */
        $obtenerListaPrecioPredeterminada = $container->get(ObtenerListaPrecioPredeterminada::class);
        $id = $obtenerListaPrecioPredeterminada->ejecutar();

        return $id;
    }

    /**
     * @return array<int, array{id: int, nombre: string, activo: bool}>
     */
    private function listasPrecios(Container $container): array
    {
        /** @var ListarListasPrecios $listarListasPrecios */
        $listarListasPrecios = $container->get(ListarListasPrecios::class);
        $listas = [];

        foreach ($this->listasCargadas ??= $listarListasPrecios->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio) {
                $listas[] = [
                    'id' => (int) $lista->id(),
                    'nombre' => $lista->nombre(),
                    'activo' => $lista->activo(),
                ];
            }
        }

        return $listas;
    }

    private function listasPreciosHabilitadas(Container $container): bool
    {
        /** @var EstadoFuncionalidades $estadoFuncionalidades */
        $estadoFuncionalidades = $container->get(EstadoFuncionalidades::class);
        $habilitadas = $estadoFuncionalidades->habilitada('listasprecios');

        return $habilitadas;
    }

    /**
     * @return array<int, array{id: int, porcentaje: string|null, precio: string|null}>
     */
    private function preciosProductoListas(Container $container, int $idProducto): array
    {
        /** @var ObtenerPrecioProductoCompleto $obtenerPrecioProductoCompleto */
        $obtenerPrecioProductoCompleto = $container->get(ObtenerPrecioProductoCompleto::class);
        $precios = [];

        foreach ($this->listasPrecios($container) as $lista) {
            $precioLista = $obtenerPrecioProductoCompleto->ejecutar($idProducto, (int) $lista['id']);
            $precios[] = [
                'id' => (int) $lista['id'],
                'porcentaje' => is_array($precioLista)
                    ? $this->formatearPorcentajeFormulario((string) $precioLista['porcentaje'])
                    : null,
                'precio' => is_array($precioLista) ? (string) $precioLista['precio'] : null,
            ];
        }

        return $precios;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConListas(Container $container, array $productos): array
    {
        $productosConListas = [];

        foreach ($productos as $producto) {
            $producto['listas_producto'] = $this->listasProductoVista($container, $producto);
            $productosConListas[] = $producto;
        }

        return $productosConListas;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConPermisoEliminar(Container $container, array $productos): array
    {
        /** @var PuedeEliminarProducto $puedeEliminarProducto */
        $puedeEliminarProducto = $container->get(PuedeEliminarProducto::class);
        $resultado = [];

        foreach ($productos as $producto) {
            $producto['puede_eliminar'] = $puedeEliminarProducto->ejecutar(
                (int) ($producto['id'] ?? 0)
            );
            $resultado[] = $producto;
        }

        return $resultado;
    }

    /**
     * @param array<int, array<string, mixed>> $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConFormatoMoneda(Container $container, array $productos): array
    {
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $resultado = [];

        foreach ($this->productosConCosto($container, $productos) as $producto) {
            $producto['costo_principal_formateado'] = $formateadorMoneda->formatearPrincipal(
                (string) $producto['costo_principal_valor']
            );
            $resultado[] = $producto;
        }

        return $resultado;
    }

    /**
     * Costo y tipo de stock de cada producto, sin consultar la base cuando la fila ya trae el stock.
     *
     * @param array<int, array<string, mixed>> $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConCosto(Container $container, array $productos): array
    {
        $resultado = [];

        foreach ($productos as $producto) {
            $sinCostoStock = ! array_key_exists('stock_precio_costo_decimal', $producto)
                && ! array_key_exists('stock_precio_costo', $producto);
            $datosStock = $sinCostoStock
                ? $this->productoFormulario($container, (int) ($producto['id'] ?? 0))
                : [];
            $producto = array_replace($datosStock, $producto);
            $producto['costo_principal_valor'] = $this->costoOperativoProducto($container, $producto);
            $producto['tipo_stock_etiqueta'] = $this->usaStockGeneral($producto)
                ? 'Asociado'
                : 'Único';
            $resultado[] = $producto;
        }

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $producto
     * @return array<int, array{nombre: string, precio: string}>
     */
    private function listasProductoVista(Container $container, array $producto): array
    {
        $listas = [];

        foreach ($this->listasPreciosHabilitadas($container) ? $this->listasPrecios($container) : [] as $lista) {
            $precioLista = $this->precioListaVista($container, (int) ($producto['id'] ?? 0), (int) $lista['id']);
            $listas[] = [
                'id' => (int) $lista['id'],
                'nombre' => (string) $lista['nombre'],
                'precio' => $precioLista,
            ];
        }

        return $listas;
    }

    private function precioListaVista(Container $container, int $idProducto, int $idLista): string
    {
        /** @var ObtenerPrecioProductoCompleto $obtenerPrecioProductoCompleto */
        $obtenerPrecioProductoCompleto = $container->get(ObtenerPrecioProductoCompleto::class);
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $precioLista = $obtenerPrecioProductoCompleto->ejecutar($idProducto, $idLista);
        $precio = is_array($precioLista) ? (string) ($precioLista['precio'] ?? '0') : '0';
        $texto = is_array($precioLista)
            ? $formateadorMoneda->formatearPrincipal($precio)
            : 'SIN PRECIO EN ESTA LISTA';

        return $texto;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listarProductos(Container $container, string $sort = 'nombre', string $direction = 'asc'): array
    {
        /** @var ListarProductosVista $listarProductosVista */
        $listarProductosVista = $container->get(ListarProductosVista::class);
        $productos = $listarProductosVista->ejecutar($sort, $direction, $this->idListaPredeterminada($container));

        return $productos;
    }

    /**
     * @return array{sort: string, direction: string}
     */
    public function ordenamiento(string $sort, string $direction): array
    {
        $columnas = ['id', 'codigo', 'nombre', 'costo_principal', 'stock', 'activo'];

        if ($this->listasPreciosHabilitadas($this->container)) {
            $columnas[] = 'precios';
        }

        if ($this->stockGeneralHabilitado($this->container)) {
            $columnas[] = 'tipo';
        }
        $ordenamiento = OrdenamientoListado::resolver($sort, $direction, $columnas, 'nombre', 'asc');

        return $ordenamiento;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function ordenarProductos(array $productos, string $sort, string $direction): array
    {
        $columnas = [
            'id' => static fn (array $producto): int => (int) ($producto['id'] ?? 0),
            'codigo' => static fn (array $producto): string => (string) ($producto['cod_barras'] ?? ''),
            'nombre' => static fn (array $producto): string => (string) ($producto['nombre'] ?? ''),
            'costo_principal' => static fn (array $producto): float => (float) ($producto['costo_principal_valor'] ?? $producto['stock_precio_costo'] ?? 0),
            'precios' => static fn (array $producto): float => (float) ($producto['precio_final'] ?? 0),
            'stock' => static fn (array $producto): float => (float) ($producto['stock_cantidad'] ?? 0),
            'tipo' => static fn (array $producto): string => (string) ($producto['tipo_stock_etiqueta'] ?? ''),
            'activo' => static fn (array $producto): int => (bool) ($producto['activo'] ?? false) ? 1 : 0,
        ];
        $ordenados = OrdenamientoListado::ordenar($productos, $columnas, $sort, $direction);

        return $ordenados;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    public function filtrarProductos(array $productos, string $codigo, string $stock, string $activo): array
    {
        $filtrados = array_values(array_filter($productos, static function (array $producto) use ($codigo, $stock, $activo): bool {
            $codigoProducto = (string) ($producto['cod_barras'] ?? ($producto['codigo_barras'] ?? ''));

            $cantidad = (float) (
                $producto['stock_cantidad']
                ?? $producto['cantidad_stock']
                ?? $producto['stock_actual']
                ?? $producto['cantidad']
                ?? $producto['stock']
                ?? 0
            );

            $estaActivo = (bool) ($producto['activo'] ?? true);

            $coincideCodigo = $codigo === '' || $codigoProducto === $codigo;
            $coincideStock = $stock === ''
                || ($stock === 'con_stock' && $cantidad > 0)
                || ($stock === 'sin_stock' && $cantidad <= 0);
            $coincideActivo = $activo === ''
                || ($activo === '1' && $estaActivo)
                || ($activo === '0' && ! $estaActivo);

            return $coincideCodigo && $coincideStock && $coincideActivo;
        }));

        return $filtrados;
    }

    public function formatearPorcentajeFormulario(string $porcentaje): string
    {
        $normalizado = trim(str_replace(',', '.', $porcentaje));
        $resultado = $normalizado;
        $decimalValido = preg_match('/^-?\d+(?:\.\d+)?$/D', $normalizado) === 1;

        if ($decimalValido && str_contains($normalizado, '.')) {
            $resultado = rtrim(rtrim($normalizado, '0'), '.');
        }

        if ($resultado === '-0') {
            $resultado = '0';
        }

        return $resultado;
    }

    private function modoBusqueda(string $texto): string
    {
        $modo = preg_match('/^\d+$/', $texto) === 1 ? 'codigo' : 'texto';

        return $modo;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosProducto(array $entrada, Container $container, ?int $idProducto = null): array
    {
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $precioCostoTexto = trim(str_replace(',', '.', (string) ($entrada['precio_costo'] ?? '0')));
        $precioCostoValido = preg_match('/^\d+(?:\.\d+)?$/D', $precioCostoTexto) === 1;
        $precioCosto = $precioCostoValido ? (float) $precioCostoTexto : -1.0;
        $monedaPrincipal = $this->monedaPrincipal($container);
        $monedaCosto = strtoupper(trim((string) ($entrada['moneda_costo'] ?? $monedaPrincipal->codigo())));
        $monedaCostoValida = $this->monedaCostoValida($container, $monedaCosto);
        $gananciaTexto = trim(str_replace(',', '.', (string) ($entrada['ganancia'] ?? '0')));
        $gananciaValida = preg_match('/^\d+(?:\.\d+)?$/D', $gananciaTexto) === 1;
        $ganancia = $gananciaValida ? (float) $gananciaTexto : -1.0;
        $stockGeneralHabilitado = $this->stockGeneralHabilitado($container);
        $tipoStockProducto = $stockGeneralHabilitado
            ? strtolower(trim((string) ($entrada['tipo_stock_producto'] ?? '')))
            : 'unico';
        $factorConversionTexto = $stockGeneralHabilitado
            ? trim(str_replace(',', '.', (string) ($entrada['factor_conversion'] ?? '1')))
            : '1';
        $factorConversionValido = preg_match('/^\d+(?:\.\d+)?$/D', $factorConversionTexto) === 1
            && bccomp($factorConversionTexto, '0', CalculadorCambioBaseMonetaria::ESCALA) > 0;
        $factorConversion = $factorConversionValido ? (float) $factorConversionTexto : 0.0;
        $listasFormulario = $this->listasPreciosHabilitadas($container)
            ? $this->listasFormulario($entrada)
            : ['validas' => true, 'valores' => [], 'mensaje' => ''];
        $precioCostoPrincipal = $precioCostoValido && $monedaCostoValida
            ? $this->convertirCostoPrincipal($container, $precioCostoTexto, $monedaCosto)
            : '0';
        $tipoStockValido = in_array($tipoStockProducto, ['general', 'unico'], true);
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $container->get(CalculadorCambioBaseMonetaria::class);
        $costoProductoPrincipal = $precioCostoValido && $monedaCostoValida && $tipoStockValido && $factorConversionValido
            ? $calculador->calcularCostoProducto(
                $precioCostoPrincipal,
                $factorConversionTexto,
                $tipoStockProducto === 'general'
            )
            : '0';
        $precioFinal = $gananciaValida
            ? $calculador->aplicarPorcentaje($costoProductoPrincipal, $gananciaTexto)
            : '0';
        $valido = $nombre !== ''
            && $precioCosto >= 0
            && $monedaCostoValida
            && $tipoStockValido
            && $listasFormulario['validas']
            && $gananciaValida
            && $factorConversionValido;
        $idStock = $valido ? $this->guardarStockProducto(
            $entrada,
            $container,
            $nombre,
            $precioCosto,
            $monedaCosto,
            (float) $precioCostoPrincipal,
            $tipoStockProducto,
            $idProducto
        ) : 0;
        $valido = $valido && $idStock > 0;
        $datos = [
            'valido' => $valido,
            'mensaje' => $valido
                ? 'Producto validado.'
                : ($listasFormulario['validas']
                    ? ($tipoStockValido ? 'Revise nombre, costo, moneda, ganancia y factor.' : 'Seleccione el tipo de stock.')
                    : (string) $listasFormulario['mensaje']),
            'nombre' => $nombre,
            'codigo_barras' => trim((string) ($entrada['codigo_barras'] ?? '')),
            'tipo_stock_producto' => $tipoStockProducto,
            'id_stock' => $idStock,
            'factor_conversion' => $factorConversion,
            'ganancia' => $ganancia,
            'precio_costo' => $precioCosto,
            'moneda_costo' => $monedaCosto,
            'precio_costo_principal' => (float) $precioCostoPrincipal,
            'precio_costo_principal_decimal' => $precioCostoPrincipal,
            'costo_producto_principal_decimal' => $costoProductoPrincipal,
            'factor_conversion_decimal' => $factorConversionTexto,
            'listas_precios' => $listasFormulario['valores'],
            'precio_final' => $precioFinal,
            'activo' => (int) ($entrada['activo'] ?? 1),
        ];

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardarPreciosListas(Container $container, int $idProducto, array $datos): bool
    {
        /** @var GuardarPrecioProducto $guardarPrecioProducto */
        $guardarPrecioProducto = $container->get(GuardarPrecioProducto::class);
        $ok = true;

        foreach ($this->listasPreciosHabilitadas($container) ? (array) $datos['listas_precios'] : [] as $idLista => $porcentaje) {
            $precio = $this->precioLista(
                $container,
                (string) $datos['costo_producto_principal_decimal'],
                (string) $porcentaje
            );
            $ok = $ok && $guardarPrecioProducto->ejecutar(
                $idProducto,
                (int) $idLista,
                (string) $porcentaje,
                $precio
            );
        }

        return $ok;
    }

    /**
     * @return array{validas: bool, valores: array<int, string>, mensaje: string}
     */
    private function listasFormulario(array $entrada): array
    {
        $listasFormulario = ($entrada['listas'] ?? []);
        $listas = [
            'validas' => true,
            'valores' => [],
            'mensaje' => '',
        ];

        if (is_array($listasFormulario)) {
            foreach ($listasFormulario as $idLista => $datosLista) {
                $porcentaje = is_array($datosLista) ? trim((string) ($datosLista['porcentaje'] ?? '')) : '';
                $porcentaje = str_replace(',', '.', $porcentaje);
                $formatoValido = preg_match('/^-?\d+(?:\.\d+)?$/D', $porcentaje) === 1;
                $minimoValido = $formatoValido
                    && bccomp($porcentaje, '-100', CalculadorCambioBaseMonetaria::ESCALA) >= 0;

                if ($porcentaje === '') {
                    unset($listas['valores'][(int) $idLista]);
                } elseif ($formatoValido && $minimoValido) {
                    $listas['valores'][(int) $idLista] = $porcentaje;
                } else {
                    $listas['validas'] = false;
                    $listas['mensaje'] = 'El porcentaje debe ser un decimal mayor o igual que -100 %.';
                }
            }
        }

        return $listas;
    }

    private function precioLista(
        Container $container,
        string $costoProductoPrincipal,
        string $porcentaje
    ): string {
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $container->get(CalculadorCambioBaseMonetaria::class);
        $precio = $calculador->aplicarPorcentaje($costoProductoPrincipal, $porcentaje);

        return $precio;
    }

    private function guardarStockProducto(
        array $entrada,
        Container $container,
        string $nombre,
        float $precioCosto,
        string $monedaCosto,
        float $precioCostoPrincipal,
        string $tipoStockProducto,
        ?int $idProducto
    ): int {
        $idStock = (int) ($entrada['id_stock'] ?? 0);
        $stock = $tipoStockProducto === 'general' && $idStock > 0 ? $this->stockPorId($container, $idStock) : null;

        if ($tipoStockProducto === 'general' && $stock instanceof Stock) {
            $idStock = $stock->tipoStock() === 'general' ? $idStock : 0;
        } elseif ($tipoStockProducto === 'unico') {
            $stockProducto = $idProducto !== null
                ? $this->stockPorProducto($container, $idProducto)
                : null;

            if ($stockProducto instanceof Stock && $stockProducto->esPropio()) {
                /** @var ActualizarStock $actualizarStock */
                $actualizarStock = $container->get(ActualizarStock::class);
                $actualizado = $actualizarStock->ejecutar(
                    (int) $stockProducto->id(),
                    $nombre,
                    $stockProducto->unidad(),
                    $stockProducto->cantidad(),
                    $precioCostoPrincipal,
                    (int) ($entrada['activo'] ?? 1),
                    $stockProducto->stockMinimo(),
                    $stockProducto->stockMaximo(),
                    Stock::TIPO_PROPIO,
                    $monedaCosto,
                    $precioCosto
                );
                $idStock = $actualizado ? (int) $stockProducto->id() : 0;
            } else {
                /** @var CrearStockRetornandoId $crearStockRetornandoId */
                $crearStockRetornandoId = $container->get(CrearStockRetornandoId::class);
                $idStock = $crearStockRetornandoId->ejecutar(
                    $nombre,
                    'unidad',
                    0,
                    $precioCostoPrincipal,
                    (int) ($entrada['activo'] ?? 1),
                    0,
                    0,
                    Stock::TIPO_PROPIO,
                    $monedaCosto,
                    $precioCosto
                );
            }
        } else {
            $idStock = 0;
        }

        return $idStock;
    }

    private function stockPorProducto(Container $container, int $idProducto): ?Stock
    {
        /** @var ObtenerStockPorProducto $obtenerStockPorProducto */
        $obtenerStockPorProducto = $container->get(ObtenerStockPorProducto::class);
        $stock = $obtenerStockPorProducto->ejecutar($idProducto);

        return $stock;
    }

    private function stockGeneralHabilitado(Container $container): bool
    {
        /** @var ConsultarStockGeneralHabilitado $consultarStockGeneralHabilitado */
        $consultarStockGeneralHabilitado = $container->get(ConsultarStockGeneralHabilitado::class);
        $habilitado = $consultarStockGeneralHabilitado->ejecutar();

        return $habilitado;
    }

    private function ejecutarTransaccionProducto(PDO $pdo, string $savepoint, callable $operacion): bool
    {
        $transaccionPropia = ! $pdo->inTransaction();
        $savepointCreado = false;
        $resultado = false;

        try {
            if ($transaccionPropia) {
                $pdo->beginTransaction();
            } else {
                $savepointCreado = $pdo->exec('SAVEPOINT ' . $savepoint) !== false;
            }

            $resultado = (bool) $operacion();

            if ($resultado && $transaccionPropia) {
                $pdo->commit();
            } elseif ($resultado && $savepointCreado) {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            } elseif ($transaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            } elseif ($savepointCreado) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
        } catch (\Throwable $throwable) {
            if ($transaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            } elseif ($savepointCreado) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }

            report($throwable);
            $resultado = false;
        }

        return $resultado;
    }

    private function stockPorId(Container $container, int $idStock): ?Stock
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($idStock);
        $stockEncontrado = $stock instanceof Stock ? $stock : null;

        return $stockEncontrado;
    }

    /** @return Moneda[] */
    private function monedasActivas(Container $container): array
    {
        /** @var ListarMonedasActivas $listarMonedasActivas */
        $listarMonedasActivas = $container->get(ListarMonedasActivas::class);
        $monedas = $listarMonedasActivas->ejecutar();

        return $monedas;
    }

    private function monedaPrincipal(Container $container): Moneda
    {
        /** @var ConversorMonedas $conversorMonedas */
        $conversorMonedas = $container->get(ConversorMonedas::class);
        $principal = $conversorMonedas->principal();

        return $principal;
    }

    private function monedaCostoValida(Container $container, string $codigo): bool
    {
        $valida = false;

        foreach ($this->monedasActivas($container) as $moneda) {
            if ($moneda->codigo() === $codigo) {
                $valida = true;
            }
        }

        return $valida;
    }

    private function convertirCostoPrincipal(
        Container $container,
        string $importe,
        string $codigo
    ): string {
        /** @var ConversorMonedas $conversorMonedas */
        $conversorMonedas = $container->get(ConversorMonedas::class);
        $convertido = $conversorMonedas->convertirAPrincipal($importe, $codigo);

        return $convertido;
    }

    /** @param array<string, mixed> $producto */
    private function costoOperativoProducto(Container $container, array $producto): string
    {
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $this->calculador ??= $container->get(CalculadorCambioBaseMonetaria::class);
        $costoStock = (string) (
            $producto['stock_precio_costo_decimal']
            ?? $producto['stock_precio_costo']
            ?? '0'
        );
        $factor = (string) (
            $producto['factor_conversion_decimal']
            ?? $producto['factor_conversion']
            ?? '1'
        );
        $resultado = $calculador->calcularCostoProducto(
            $costoStock,
            $factor,
            $this->usaStockGeneral($producto)
        );

        return $resultado;
    }

    /** @param array<string, mixed> $producto */
    private function usaStockGeneral(array $producto): bool
    {
        $resultado = (string) ($producto['stock_tipo_stock'] ?? $producto['tipo_stock'] ?? '') === Stock::TIPO_GENERAL;

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    private function productoFormulario(Container $container, int $idProducto): array
    {
        /** @var BuscarProductoFormularioPorId $buscarProductoFormularioPorId */
        $buscarProductoFormularioPorId = $container->get(BuscarProductoFormularioPorId::class);
        $producto = $idProducto > 0 ? $buscarProductoFormularioPorId->ejecutar($idProducto) : null;
        $datos = is_array($producto) ? $producto : [];

        return $datos;
    }
}
