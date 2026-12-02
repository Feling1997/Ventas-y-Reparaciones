<?php

declare(strict_types=1);

namespace Ventas\Productos\Infrastructure;

use Ventas\Core\Domain\Servicios\Busqueda;
use PDO;
use Ventas\Core\Infrastructure\Persistence\Mysql\ConTransaccionesPropias;
use Ventas\Productos\Domain\Servicios\NombreBaseProductoStock;
use Ventas\Productos\Domain\Entidades\Producto;
use Ventas\Productos\Domain\Repositorios\ProductoRepository;

final class MySQLProductoRepository implements ProductoRepository
{
    use ConTransaccionesPropias;

    public function __construct(private readonly PDO $pdo) {}

    public function listar(): array
    {
        $productos = [];
        $statement = $this->pdo->prepare(
            "SELECT p.id, p.nombre, p.cod_barras, p.id_stock, p.factor_conversion, p.ganancia, p.precio_final, p.activo, p.creado_en,
                    COALESCE(s.nombre, 'Sin stock asociado') AS stock_nombre, s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                    s.cantidad AS stock_cantidad, s.stock_minimo, s.stock_maximo, s.precio_costo AS stock_precio_costo,
                    s.moneda_costo AS stock_moneda_costo, s.costo_origen AS stock_costo_origen
             FROM productos p
             LEFT JOIN stock s ON s.id = p.id_stock
             ORDER BY p.nombre ASC, p.id ASC"
        );

        $statement->execute();
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $productos[] = new Producto(
                (int) $fila['id'],
                (string) $fila['nombre'],
                isset($fila['cod_barras']) ? (string) $fila['cod_barras'] : null,
                isset($fila['id_stock']) ? (int) $fila['id_stock'] : null,
                (float) $fila['factor_conversion'],
                (float) $fila['ganancia'],
                (float) $fila['precio_final'],
                (int) $fila['activo'] === 1,
                isset($fila['creado_en']) ? (string) $fila['creado_en'] : null
            );
        }

        return $productos;
    }

    public function buscarPorId(int $id): ?Producto
    {
        $producto = null;
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.nombre, p.cod_barras, p.id_stock, p.factor_conversion, p.ganancia, p.precio_final, p.activo, p.creado_en,
                    s.nombre AS stock_nombre, s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                    s.cantidad AS stock_cantidad, s.stock_minimo, s.stock_maximo, s.precio_costo AS stock_precio_costo,
                    s.moneda_costo AS stock_moneda_costo, s.costo_origen AS stock_costo_origen
             FROM productos p
             LEFT JOIN stock s ON s.id = p.id_stock
             WHERE p.id = :id
             LIMIT 1'
        );

        $statement->execute(['id' => $id]);
        $fila = $statement->fetch();

        if (is_array($fila)) {
            $producto = new Producto(
                (int) $fila['id'],
                (string) $fila['nombre'],
                isset($fila['cod_barras']) ? (string) $fila['cod_barras'] : null,
                isset($fila['id_stock']) ? (int) $fila['id_stock'] : null,
                (float) $fila['factor_conversion'],
                (float) $fila['ganancia'],
                (float) $fila['precio_final'],
                (int) $fila['activo'] === 1,
                isset($fila['creado_en']) ? (string) $fila['creado_en'] : null
            );
        }

        return $producto;
    }

    public function listarParaVista(string $ordenCampo, string $ordenDireccion, int $idListaPrecio): array
    {
        $productos = [];
        $ordenColumna = $this->columnaOrdenVista($ordenCampo);
        $direccion = strtoupper($ordenDireccion) === 'DESC' ? 'DESC' : 'ASC';
        $statement = $this->pdo->prepare(
            "SELECT p.id, p.nombre, p.cod_barras, p.id_stock, p.factor_conversion, p.ganancia, p.precio_final, p.activo, p.creado_en,
                    COALESCE(s.nombre, 'Sin stock asociado') AS stock_nombre, s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                    s.cantidad AS stock_cantidad, s.stock_minimo, s.stock_maximo, s.precio_costo AS stock_precio_costo,
                    s.moneda_costo AS stock_moneda_costo, s.costo_origen AS stock_costo_origen,
                    pl.id_producto AS precio_configurado, pl.porcentaje AS precio_porcentaje, pl.precio AS precio_valor
             FROM productos p
             LEFT JOIN stock s ON s.id = p.id_stock
             LEFT JOIN (
                 SELECT id_producto, MAX(porcentaje) AS porcentaje, MAX(precio) AS precio
                 FROM producto_precios
                 WHERE id_lista = ?
                 GROUP BY id_producto
             ) pl ON pl.id_producto = p.id
             ORDER BY {$ordenColumna} {$direccion}, p.id ASC"
        );

        // Precio de la lista en la misma consulta: antes era una consulta por producto (lento con miles).
        $statement->execute([$idListaPrecio]);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $productos[] = $this->mapearProductoVista($fila, $idListaPrecio);
        }

        return $productos;
    }

    public function buscarFormularioPorId(int $id): ?array
    {
        $producto = null;
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.nombre, p.cod_barras, p.id_stock, p.factor_conversion, p.ganancia, p.precio_final, p.activo, p.creado_en,
                    s.nombre AS stock_nombre, s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                    s.cantidad AS stock_cantidad, s.stock_minimo, s.stock_maximo, s.precio_costo AS stock_precio_costo,
                    s.moneda_costo AS stock_moneda_costo, s.costo_origen AS stock_costo_origen,
                    (SELECT COUNT(*) FROM productos px WHERE px.id_stock = p.id_stock) AS productos_asociados_stock
             FROM productos p
             LEFT JOIN stock s ON s.id = p.id_stock
             WHERE p.id = ?
             LIMIT 1'
        );

        $statement->execute([$id]);
        $fila = $statement->fetch();

        if (is_array($fila)) {
            $producto = $this->mapearProductoFormulario($fila);
        }

        return $producto;
    }

    public function preciosProducto(int $idProducto): array
    {
        $precios = [];

        if ($idProducto > 0) {
            $statement = $this->pdo->prepare(
                'SELECT pp.id_lista, pp.porcentaje, pp.precio, l.nombre AS lista_nombre
                 FROM producto_precios pp
                 INNER JOIN listas_precios l ON l.id = pp.id_lista
                 WHERE pp.id_producto = ?'
            );

            $statement->execute([$idProducto]);
            $filas = $statement->fetchAll();

            foreach ($filas as $fila) {
                $precios[(int) $fila['id_lista']] = $fila;
            }

        }

        return $precios;
    }

    public function listarPorStock(int $idStock): array
    {
        $productos = [];
        $statement = $this->pdo->prepare(
            'SELECT p.id,
                    p.nombre,
                    p.cod_barras,
                    p.id_stock,
                    p.factor_conversion,
                    p.ganancia,
                    p.precio_final,
                    p.activo,
                    p.creado_en
             FROM productos p
             WHERE p.id_stock = :id_stock
             ORDER BY p.nombre ASC, p.id ASC'
        );

        $statement->execute(['id_stock' => $idStock]);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $productos[] = new Producto(
                (int) $fila['id'],
                (string) $fila['nombre'],
                isset($fila['cod_barras']) ? (string) $fila['cod_barras'] : null,
                isset($fila['id_stock']) ? (int) $fila['id_stock'] : null,
                (float) $fila['factor_conversion'],
                (float) $fila['ganancia'],
                (float) $fila['precio_final'],
                (int) $fila['activo'] === 1,
                isset($fila['creado_en']) ? (string) $fila['creado_en'] : null
            );
        }

        return $productos;
    }

    public function buscarParaVenta(
        string $texto,
        string $modo,
        int $idListaPrecio,
        int $limite
    ): array {
        $productos = [];
        $textoNormalizado = trim($texto);
        $limiteNormalizado = max(1, min(50, $limite));
        $soloCodigo = $modo === 'codigo';
        $statement = $this->crearConsultaBuscarParaVenta($textoNormalizado, $soloCodigo, $limiteNormalizado);
        $parametros = $this->parametrosBuscarParaVenta($textoNormalizado, $soloCodigo);

        $statement->execute($parametros);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $precioInfo = $this->precioProductoCargado((int) $fila['id'], $idListaPrecio);
            $precio = $precioInfo !== null ? (string) $precioInfo['precio'] : '0';
            $productos[] = [
                'id' => (int) $fila['id'],
                'nombre' => (string) $fila['nombre'],
                'cod_barras' => (string) ($fila['cod_barras'] ?? ''),
                'precio' => $precio,
                'sin_precio' => $precioInfo === null,
                'precios_lista' => (string) ($fila['precios_lista'] ?? ''),
                'id_stock' => isset($fila['id_stock']) ? (int) $fila['id_stock'] : null,
                'factor_conversion' => (float) ($fila['factor_conversion'] ?? 1),
                'stock_unidad' => (string) ($fila['stock_unidad'] ?? 'u'),
                'stock_tipo_stock' => (string) ($fila['stock_tipo_stock'] ?? ''),
                'stock_cantidad' => (float) ($fila['stock_cantidad'] ?? 0),
                'unidad_decimales' => (int) ($fila['unidad_decimales'] ?? 3),
            ];
        }

        return $productos;
    }

    public function obtenerPrecioPorLista(
        int $idProducto,
        int $idListaPrecio
    ): ?array {
        return $this->precioProductoCargado($idProducto, $idListaPrecio);
    }

    public function obtenerProductoParaVenta(int $idProducto): ?array
    {
        $producto = null;

        if ($idProducto > 0) {
            $statement = $this->pdo->prepare(
                'SELECT id, nombre, precio_final, id_stock, id_asociado, factor_conversion, activo
                 FROM productos
                 WHERE id = ?
                 LIMIT 1'
            );

            $statement->execute([$idProducto]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $producto = $fila;
            }
        }

        return $producto;
    }

    public function buscarPorCodigoOPluVenta(string $codigo): ?array
    {
        $producto = null;
        $codigoNormalizado = preg_replace('/\D+/', '', $codigo) ?? '';
        $codigoNormalizado = trim($codigoNormalizado);

        if ($codigoNormalizado !== '') {
            $statement = $this->pdo->prepare(
                "SELECT id, nombre, cod_barras, precio_final, factor_conversion, id_stock, id_asociado, activo
                 FROM productos
                 WHERE activo = 1 AND (cod_barras = ? OR TRIM(LEADING '0' FROM cod_barras) = TRIM(LEADING '0' FROM ?))
                 ORDER BY CHAR_LENGTH(cod_barras) ASC
                 LIMIT 1"
            );

            $statement->execute([$codigoNormalizado, $codigoNormalizado]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $producto = $fila;
            }
        }

        return $producto;
    }

    public function buscarPorCodigoBarras(string $codigo): ?array
    {
        $producto = null;
        $codigoNormalizado = trim($codigo);

        if ($codigoNormalizado !== '') {
            $statement = $this->pdo->prepare(
                "SELECT id, nombre, cod_barras, precio_final, factor_conversion, id_stock, id_asociado, activo
                 FROM productos
                 WHERE cod_barras = ? OR TRIM(LEADING '0' FROM cod_barras) = TRIM(LEADING '0' FROM ?)
                 LIMIT 1"
            );

            $statement->execute([$codigoNormalizado, $codigoNormalizado]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $producto = $fila;
            }
        }

        return $producto;
    }

    public function stockExiste(int $idStock): bool
    {
        $ok = false;

        if ($idStock > 0) {
            $statement = $this->pdo->prepare('SELECT id FROM stock WHERE id = ? LIMIT 1');
            $statement->execute([$idStock]);
            $fila = $statement->fetch();
            $ok = is_array($fila) && isset($fila['id']);
        }

        return $ok;
    }

    public function obtenerPrecioCostoStock(int $idStock): ?float
    {
        $precio = null;

        if ($idStock > 0) {
            $statement = $this->pdo->prepare('SELECT precio_costo FROM stock WHERE id = ? LIMIT 1');
            $statement->execute([$idStock]);
            $fila = $statement->fetch();
            if (is_array($fila)) {
                $precio = (float) ($fila['precio_costo'] ?? 0);
            }
        }

        return $precio;
    }

    public function calcularPrecioFinal(float $precioCosto, float $factorConversion, float $ganancia): float
    {
        if ($precioCosto < 0) {
            $precioCosto = 0.0;
        }

        if ($factorConversion < 0) {
            $factorConversion = 0.0;
        }

        if ($ganancia < 0) {
            $ganancia = 0.0;
        }

        return ($precioCosto * $factorConversion) * (1 + ($ganancia / 100));
    }

    public function crear(
        string $nombre,
        string $codBarras,
        ?int $idStock,
        float $factorConversion,
        float $ganancia,
        float $precioFinal,
        int $activo
    ): bool {
        $statement = $this->pdo->prepare(
            'INSERT INTO productos (nombre, cod_barras, id_stock, id_asociado, factor_conversion, ganancia, precio_final, activo)
             VALUES (?, ?, ?, NULL, ?, ?, ?, ?)'
        );

        return $statement->execute([$nombre, $codBarras, $idStock, $factorConversion, $ganancia, $precioFinal, $activo]);
    }

    public function crearRetornandoId(
        string $nombre,
        string $codBarras,
        ?int $idStock,
        float $factorConversion,
        float $ganancia,
        float $precioFinal,
        int $activo
    ): int {
        $id = 0;
        $statement = $this->pdo->prepare(
            'INSERT INTO productos (nombre, cod_barras, id_stock, id_asociado, factor_conversion, ganancia, precio_final, activo)
             VALUES (?, ?, ?, NULL, ?, ?, ?, ?)'
        );

        if ($statement->execute([$nombre, $codBarras, $idStock, $factorConversion, $ganancia, $precioFinal, $activo])) {
            $id = (int) $this->pdo->lastInsertId();
        }

        return $id;
    }

    public function actualizar(
        int $id,
        string $nombre,
        string $codBarras,
        ?int $idStock,
        float $factorConversion,
        float $ganancia,
        float $precioFinal,
        int $activo
    ): bool {
        $ok = false;
        $transaccionPropia = false;
        $savepoint = false;

        try {
            $transaccionPropia = ! $this->pdo->inTransaction();

            if ($transaccionPropia) {
                $this->iniciarTransaccion();
            } else {
                $this->pdo->exec('SAVEPOINT actualizar_producto');
                $savepoint = true;
            }
            $statementAnterior = $this->pdo->prepare(
                'SELECT p.nombre,
                        p.id_stock,
                        s.nombre AS stock_nombre,
                        s.tipo_stock AS stock_tipo
                 FROM productos p
                 LEFT JOIN stock s ON s.id = p.id_stock
                 WHERE p.id = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $statementAnterior->execute([$id]);
            $productoAnterior = $statementAnterior->fetch(PDO::FETCH_ASSOC);
            $esPrincipal = is_array($productoAnterior)
                && (int) ($productoAnterior['id_stock'] ?? 0) > 0
                && (int) ($productoAnterior['id_stock'] ?? 0) === (int) $idStock
                && (string) ($productoAnterior['stock_tipo'] ?? '') === 'general'
                && NombreBaseProductoStock::sonIguales(
                    (string) ($productoAnterior['nombre'] ?? ''),
                    (string) ($productoAnterior['stock_nombre'] ?? '')
                );

            if ($esPrincipal && ! NombreBaseProductoStock::sonIguales(
                (string) $productoAnterior['stock_nombre'],
                $nombre
            )) {
                $this->sincronizarNombreStockGeneral(
                    (int) $productoAnterior['id_stock'],
                    (string) $productoAnterior['stock_nombre'],
                    $nombre
                );
            }

            $statement = $this->pdo->prepare(
                'UPDATE productos
                 SET nombre = ?, cod_barras = ?, id_stock = ?, id_asociado = NULL, factor_conversion = ?, ganancia = ?, precio_final = ?, activo = ?
                 WHERE id = ?'
            );
            $ok = $statement->execute([
                $nombre,
                $codBarras,
                $idStock,
                $factorConversion,
                $ganancia,
                $precioFinal,
                $activo,
                $id,
            ]);

            if ($ok) {
                if ($transaccionPropia) {
                    $this->confirmarTransaccion();
                } elseif ($savepoint) {
                    $this->pdo->exec('RELEASE SAVEPOINT actualizar_producto');
                }
            } else {
                if ($transaccionPropia) {
                    $this->revertirTransaccion();
                } elseif ($savepoint) {
                    $this->pdo->exec('ROLLBACK TO SAVEPOINT actualizar_producto');
                    $this->pdo->exec('RELEASE SAVEPOINT actualizar_producto');
                }
            }
        } catch (\Throwable $e) {
            if ($transaccionPropia && $this->pdo->inTransaction()) {
                $this->revertirTransaccion();
            } elseif ($savepoint && $this->pdo->inTransaction()) {
                $this->pdo->exec('ROLLBACK TO SAVEPOINT actualizar_producto');
                $this->pdo->exec('RELEASE SAVEPOINT actualizar_producto');
            }

            $this->registrarError('Producto::actualizar', $e->getMessage());
            $ok = false;
        }

        return $ok;
    }

    private function sincronizarNombreStockGeneral(
        int $idStock,
        string $nombreAnterior,
        string $nombreNuevo
    ): void {
        $actualizarStock = $this->pdo->prepare('UPDATE stock SET nombre = ? WHERE id = ?');
        $actualizarStock->execute([$nombreNuevo, $idStock]);
        $statementProductos = $this->pdo->prepare(
            'SELECT id, nombre FROM productos WHERE id_stock = ? FOR UPDATE'
        );
        $statementProductos->execute([$idStock]);
        $productos = $statementProductos->fetchAll(PDO::FETCH_ASSOC);
        $actualizarProducto = $this->pdo->prepare('UPDATE productos SET nombre = ? WHERE id = ?');

        foreach ($productos as $producto) {
            $nombreActual = (string) ($producto['nombre'] ?? '');
            $nombreSincronizado = NombreBaseProductoStock::reemplazar(
                $nombreActual,
                $nombreAnterior,
                $nombreNuevo
            );

            if ($nombreSincronizado !== $nombreActual) {
                $actualizarProducto->execute([$nombreSincronizado, (int) $producto['id']]);
            }
        }
    }

    public function tieneHistorialAsociado(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM (
                 SELECT id FROM detalle_venta WHERE id_producto = :venta_producto
                 UNION ALL
                 SELECT id FROM detalle_presupuesto WHERE id_producto = :presupuesto_producto
                 UNION ALL
                 SELECT id FROM historial_precios WHERE id_producto = :historial_producto
             ) relaciones
             LIMIT 1'
        );
        $statement->execute([
            'venta_producto' => $id,
            'presupuesto_producto' => $id,
            'historial_producto' => $id,
        ]);
        $tieneHistorial = is_array($statement->fetch(PDO::FETCH_ASSOC));

        return $tieneHistorial;
    }

    public function eliminar(int $id): bool
    {
        $eliminado = false;

        if (! $this->tieneHistorialAsociado($id)) {
            try {
                $this->iniciarTransaccion();
                $statementProducto = $this->pdo->prepare(
                    'SELECT p.id_stock, s.tipo_stock
                     FROM productos p
                     LEFT JOIN stock s ON s.id = p.id_stock
                     WHERE p.id = ?
                     LIMIT 1
                     FOR UPDATE'
                );
                $statementProducto->execute([$id]);
                $producto = $statementProducto->fetch(PDO::FETCH_ASSOC);

                if (is_array($producto)) {
                    $this->pdo->prepare('DELETE FROM stock_alertas_leidas WHERE id_producto = ?')->execute([$id]);
                    $this->pdo->prepare('DELETE FROM producto_precios WHERE id_producto = ?')->execute([$id]);
                    $deleteProducto = $this->pdo->prepare('DELETE FROM productos WHERE id = ?');
                    $deleteProducto->execute([$id]);
                    $eliminado = $deleteProducto->rowCount() === 1;
                    $idStock = (int) ($producto['id_stock'] ?? 0);

                    if ($eliminado && $idStock > 0 && (string) ($producto['tipo_stock'] ?? '') === 'propio') {
                        $productosStock = $this->pdo->prepare(
                            'SELECT id FROM productos WHERE id_stock = ? OR id_asociado = ? LIMIT 1'
                        );
                        $productosStock->execute([$idStock, $idStock]);

                        if (! is_array($productosStock->fetch(PDO::FETCH_ASSOC))) {
                            $this->pdo->prepare('DELETE FROM stock WHERE id = ?')->execute([$idStock]);
                        }
                    }
                }

                $this->confirmarTransaccion();
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->revertirTransaccion();
                }

                $this->registrarError('Producto::eliminar', $e->getMessage());
                $eliminado = false;
            }
        }

        return $eliminado;
    }

    public function eliminarNoVendido(): int
    {
        return $this->eliminarNoVendidos();
    }

    public function eliminarNoVendidos(): int
    {
        $eliminados = 0;

        try {
            $this->iniciarTransaccion();
            $statement = $this->pdo->prepare(
                'SELECT p.id, p.id_stock
                 FROM productos p
                 WHERE NOT EXISTS (SELECT 1 FROM detalle_venta d WHERE d.id_producto = p.id)
                   AND NOT EXISTS (SELECT 1 FROM detalle_presupuesto dp WHERE dp.id_producto = p.id)
                   AND NOT EXISTS (SELECT 1 FROM historial_precios hp WHERE hp.id_producto = p.id)'
            );
            $statement->execute();
            $productos = $statement->fetchAll();
            $deletePrecios = $this->pdo->prepare('DELETE FROM producto_precios WHERE id_producto = ?');
            $deleteProducto = $this->pdo->prepare('DELETE FROM productos WHERE id = ?');
            $conteoStock = $this->pdo->prepare(
                'SELECT COUNT(*) AS cantidad
                 FROM productos
                 WHERE id_stock = ? OR id_asociado = ?'
            );
            $deleteStock = $this->pdo->prepare('DELETE FROM stock WHERE id = ?');
            $idsStock = [];

            foreach ($productos as $producto) {
                $idProducto = (int) $producto['id'];
                $idStock = (int) ($producto['id_stock'] ?? 0);
                $deletePrecios->execute([$idProducto]);
                $deleteProducto->execute([$idProducto]);
                $eliminados++;

                if ($idStock > 0) {
                    $idsStock[$idStock] = $idStock;
                }
            }

            foreach ($idsStock as $idStock) {
                $conteoStock->execute([$idStock, $idStock]);
                $fila = $conteoStock->fetch();
                $cantidad = is_array($fila) ? (int) ($fila['cantidad'] ?? 0) : 0;

                if ($cantidad === 0) {
                    $deleteStock->execute([$idStock]);
                }
            }

            $this->confirmarTransaccion();
        } catch (\Throwable) {
            if ($this->pdo->inTransaction()) {
                $this->revertirTransaccion();
            }

            $eliminados = 0;
        }

        return $eliminados;
    }

    private function crearConsultaBuscarParaVenta(
        string $texto,
        bool $soloCodigo,
        int $limite
    ): \PDOStatement {
        if ($texto === '') {
            $statement = $this->pdo->prepare(
                'SELECT p.id, p.nombre, p.cod_barras, p.precio_final, p.factor_conversion, p.id_stock, p.id_asociado,
                        s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                        s.cantidad AS stock_cantidad, COALESCE(um.decimales, 3) AS unidad_decimales,
                        GROUP_CONCAT(CONCAT(pp.id_lista, '."':'".', pp.precio) SEPARATOR '."'|'".') AS precios_lista
                 FROM productos p
                 LEFT JOIN stock s ON s.id = p.id_stock
                 LEFT JOIN unidades_medida um ON um.abreviatura COLLATE utf8mb4_unicode_ci = s.unidad COLLATE utf8mb4_unicode_ci
                 LEFT JOIN producto_precios pp ON pp.id_producto = p.id
                 WHERE p.activo = 1
                 GROUP BY p.id, p.nombre, p.cod_barras, p.precio_final, p.factor_conversion, p.id_stock, p.id_asociado, s.unidad, s.tipo_stock, s.cantidad, um.decimales
                 ORDER BY p.nombre ASC
                 LIMIT '.$limite
            );
        } elseif ($soloCodigo) {
            $statement = $this->pdo->prepare(
                'SELECT p.id, p.nombre, p.cod_barras, p.precio_final, p.factor_conversion, p.id_stock, p.id_asociado,
                        s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                        s.cantidad AS stock_cantidad, COALESCE(um.decimales, 3) AS unidad_decimales,
                        GROUP_CONCAT(CONCAT(pp.id_lista, '."':'".', pp.precio) SEPARATOR '."'|'".') AS precios_lista
                 FROM productos p
                 LEFT JOIN stock s ON s.id = p.id_stock
                 LEFT JOIN unidades_medida um ON um.abreviatura COLLATE utf8mb4_unicode_ci = s.unidad COLLATE utf8mb4_unicode_ci
                 LEFT JOIN producto_precios pp ON pp.id_producto = p.id
                 WHERE p.activo = 1 AND (CAST(p.id AS CHAR) LIKE ? OR p.cod_barras LIKE ?)
                 GROUP BY p.id, p.nombre, p.cod_barras, p.precio_final, p.factor_conversion, p.id_stock, p.id_asociado, s.unidad, s.tipo_stock, s.cantidad, um.decimales
                 ORDER BY CHAR_LENGTH(p.cod_barras) ASC, p.nombre ASC
                 LIMIT '.$limite
            );
        } else {
            $statement = $this->pdo->prepare(
                'SELECT p.id, p.nombre, p.cod_barras, p.precio_final, p.factor_conversion, p.id_stock, p.id_asociado,
                        s.unidad AS stock_unidad, s.tipo_stock AS stock_tipo_stock,
                        s.cantidad AS stock_cantidad, COALESCE(um.decimales, 3) AS unidad_decimales,
                        GROUP_CONCAT(CONCAT(pp.id_lista, '."':'".', pp.precio) SEPARATOR '."'|'".') AS precios_lista
                 FROM productos p
                 LEFT JOIN stock s ON s.id = p.id_stock
                 LEFT JOIN unidades_medida um ON um.abreviatura COLLATE utf8mb4_unicode_ci = s.unidad COLLATE utf8mb4_unicode_ci
                 LEFT JOIN producto_precios pp ON pp.id_producto = p.id
                 WHERE p.activo = 1 AND (CONCAT(\' \', p.nombre) LIKE ? OR p.cod_barras LIKE ?)
                 GROUP BY p.id, p.nombre, p.cod_barras, p.precio_final, p.factor_conversion, p.id_stock, p.id_asociado, s.unidad, s.tipo_stock, s.cantidad, um.decimales
                 ORDER BY p.nombre ASC
                 LIMIT '.$limite
            );
        }

        return $statement;
    }

    private function parametrosBuscarParaVenta(string $texto, bool $soloCodigo): array
    {
        $parametros = [];

        if ($texto !== '' && $soloCodigo) {
            $parametros[] = $texto.'%';
            $parametros[] = $texto.'%';
        }

        if ($texto !== '' && ! $soloCodigo) {
            $parametros[] = Busqueda::patronSql($texto);
            $parametros[] = $texto.'%';
        }

        return $parametros;
    }

    private function precioProductoCargado(int $idProducto, int $idLista): ?array
    {
        $precio = null;

        if ($idProducto > 0 && $idLista > 0) {
            $statement = $this->pdo->prepare(
                "SELECT pp.id_producto AS precio_configurado, pp.porcentaje, pp.precio
                 FROM productos p
                 LEFT JOIN producto_precios pp ON pp.id_producto = p.id AND pp.id_lista = ?
                 WHERE p.id = ?
                 LIMIT 1"
            );
            $statement->execute([$idLista, $idProducto]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $precio = $this->mapearPrecioProductoCargado($fila);
            }
        }

        return $precio;
    }

    private function mapearPrecioProductoCargado(array $fila): ?array
    {
        $precio = null;
        if ($fila['precio_configurado'] !== null) {
            $precio = [
                'porcentaje' => (string) $fila['porcentaje'],
                'precio' => (string) $fila['precio'],
            ];
        }

        return $precio;
    }

    private function columnaOrdenVista(string $ordenCampo): string
    {
        $columnas = [
            'id' => 'p.id',
            'codigo' => 'p.cod_barras',
            'codigo_barras' => 'p.cod_barras',
            'nombre' => 'p.nombre',
            'costo' => 'COALESCE(s.costo_origen, s.precio_costo, 0)',
            'moneda' => 's.moneda_costo',
            'precio' => 'p.precio_final',
            'precios' => 'p.precio_final',
            'stock' => 'COALESCE(s.cantidad, 0)',
            'estado' => 'p.activo',
            'activo' => 'p.activo',
            'fecha' => 'p.creado_en',
        ];
        $columna = $columnas[$ordenCampo] ?? $columnas['nombre'];

        return $columna;
    }

    private function mapearProductoVista(array $fila, int $idListaPrecio): array
    {
        $precioLista = array_key_exists('precio_configurado', $fila)
            ? $this->mapearPrecioProductoCargado(['precio_configurado' => $fila['precio_configurado'], 'porcentaje' => $fila['precio_porcentaje'], 'precio' => $fila['precio_valor']])
            : $this->precioProductoCargado((int) $fila['id'], $idListaPrecio);
        $precio = $precioLista !== null ? (string) $precioLista['precio'] : '0';
        $porcentaje = $precioLista !== null ? (string) $precioLista['porcentaje'] : '0';

        return [
            'id' => (int) $fila['id'],
            'nombre' => (string) $fila['nombre'],
            'cod_barras' => (string) ($fila['cod_barras'] ?? ''),
            'id_stock' => isset($fila['id_stock']) ? (int) $fila['id_stock'] : null,
            'factor_conversion' => (float) $fila['factor_conversion'],
            'factor_conversion_decimal' => (string) $fila['factor_conversion'],
            'ganancia' => (float) $fila['ganancia'],
            'precio_final' => (float) $fila['precio_final'],
            'activo' => (int) $fila['activo'],
            'creado_en' => isset($fila['creado_en']) ? (string) $fila['creado_en'] : null,
            'stock_nombre' => (string) ($fila['stock_nombre'] ?? ''),
            'stock_unidad' => (string) ($fila['stock_unidad'] ?? ''),
            'stock_tipo_stock' => (string) ($fila['stock_tipo_stock'] ?? ''),
            'stock_cantidad' => (float) ($fila['stock_cantidad'] ?? 0),
            'stock_minimo' => (float) ($fila['stock_minimo'] ?? 0),
            'stock_maximo' => (float) ($fila['stock_maximo'] ?? 0),
            'stock_precio_costo' => (float) ($fila['stock_precio_costo'] ?? 0),
            'stock_precio_costo_decimal' => (string) ($fila['stock_precio_costo'] ?? '0'),
            'stock_moneda_costo' => (string) ($fila['stock_moneda_costo'] ?? ''),
            'stock_costo_origen' => (float) ($fila['stock_costo_origen'] ?? 0),
            'stock_costo_origen_decimal' => (string) ($fila['stock_costo_origen'] ?? '0'),
            'porcentaje_lista' => $porcentaje,
            'precio_lista' => $precio,
        ];
    }

    private function mapearProductoFormulario(array $fila): array
    {
        $producto = $this->mapearProductoVista($fila, 0);
        $producto['id_asociado'] = null;
        $producto['usa_stock_general'] = $this->usaStockGeneral($fila) ? 1 : 0;

        return $producto;
    }

    private function usaStockGeneral(array $fila): bool
    {
        $usaStockGeneral = false;
        $idStock = (int) ($fila['id_stock'] ?? 0);
        $tipoStock = (string) ($fila['stock_tipo_stock'] ?? '');
        $nombreProducto = strtolower(trim((string) ($fila['nombre'] ?? '')));
        $nombreStock = strtolower(trim((string) ($fila['stock_nombre'] ?? '')));
        $nombreProducto = preg_replace('/\s+/', ' ', $nombreProducto) ?? $nombreProducto;
        $nombreStock = preg_replace('/\s+/', ' ', $nombreStock) ?? $nombreStock;

        if ($idStock > 0 && $tipoStock === 'general') {
            $usaStockGeneral = true;
        } elseif ($idStock > 0 && $tipoStock !== 'propio') {
            $usaStockGeneral = (int) ($fila['productos_asociados_stock'] ?? 0) > 1 || ($nombreStock !== '' && $nombreProducto !== '' && $nombreStock !== $nombreProducto);
        }

        return $usaStockGeneral;
    }

}
