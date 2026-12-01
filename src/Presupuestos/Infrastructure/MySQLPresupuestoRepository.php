<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Infrastructure;

use Ventas\Core\Domain\Servicios\Busqueda;
use PDO;
use RuntimeException;
use Throwable;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Domain\Entidades\DetallePresupuesto;
use Ventas\Presupuestos\Domain\Entidades\Presupuesto;
use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class MySQLPresupuestoRepository implements PresupuestoRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly CalculadoraImportesVenta $calculadoraImportes
    ) {}

    public function crear(int $idCliente, int $idUsuario, array $items, array $condiciones): array
    {
        $resultado = ['ok' => false, 'id_presupuesto' => 0, 'error' => ''];

        try {
            $contexto = $condiciones['contexto_monetario'] ?? null;

            if (! $contexto instanceof ContextoMonetario) {
                throw new RuntimeException('No se recibió un contexto monetario válido para el presupuesto.');
            }

            $this->pdo->beginTransaction();
            $this->validarContextoVigente($contexto);
            $idCliente = $idCliente > 0 ? $idCliente : 1;
            $idUsuario = $this->asegurarUsuario($idUsuario);
            $total = $this->calculadoraImportes->totalCarrito($items, $contexto->decimales());
            $idFormaPago = $this->obtenerIdFormaPago((string) ($condiciones['medio_pago'] ?? ''));
            $datosMonetarios = $contexto->aDatosPersistencia();
            $cabecera = $this->pdo->prepare(
                "INSERT INTO presupuestos
                    (fecha, id_cliente, id_usuario, id_lista_precio, plan_pago, id_forma_pago, total, estado,
                     moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                     moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo)
                 VALUES (NOW(), ?, ?, ?, ?, ?, ?, 'ABIERTO', ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $cabecera->execute([
                $idCliente,
                $idUsuario,
                (int) ($condiciones['id_lista_precio'] ?? 0) > 0 ? (int) $condiciones['id_lista_precio'] : null,
                (string) ($condiciones['plan_pago'] ?? 'CONTADO'),
                $idFormaPago > 0 ? $idFormaPago : null,
                $total,
                $datosMonetarios['moneda_id'],
                $datosMonetarios['moneda_codigo'],
                $datosMonetarios['moneda_nombre'],
                $datosMonetarios['moneda_simbolo'],
                $datosMonetarios['moneda_decimales'],
                $datosMonetarios['moneda_separador_decimal'],
                $datosMonetarios['moneda_separador_miles'],
                $datosMonetarios['moneda_posicion_simbolo'],
            ]);
            $idPresupuesto = (int) $this->pdo->lastInsertId();
            $detalle = $this->pdo->prepare(
                'INSERT INTO detalle_presupuesto
                    (id_presupuesto, id_producto, producto_nombre, cantidad, precio_unit, descuento, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ok = $idPresupuesto > 0;

            foreach ($items as $item) {
                $cantidad = $this->calculadoraImportes->normalizarImporte((string) ($item['cantidad'] ?? '0'));
                $precio = $this->calculadoraImportes->normalizarImporte((string) ($item['precio_unit'] ?? '0'));
                $descuento = $this->descuentoNormalizado((string) ($item['descuento'] ?? '0'));
                $subtotal = $this->calculadoraImportes->subtotal(
                    $cantidad,
                    $precio,
                    $descuento,
                    $contexto->decimales()
                );
                $insertado = $detalle->execute([
                    $idPresupuesto,
                    (int) ($item['id_producto'] ?? 0),
                    (string) ($item['nombre'] ?? ''),
                    $cantidad,
                    $precio,
                    $descuento,
                    $subtotal,
                ]);
                $ok = $ok && $insertado;
            }

            if ($ok) {
                $this->pdo->commit();
                $resultado = ['ok' => true, 'id_presupuesto' => $idPresupuesto, 'error' => ''];
            } elseif ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
                $resultado['error'] = 'No se pudo guardar el detalle del presupuesto.';
            }
        } catch (Throwable $throwable) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $resultado['error'] = 'No se pudo guardar el presupuesto: '.$throwable->getMessage();
        }

        return $resultado;
    }

    public function buscarPorId(int $id): ?Presupuesto
    {
        $presupuesto = null;
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.fecha, p.total, c.nombre AS cliente_nombre, u.usuario AS usuario_nombre,
                    p.moneda_id, p.moneda_codigo, p.moneda_nombre, p.moneda_simbolo, p.moneda_decimales,
                    p.moneda_separador_decimal, p.moneda_separador_miles, p.moneda_posicion_simbolo
             FROM presupuestos p
             INNER JOIN clientes c ON c.id = p.id_cliente
             INNER JOIN usuarios u ON u.id = p.id_usuario
             WHERE p.id = ?
             LIMIT 1'
        );
        $statement->execute([$id]);
        $fila = $statement->fetch();

        if (is_array($fila)) {
            $presupuesto = new Presupuesto(
                (int) $fila['id'],
                (string) $fila['fecha'],
                (string) $fila['total'],
                (string) $fila['cliente_nombre'],
                (string) $fila['usuario_nombre'],
                ContextoMonetario::desdeDatosPersistidos($fila)
            );
        }

        return $presupuesto;
    }

    public function listarParaVista(string $buscar = '', string $orden = 'id', string $direccion = 'desc'): array
    {
        $parametros = [];
        $where = '';
        $buscarLimpio = trim($buscar);
        $ordenColumna = $this->columnaOrdenListado($orden);
        $direccionSql = strtolower($direccion) === 'asc' ? 'ASC' : 'DESC';

        if ($buscarLimpio !== '') {
            $where = 'WHERE (
                CAST(p.id AS CHAR) LIKE ? OR CONCAT(\' \', c.nombre) LIKE ? OR EXISTS (
                    SELECT 1 FROM detalle_presupuesto dp_busqueda
                    WHERE dp_busqueda.id_presupuesto = p.id AND CONCAT(\' \', dp_busqueda.producto_nombre) LIKE ?
                )
            )';
            $coincidencia = Busqueda::patronSql($buscarLimpio);
            $parametros = [$buscarLimpio.'%', $coincidencia, $coincidencia];
        }

        $statement = $this->pdo->prepare(
            "SELECT p.id, p.fecha, p.total, c.nombre AS cliente,
                    p.moneda_id, p.moneda_codigo, p.moneda_nombre, p.moneda_simbolo, p.moneda_decimales,
                    p.moneda_separador_decimal, p.moneda_separador_miles, p.moneda_posicion_simbolo,
                    COALESCE((SELECT SUM(dp.cantidad * dp.precio_unit)
                        FROM detalle_presupuesto dp WHERE dp.id_presupuesto = p.id), 0) AS subtotal,
                    COALESCE((SELECT SUM(GREATEST((dp.cantidad * dp.precio_unit) - dp.subtotal, 0))
                        FROM detalle_presupuesto dp WHERE dp.id_presupuesto = p.id), 0) AS descuento
             FROM presupuestos p
             INNER JOIN clientes c ON c.id = p.id_cliente
             {$where}
             ORDER BY {$ordenColumna} {$direccionSql}, p.id DESC"
        );
        $statement->execute($parametros);
        $filas = $statement->fetchAll();
        $presupuestos = is_array($filas) ? $filas : [];

        return $presupuestos;
    }

    public function obtenerDetalle(int $idPresupuesto): array
    {
        $detalles = [];
        $statement = $this->pdo->prepare(
            'SELECT id, id_presupuesto, id_producto, producto_nombre, cantidad, precio_unit, descuento, subtotal
             FROM detalle_presupuesto
             WHERE id_presupuesto = ?
             ORDER BY id ASC'
        );
        $statement->execute([$idPresupuesto]);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $detalles[] = new DetallePresupuesto(
                (int) $fila['id'],
                (int) $fila['id_presupuesto'],
                (int) $fila['id_producto'],
                (string) $fila['producto_nombre'],
                (string) $fila['cantidad'],
                (string) $fila['precio_unit'],
                (string) $fila['descuento'],
                (string) $fila['subtotal']
            );
        }

        return $detalles;
    }

    public function obtenerComprobante(int $idPresupuesto): ?array
    {
        $comprobante = null;
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.fecha, p.total, p.estado, p.plan_pago,
                    p.moneda_id, p.moneda_codigo, p.moneda_nombre, p.moneda_simbolo, p.moneda_decimales,
                    p.moneda_separador_decimal, p.moneda_separador_miles, p.moneda_posicion_simbolo,
                    c.nombre AS cliente_nombre, u.usuario AS usuario_nombre,
                    lp.nombre AS lista_precio_nombre, fp.nombre AS forma_pago_nombre
             FROM presupuestos p
             INNER JOIN clientes c ON c.id = p.id_cliente
             INNER JOIN usuarios u ON u.id = p.id_usuario
             LEFT JOIN listas_precios lp ON lp.id = p.id_lista_precio
             LEFT JOIN formas_pago fp ON fp.id = p.id_forma_pago
             WHERE p.id = ?
             LIMIT 1'
        );
        $statement->execute([$idPresupuesto]);
        $presupuesto = $statement->fetch();

        if (is_array($presupuesto)) {
            $statementDetalle = $this->pdo->prepare(
                'SELECT id, id_presupuesto, id_producto, producto_nombre, cantidad, precio_unit, descuento, subtotal
                 FROM detalle_presupuesto
                 WHERE id_presupuesto = ?
                 ORDER BY id ASC'
            );
            $statementDetalle->execute([$idPresupuesto]);
            $items = $statementDetalle->fetchAll();
            $comprobante = [
                'presupuesto' => $presupuesto,
                'items' => is_array($items) ? $items : [],
            ];
        }

        return $comprobante;
    }

    private function validarContextoVigente(ContextoMonetario $contexto): void
    {
        $statement = $this->pdo->query(
            'SELECT id, codigo FROM monedas WHERE es_base = 1 AND activa = 1 LIMIT 1 FOR UPDATE'
        );
        $fila = $statement !== false ? $statement->fetch() : false;
        $coincide = is_array($fila)
            && (int) ($fila['id'] ?? 0) === (int) $contexto->monedaId()
            && (string) ($fila['codigo'] ?? '') === $contexto->codigo();

        if (! $coincide) {
            throw new RuntimeException('La moneda principal cambió durante la operación. Actualice el presupuesto antes de guardarlo para recalcular los importes correctamente.');
        }
    }

    private function descuentoNormalizado(string $descuento): string
    {
        $resultado = $this->calculadoraImportes->normalizarPorcentaje($descuento);

        if ($this->calculadoraImportes->comparar($resultado, '100') === 1) {
            $resultado = '100';
        }

        return $resultado;
    }

    private function asegurarUsuario(int $idUsuario): int
    {
        $id = $idUsuario;

        if ($id <= 0) {
            $statement = $this->pdo->query("SELECT id FROM usuarios WHERE usuario = 'sistema' LIMIT 1");
            $fila = $statement !== false ? $statement->fetch() : false;
            $id = is_array($fila) ? (int) $fila['id'] : 0;
        }

        return $id;
    }

    private function columnaOrdenListado(string $orden): string
    {
        $columnas = [
            'id' => 'p.id',
            'cliente' => 'c.nombre',
            'fecha' => 'p.fecha',
            'subtotal' => 'subtotal',
            'descuento' => 'descuento',
            'total' => 'p.total',
        ];
        $columna = $columnas[$orden] ?? $columnas['id'];

        return $columna;
    }

    private function obtenerIdFormaPago(string $codigo): int
    {
        $id = 0;

        if ($codigo !== '') {
            $statement = $this->pdo->prepare('SELECT id FROM formas_pago WHERE codigo = ? AND activo = 1 LIMIT 1');
            $statement->execute([$codigo]);
            $fila = $statement->fetch();
            $id = is_array($fila) ? (int) ($fila['id'] ?? 0) : 0;
        }

        return $id;
    }
}
