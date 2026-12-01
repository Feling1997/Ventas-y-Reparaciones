<?php

declare(strict_types=1);

namespace Ventas\Ventas\Infrastructure;

use Ventas\Core\Domain\Servicios\Busqueda;
use PDO;
use Ventas\CuentasCorrientes\Domain\Repositorios\AplicarSaldoFavorRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\CrearCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\SaldoFavorClienteRepository as CuentaCorrienteSaldoFavorClienteRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLAplicarSaldoFavorRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLSaldoFavorClienteRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Ventas\Domain\Entidades\DetalleVenta;
use Ventas\Ventas\Domain\Entidades\Venta;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class MySQLVentaRepository implements VentaRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private ?CuentaCorrienteSaldoFavorClienteRepository $saldoFavorClienteRepository = null,
        private ?CrearCuentaCorrienteVentaRepository $crearCuentaCorrienteVentaRepository = null,
        private ?AplicarSaldoFavorRepository $aplicarSaldoFavorRepository = null,
        private ?CalculadoraImportesVenta $calculadoraImportes = null
    ) {
        $this->saldoFavorClienteRepository ??= new MySQLSaldoFavorClienteRepository($this->pdo);
        $this->crearCuentaCorrienteVentaRepository ??= new MySQLCuentaCorrienteVentaRepository($this->pdo);
        $this->aplicarSaldoFavorRepository ??= new MySQLAplicarSaldoFavorRepository($this->pdo, $this->saldoFavorClienteRepository);
        $this->calculadoraImportes ??= new CalculadoraImportesVenta;
    }

    public function listar(): array
    {
        $ventas = [];
        $statement = $this->pdo->prepare(
            'SELECT v.id,
                    v.fecha,
                    v.id_cliente,
                    v.id_usuario,
                    v.total,
                    v.moneda_id,
                    v.moneda_codigo,
                    v.moneda_nombre,
                    v.moneda_simbolo,
                    v.moneda_decimales,
                    v.moneda_separador_decimal,
                    v.moneda_separador_miles,
                    v.moneda_posicion_simbolo
             FROM ventas v
             ORDER BY v.fecha DESC, v.id DESC'
        );

        $statement->execute();
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $ventas[] = new Venta(
                (int) $fila['id'],
                (string) $fila['fecha'],
                (int) $fila['id_cliente'],
                (int) $fila['id_usuario'],
                (string) $fila['total'],
                ContextoMonetario::desdeDatosPersistidos($fila)
            );
        }

        return $ventas;
    }

    public function buscarPorId(int $id): ?Venta
    {
        $venta = null;
        $statement = $this->pdo->prepare(
            'SELECT v.id,
                    v.fecha,
                    v.id_cliente,
                    v.id_usuario,
                    v.total,
                    v.moneda_id,
                    v.moneda_codigo,
                    v.moneda_nombre,
                    v.moneda_simbolo,
                    v.moneda_decimales,
                    v.moneda_separador_decimal,
                    v.moneda_separador_miles,
                    v.moneda_posicion_simbolo
             FROM ventas v
             WHERE v.id = :id
             LIMIT 1'
        );

        $statement->execute(['id' => $id]);
        $fila = $statement->fetch();

        if (is_array($fila)) {
            $venta = new Venta(
                (int) $fila['id'],
                (string) $fila['fecha'],
                (int) $fila['id_cliente'],
                (int) $fila['id_usuario'],
                (string) $fila['total'],
                ContextoMonetario::desdeDatosPersistidos($fila)
            );
        }

        return $venta;
    }

    public function obtenerDetalle(int $idVenta): array
    {
        $detalles = [];
        $statement = $this->pdo->prepare(
            'SELECT d.id,
                    d.id_venta,
                    d.id_producto,
                    d.cantidad,
                    d.precio_unit,
                    d.costo_unit,
                    d.descuento,
                    d.subtotal
             FROM detalle_venta d
             WHERE d.id_venta = :id_venta
             ORDER BY d.id ASC'
        );

        $statement->execute(['id_venta' => $idVenta]);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $detalles[] = new DetalleVenta(
                (int) $fila['id'],
                (int) $fila['id_venta'],
                (int) $fila['id_producto'],
                (float) $fila['cantidad'],
                (string) $fila['precio_unit'],
                (string) $fila['costo_unit'],
                (float) $fila['descuento'],
                (string) $fila['subtotal']
            );
        }

        return $detalles;
    }

    public function obtenerComprobante(int $idVenta): ?array
    {
        $comprobante = null;
        $statement = $this->pdo->prepare(
            'SELECT v.id,
                    v.fecha,
                    v.total,
                    v.moneda_id,
                    v.moneda_codigo,
                    v.moneda_nombre,
                    v.moneda_simbolo,
                    v.moneda_decimales,
                    v.moneda_separador_decimal,
                    v.moneda_separador_miles,
                    v.moneda_posicion_simbolo,
                    v.id_cliente,
                    v.tipo_comprobante,
                    v.plan_pago,
                    v.id_lista_precio,
                    lp.nombre AS lista_precio_nombre,
                    c.nombre AS cliente_nombre,
                    c.numero_documento AS cliente_documento,
                    c.tipo_documento,
                    c.condicion_iva,
                    c.direccion AS cliente_direccion,
                    u.usuario AS usuario_nombre,
                    fp.nombre AS forma_pago_nombre,
                    vp.tipo_tarjeta,
                    vp.cuotas_tarjeta,
                    vp.importe AS pago_importe,
                    vp.saldo_nuevo AS pago_saldo,
                    cc.importe_financiado,
                    cc.saldo_inicial,
                    cc.fecha_inicio,
                    cc.observaciones AS financiacion_observaciones,
                    cc.tipo_interes,
                    cc.porcentaje_interes,
                    cc.importe_interes,
                    cc.modalidad_vencimiento,
                    cc.intervalo_cantidad,
                    cc.intervalo_unidad,
                    cc.dia_fijo,
                    f.punto_venta,
                    f.numero_comprobante,
                    f.cae,
                    f.cae_vencimiento,
                    f.estado AS fiscal_estado,
                    f.respuesta_json
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.id_cliente
             INNER JOIN usuarios u ON u.id = v.id_usuario
             LEFT JOIN listas_precios lp ON lp.id = v.id_lista_precio
             LEFT JOIN formas_pago fp ON fp.id = v.id_forma_pago
             LEFT JOIN ventas_pagos vp ON vp.id = (
                 SELECT MIN(vp2.id) FROM ventas_pagos vp2 WHERE vp2.id_venta = v.id
             )
             LEFT JOIN cuentas_corrientes cc ON cc.id_venta = v.id
             LEFT JOIN fiscal_comprobantes f ON f.id_venta = v.id
             WHERE v.id = ?
             LIMIT 1'
        );

        $statement->execute([$idVenta]);
        $venta = $statement->fetch();

        if (is_array($venta)) {
            $venta['cuotas_financiacion'] = $this->obtenerCuotasFinanciacionComprobante($idVenta);
            $comprobante = [
                'venta' => $venta,
                'items' => $this->obtenerDetalleComprobante($idVenta),
                'pagos' => $this->obtenerHistorialPagosVenta($idVenta),
            ];
        }

        return $comprobante;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function obtenerHistorialPagosVenta(int $idVenta): array
    {
        $pagos = [];
        $statement = $this->pdo->prepare(
            "SELECT vp.id,
                    COALESCE(r.fecha, vp.fecha, vp.created_at) AS fecha,
                    COALESCE(fp.nombre, r.forma_pago, 'No registrada') AS forma_pago,
                    COALESCE(r.monto, vp.importe) AS importe,
                    vp.importe AS importe_aplicado,
                    COALESCE(r.saldo_favor_generado, 0) AS saldo_favor,
                    COALESCE(u.usuario, 'Sistema') AS usuario,
                    COALESCE(r.observacion, vp.observacion, '') AS observacion,
                    r.id AS id_recibo
             FROM ventas_pagos vp
             LEFT JOIN cuentas_corrientes_recibos r ON r.id_pago = vp.id
             LEFT JOIN formas_pago fp ON fp.id = vp.id_forma_pago
             LEFT JOIN usuarios u ON u.id = vp.id_usuario
             WHERE vp.id_venta = ?
             ORDER BY COALESCE(r.fecha, vp.fecha, vp.created_at) DESC, vp.id DESC"
        );
        $statement->execute([$idVenta]);
        $filas = $statement->fetchAll();

        if (is_array($filas)) {
            $pagos = $filas;
        }

        return $pagos;
    }

    public function listarPeriodo(string $fechaDesde, string $fechaHasta, string $ordenCampo, string $ordenDireccion): array
    {
        $ventas = [];
        $condiciones = [];
        $parametros = [];
        $fechaDesde = trim($fechaDesde);
        $fechaHasta = trim($fechaHasta);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde) === 1) {
            $partesDesde = array_map('intval', explode('-', $fechaDesde));
            if (checkdate($partesDesde[1], $partesDesde[2], $partesDesde[0])) {
                $condiciones[] = 'DATE(v.fecha) >= ?';
                $parametros[] = $fechaDesde;
            }
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta) === 1) {
            $partesHasta = array_map('intval', explode('-', $fechaHasta));
            if (checkdate($partesHasta[1], $partesHasta[2], $partesHasta[0])) {
                $condiciones[] = 'DATE(v.fecha) <= ?';
                $parametros[] = $fechaHasta;
            }
        }
        $where = count($condiciones) > 0 ? ' WHERE '.implode(' AND ', $condiciones) : '';
        $sql = 'SELECT v.id,
                       v.fecha,
                       v.total,
                       v.moneda_id,
                       v.moneda_codigo,
                       v.moneda_nombre,
                       v.moneda_simbolo,
                       v.moneda_decimales,
                       v.moneda_separador_decimal,
                       v.moneda_separador_miles,
                       v.moneda_posicion_simbolo,
                       c.nombre AS cliente_nombre,
                       u.usuario AS usuario_nombre
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.id_cliente
                INNER JOIN usuarios u ON u.id = v.id_usuario'
            .$where
            .' ORDER BY '.$this->ordenVentasSql($ordenCampo, $ordenDireccion).', v.id DESC';
        $statement = $this->pdo->prepare($sql);

        $statement->execute($parametros);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $ventas[] = $fila;
        }

        return $ventas;
    }

    public function consultar(array $filtros, int $limite, int $offset): array
    {
        [$where, $parametros] = $this->condicionesConsulta($filtros);
        $statementTotal = $this->pdo->prepare(
            'SELECT COUNT(*) AS total
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.id_cliente
             LEFT JOIN formas_pago fp ON fp.id = v.id_forma_pago'
            .$where
        );
        $statementTotal->execute($parametros);
        $filaTotal = $statementTotal->fetch();
        $total = is_array($filaTotal) ? (int) ($filaTotal['total'] ?? 0) : 0;
        $limite = max(1, min(100, $limite));
        $offset = max(0, $offset);
        $orden = $this->ordenVentasSql(
            (string) ($filtros['sort'] ?? 'fecha'),
            (string) ($filtros['direction'] ?? 'desc')
        );
        $statement = $this->pdo->prepare(
            'SELECT v.id,
                    v.fecha,
                    v.tipo_comprobante,
                    v.plan_pago,
                    v.total,
                    v.moneda_id,
                    v.moneda_codigo,
                    v.moneda_nombre,
                    v.moneda_simbolo,
                    v.moneda_decimales,
                    v.moneda_separador_decimal,
                    v.moneda_separador_miles,
                    v.moneda_posicion_simbolo,
                    c.nombre AS cliente_nombre,
                    c.numero_documento AS cliente_documento,
                    COALESCE(fp.nombre, \'\') AS forma_pago_nombre,
                    \'REGISTRADA\' AS estado
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.id_cliente
            LEFT JOIN formas_pago fp ON fp.id = v.id_forma_pago'
            .$where
            .' ORDER BY '.$orden.', v.id DESC LIMIT '.$limite.' OFFSET '.$offset
        );
        $statement->execute($parametros);
        $filas = $statement->fetchAll();
        $resultado = [
            'items' => is_array($filas) ? $filas : [],
            'total' => $total,
        ];

        return $resultado;
    }

    public function obtenerGananciasPorIds(array $ids): array
    {
        $resultado = ['ganancia' => 0.0];
        $idsNormalizados = $this->normalizarIds($ids);

        if (count($idsNormalizados) > 0) {
            $placeholders = $this->placeholders($idsNormalizados);
            $statement = $this->pdo->prepare(
                'SELECT COALESCE(SUM(
                    d.subtotal - (COALESCE(NULLIF(d.costo_unit, 0), COALESCE(s.precio_costo, 0) * p.factor_conversion, 0) * d.cantidad)
                 ), 0) AS ganancia
                 FROM detalle_venta d
                 INNER JOIN productos p ON p.id = d.id_producto
                 LEFT JOIN stock s ON s.id = p.id_stock
                 WHERE d.id_venta IN ('.$placeholders.')'
            );
            $statement->execute($idsNormalizados);
            $fila = $statement->fetch();
            $resultado['ganancia'] = (float) ($fila['ganancia'] ?? 0);
        }

        return $resultado;
    }

    public function obtenerEstadosFiscales(array $ids): array
    {
        $estados = [];
        $idsNormalizados = $this->normalizarIds($ids);

        if (count($idsNormalizados) > 0) {
            $placeholders = $this->placeholders($idsNormalizados);
            $statement = $this->pdo->prepare(
                'SELECT id_venta, estado, cae, numero_comprobante, ultimo_error
                 FROM fiscal_comprobantes
                 WHERE id_venta IN ('.$placeholders.')'
            );
            $statement->execute($idsNormalizados);
            $filas = $statement->fetchAll();

            foreach ($filas as $fila) {
                $estados[(int) $fila['id_venta']] = $fila;
            }
        }

        return $estados;
    }

    public function obtenerDetallesVentas(array $ids): array
    {
        $detalles = [];
        $idsNormalizados = $this->normalizarIds($ids);

        if (count($idsNormalizados) > 0) {
            $placeholders = $this->placeholders($idsNormalizados);
            $statement = $this->pdo->prepare(
                'SELECT d.id_venta,
                        d.id,
                        d.id_producto,
                        p.nombre AS producto_nombre,
                        d.cantidad,
                        d.precio_unit,
                        d.costo_unit,
                        d.descuento,
                        d.subtotal
                 FROM detalle_venta d
                 INNER JOIN productos p ON p.id = d.id_producto
                 WHERE d.id_venta IN ('.$placeholders.')
                 ORDER BY d.id_venta ASC, d.id ASC'
            );
            $statement->execute($idsNormalizados);
            $filas = $statement->fetchAll();

            foreach ($filas as $fila) {
                $idVenta = (int) ($fila['id_venta'] ?? 0);

                if (! isset($detalles[$idVenta])) {
                    $detalles[$idVenta] = [];
                }

                $detalles[$idVenta][] = $fila;
            }
        }

        return $detalles;
    }

    public function confirmarVenta(int $idCliente, int $idUsuario, array $carrito, bool $controlarStock, array $condiciones): array
    {
        $resultado = ['ok' => false, 'id_venta' => 0, 'error' => ''];

        try {
            $this->pdo->beginTransaction();

            if (count($carrito) === 0) {
                $resultado['error'] = 'El carrito esta vacio.';
            } else {
                $contexto = $condiciones['contexto_monetario'] ?? null;

                if (! $contexto instanceof ContextoMonetario || ! $this->contextoPrincipalCoincide($contexto)) {
                    throw new \RuntimeException('La moneda principal cambio durante la operacion. Actualice la venta antes de confirmar para recalcular los importes correctamente.');
                }

                $idCliente = $idCliente > 0 ? $idCliente : 1;
                $idUsuario = $this->asegurarUsuarioSistema($idUsuario);
                $totalProductos = $this->calculadoraImportes->totalCarrito($carrito, $contexto->decimales());
                $esCuentaCorriente = (string) ($condiciones['plan_pago'] ?? '') === 'CUENTA_CORRIENTE';
                $total = $esCuentaCorriente
                    ? (string) ($condiciones['financiacion']['total'] ?? $totalProductos)
                    : $totalProductos;
                $idFormaPago = $this->obtenerIdFormaPago((string) ($condiciones['medio_pago'] ?? ''));
                $statementVenta = $this->pdo->prepare(
                    'INSERT INTO ventas
                        (id_cliente, id_usuario, tipo_comprobante, plan_pago, id_forma_pago, id_lista_precio, total,
                         moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                         moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $snapshot = $contexto->aDatosPersistencia();
                $ventaCreada = $statementVenta->execute([
                    $idCliente,
                    $idUsuario,
                    (int) ($condiciones['tipo_comprobante'] ?? 97),
                    (string) ($condiciones['plan_pago'] ?? 'CONTADO'),
                    $idFormaPago > 0 ? $idFormaPago : null,
                    (int) ($condiciones['id_lista_precio'] ?? 0) > 0 ? (int) $condiciones['id_lista_precio'] : null,
                    (string) $total,
                    $snapshot['moneda_id'],
                    $snapshot['moneda_codigo'],
                    $snapshot['moneda_nombre'],
                    $snapshot['moneda_simbolo'],
                    $snapshot['moneda_decimales'],
                    $snapshot['moneda_separador_decimal'],
                    $snapshot['moneda_separador_miles'],
                    $snapshot['moneda_posicion_simbolo'],
                ]);

                if (! $ventaCreada) {
                    $resultado['error'] = 'No se pudo crear la venta.';
                } else {
                    $idVenta = (int) $this->pdo->lastInsertId();
                    $resultado = $this->insertarDetalleVenta($idVenta, $carrito, $controlarStock, $contexto);

                    if (($resultado['ok'] ?? false) === true) {
                        $this->registrarCondicionesVenta($idVenta, $idCliente, $idUsuario, $total, $idFormaPago, $condiciones);
                    }
                }
            }

            if (($resultado['ok'] ?? false) === true) {
                $this->pdo->commit();
            } elseif ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        } catch (\Throwable $throwable) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $resultado = [
                'ok' => false,
                'id_venta' => 0,
                'error' => 'Error al confirmar venta: '.$throwable->getMessage(),
            ];
        }

        return $resultado;
    }

    public function buscarClienteFactura(int $idCliente): ?array
    {
        $cliente = null;

        if ($idCliente > 0) {
            $statement = $this->pdo->prepare(
                'SELECT id, nombre, numero_documento, tipo_documento, condicion_iva, email, direccion
                 FROM clientes
                 WHERE id = ?
                 LIMIT 1'
            );
            $statement->execute([$idCliente]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $cliente = $fila;
            }
        }

        return $cliente;
    }

    /**
     * @param  array<string, mixed>  $condiciones
     */
    private function registrarCondicionesVenta(
        int $idVenta,
        int $idCliente,
        int $idUsuario,
        string $total,
        int $idFormaPago,
        array $condiciones
    ): void {
        $planPago = (string) ($condiciones['plan_pago'] ?? 'CONTADO');

        if ($planPago === 'CUENTA_CORRIENTE') {
            $financiacion = (array) ($condiciones['financiacion'] ?? []);
            $this->crearCuentaCorrienteVentaRepository->crearCuentaDesdeVenta(
                $idVenta,
                $idCliente,
                'Venta #'.$idVenta,
                (string) ($financiacion['total'] ?? $total),
                (int) count((array) ($financiacion['cuotas'] ?? [])),
                (string) ($condiciones['fecha_inicio'] ?? date('Y-m-d')),
                (array) ($financiacion['cuotas'] ?? []),
                (string) ($financiacion['capital'] ?? $total),
                (string) ($condiciones['observaciones'] ?? ''),
                (string) ($condiciones['tipo_interes'] ?? 'TOTAL'),
                (string) ($condiciones['porcentaje_interes'] ?? '0'),
                (string) ($financiacion['interes'] ?? '0'),
                (string) ($condiciones['modalidad_vencimiento'] ?? 'INTERVALO'),
                (int) ($condiciones['intervalo_cantidad'] ?? 1),
                (string) ($condiciones['intervalo_unidad'] ?? 'MESES'),
                isset($condiciones['dia_fijo']) ? (int) $condiciones['dia_fijo'] : null,
                $idUsuario
            );
            $this->copiarContextoVentaACuentaCorriente($idVenta);
        } else {
            $statement = $this->pdo->prepare(
                'INSERT INTO ventas_pagos
                    (id_venta, id_forma_pago, importe, saldo_anterior, saldo_nuevo, id_usuario, tipo_tarjeta, cuotas_tarjeta, observacion)
                 VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?)'
            );
            $statement->execute([
                $idVenta,
                $idFormaPago,
                $total,
                $total,
                $idUsuario,
                $condiciones['tipo_tarjeta'] ?? null,
                $condiciones['cuotas_tarjeta'] ?? null,
                null,
            ]);
        }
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

    private function contextoPrincipalCoincide(ContextoMonetario $contexto): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id, codigo
             FROM monedas
             WHERE es_base = 1 AND activa = 1
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute();
        $fila = $statement->fetch();
        $coincide = is_array($fila)
            && (int) ($fila['id'] ?? 0) === (int) $contexto->monedaId()
            && (string) ($fila['codigo'] ?? '') === $contexto->codigo();

        return $coincide;
    }

    private function copiarContextoVentaACuentaCorriente(int $idVenta): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE cuentas_corrientes cc
             INNER JOIN ventas v ON v.id = cc.id_venta
             SET cc.moneda_id = v.moneda_id,
                 cc.moneda_codigo = v.moneda_codigo,
                 cc.moneda_nombre = v.moneda_nombre,
                 cc.moneda_simbolo = v.moneda_simbolo,
                 cc.moneda_decimales = v.moneda_decimales,
                 cc.moneda_separador_decimal = v.moneda_separador_decimal,
                 cc.moneda_separador_miles = v.moneda_separador_miles,
                 cc.moneda_posicion_simbolo = v.moneda_posicion_simbolo
             WHERE cc.id_venta = ?'
        );
        $statement->execute([$idVenta]);
    }

    public function saldoFavorCliente(int $idCliente): string
    {
        $saldo = '0';

        if ($idCliente > 0) {
            $saldo = $this->saldoFavorClienteRepository->obtenerSaldoFavorCliente($idCliente);
        }

        return $saldo;
    }

    public function crearFiscalPendiente(int $idVenta, string $tipoOperacion, int $tipoComprobante, array $configFiscal): bool
    {
        $ok = false;

        if ($idVenta > 0) {
            $payload = $this->construirPayloadFiscal($idVenta, $tipoOperacion, $tipoComprobante, $configFiscal);
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if (is_string($json) && $payload !== []) {
                $proveedor = (string) ($configFiscal['proveedor'] ?? 'api_rest');
                $empresa = is_array($configFiscal['empresa'] ?? null) ? $configFiscal['empresa'] : [];
                $puntoVenta = (int) ($empresa['punto_venta'] ?? 1);
                $statement = $this->pdo->prepare(
                    "INSERT INTO fiscal_comprobantes
                        (id_venta, tipo_operacion, estado, proveedor, punto_venta, tipo_comprobante, payload_json)
                     VALUES (?, ?, 'PENDIENTE', ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), actualizado_en = CURRENT_TIMESTAMP"
                );
                $statement->execute([$idVenta, $tipoOperacion, $proveedor, $puntoVenta, $tipoComprobante, $json]);
                $idComprobante = $this->obtenerIdComprobantePorVenta($idVenta);

                if ($idComprobante > 0) {
                    $statementCola = $this->pdo->prepare(
                        "INSERT INTO fiscal_cola (id_comprobante, estado)
                         SELECT ?, 'PENDIENTE'
                         WHERE NOT EXISTS (
                             SELECT 1 FROM fiscal_cola
                             WHERE id_comprobante = ? AND estado IN ('PENDIENTE','EN_PROCESO')
                         )"
                    );
                    $statementCola->execute([$idComprobante, $idComprobante]);
                    $ok = true;
                }
            }
        }

        return $ok;
    }

    public function crearCuentaCorriente(
        int $idCliente,
        string $concepto,
        float $total,
        int $cuotas,
        string $primerVencimiento,
        ?int $idVenta,
        array $vencimientos
    ): bool {
        $ok = false;

        if ($idCliente > 0 && $total > 0 && $cuotas > 0) {
            try {
                $cuotasNormalizadas = [];

                for ($numero = 1; $numero <= $cuotas; $numero++) {
                    $cuotasNormalizadas[] = [
                        'numero' => $numero,
                        'monto' => round($total / $cuotas, 2),
                        'vencimiento' => (string) ($vencimientos[$numero - 1] ?? $primerVencimiento),
                    ];
                }

                $this->crearCuentaCorrienteVentaRepository->crearCuentaDesdeVenta(
                    (int) ($idVenta ?? 0),
                    $idCliente,
                    $concepto,
                    (string) $total,
                    $cuotas,
                    $primerVencimiento,
                    $cuotasNormalizadas,
                    (string) $total,
                    '',
                    'TOTAL',
                    '0',
                    '0',
                    'INTERVALO',
                    1,
                    'MESES',
                    null,
                    0
                );
                $ok = true;
            } catch (\Throwable) {
                $ok = false;
            }
        }

        return $ok;
    }

    public function aplicarSaldoFavor(int $idCliente, int $idVenta, string $monto): bool
    {
        $ok = false;

        if ($idCliente > 0 && $idVenta > 0 && $this->calculadoraImportes->comparar($monto, '0') === 1) {
            try {
                $this->aplicarSaldoFavorRepository->aplicarSaldoFavorVenta($idCliente, $idVenta, $monto);
                $ok = true;
            } catch (\Throwable) {
                $ok = false;
            }
        }

        return $ok;
    }

    public function inicializarEsquema(): bool
    {
        $ok = false;

        try {
            $statement = $this->pdo->prepare('SHOW COLUMNS FROM detalle_venta LIKE ?');
            $statement->execute(['costo_unit']);
            $existe = (bool) $statement->fetch();

            if (! $existe) {
                $this->pdo->exec('ALTER TABLE detalle_venta ADD COLUMN costo_unit DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER precio_unit');
            }

            $ok = true;
        } catch (\Throwable) {
            $ok = false;
        }

        return $ok;
    }

    private function obtenerDetalleComprobante(int $idVenta): array
    {
        $items = [];
        $statement = $this->pdo->prepare(
            'SELECT d.id,
                    d.id_producto,
                    p.nombre AS producto_nombre,
                    d.cantidad,
                    d.precio_unit,
                    d.costo_unit,
                    d.descuento,
                    d.subtotal
             FROM detalle_venta d
             INNER JOIN productos p ON p.id = d.id_producto
             WHERE d.id_venta = ?
             ORDER BY d.id ASC'
        );

        $statement->execute([$idVenta]);
        $filas = $statement->fetchAll();

        foreach ($filas as $fila) {
            $items[] = $fila;
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function obtenerCuotasFinanciacionComprobante(int $idVenta): array
    {
        $statement = $this->pdo->prepare(
            'SELECT q.numero, q.vencimiento, q.monto, q.saldo_pendiente, q.estado
             FROM cuentas_corrientes_cuotas q
             INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
             WHERE cc.id_venta = ?
             ORDER BY q.numero ASC'
        );
        $statement->execute([$idVenta]);
        $filas = $statement->fetchAll();
        $cuotas = is_array($filas) ? $filas : [];

        return $cuotas;
    }

    private function insertarDetalleVenta(
        int $idVenta,
        array $carrito,
        bool $controlarStock,
        ContextoMonetario $contexto
    ): array
    {
        $resultado = ['ok' => true, 'id_venta' => $idVenta, 'error' => ''];
        $statementProducto = $this->pdo->prepare(
            'SELECT p.id, p.nombre, p.precio_final, p.id_stock, p.id_asociado, p.factor_conversion, p.activo,
                    COALESCE(s.precio_costo, 0) AS precio_costo_stock
             FROM productos p
             LEFT JOIN stock s ON s.id = p.id_stock
             WHERE p.id = ?
             LIMIT 1'
        );
        $statementStock = $this->pdo->prepare('SELECT id, cantidad FROM stock WHERE id = ? LIMIT 1 FOR UPDATE');
        $statementDescuento = $this->pdo->prepare('UPDATE stock SET cantidad = cantidad - ? WHERE id = ?');
        $statementDetalle = $this->pdo->prepare(
            'INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unit, costo_unit, descuento, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($carrito as $item) {
            if (($resultado['ok'] ?? false) === true) {
                $idProducto = (int) ($item['id_producto'] ?? 0);
                $cantidad = (float) ($item['cantidad'] ?? 0);
                $precioUnitario = (string) ($item['precio_unit'] ?? '0');
                $descuento = (string) ($item['descuento'] ?? '0');

                if ($idProducto <= 0 || $cantidad <= 0) {
                    $resultado = ['ok' => false, 'id_venta' => 0, 'error' => 'Item invalido en carrito.'];
                } else {
                    $statementProducto->execute([$idProducto]);
                    $producto = $statementProducto->fetch();

                    if (! is_array($producto) || (int) ($producto['activo'] ?? 0) !== 1) {
                        $resultado = ['ok' => false, 'id_venta' => 0, 'error' => 'Producto no disponible.'];
                    } else {
                        $factor = $this->normalizarMinimoCero((float) ($producto['factor_conversion'] ?? 0));
                        $idStockConsumo = $this->obtenerIdStockConsumo($producto);

                        if ($idStockConsumo !== null) {
                            $resultado = $this->descontarStock($resultado, $statementStock, $statementDescuento, $idStockConsumo, $cantidad, $factor, $controlarStock, $idProducto);
                        }

                        if (($resultado['ok'] ?? false) === true) {
                            $subtotal = $this->calculadoraImportes->subtotal(
                                (string) $cantidad,
                                $precioUnitario,
                                $descuento,
                                $contexto->decimales()
                            );
                            $costoUnitario = $this->calculadoraImportes->multiplicar(
                                (string) ($producto['precio_costo_stock'] ?? '0'),
                                (string) $factor,
                                $contexto->decimales()
                            );
                            $okDetalle = $statementDetalle->execute([$idVenta, $idProducto, $cantidad, $precioUnitario, $costoUnitario, $descuento, $subtotal]);

                            if (! $okDetalle) {
                                $resultado = ['ok' => false, 'id_venta' => 0, 'error' => 'No se pudo insertar detalle.'];
                            }
                        }
                    }
                }
            }
        }

        return $resultado;
    }

    private function descontarStock(
        array $resultado,
        \PDOStatement $statementStock,
        \PDOStatement $statementDescuento,
        int $idStockConsumo,
        float $cantidad,
        float $factor,
        bool $controlarStock,
        int $idProducto
    ): array {
        $statementStock->execute([$idStockConsumo]);
        $stock = $statementStock->fetch();

        if (! is_array($stock)) {
            $resultado = ['ok' => false, 'id_venta' => 0, 'error' => 'Stock no encontrado para el producto.'];
        } else {
            $cantidadStockActual = (float) ($stock['cantidad'] ?? 0);
            $consumo = $this->calcularConsumoStock($cantidad, $factor);

            if ($controlarStock && $consumo > $cantidadStockActual + 0.0000001) {
                $resultado = ['ok' => false, 'id_venta' => 0, 'error' => 'Stock insuficiente para el producto ID '.$idProducto.'.'];
            } else {
                $okDescuento = $statementDescuento->execute([$consumo, $idStockConsumo]);

                if (! $okDescuento) {
                    $resultado = ['ok' => false, 'id_venta' => 0, 'error' => 'No se pudo descontar stock.'];
                }
            }
        }

        return $resultado;
    }

    private function asegurarUsuarioSistema(int $idUsuario): int
    {
        $id = $idUsuario;

        if ($id <= 0) {
            $statement = $this->pdo->prepare("SELECT id FROM usuarios WHERE usuario = 'sistema' LIMIT 1");
            $statement->execute();
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $id = (int) $fila['id'];
            } else {
                $insert = $this->pdo->prepare("INSERT INTO usuarios (usuario, clave, rol, activo, permisos) VALUES ('sistema', '', 'ADMIN', 1, ?)");
                $insert->execute(['[]']);
                $id = (int) $this->pdo->lastInsertId();
            }
        }

        return $id;
    }

    private function calcularConsumoStock(float $cantidadProducto, float $factorConversion): float
    {
        $cantidad = $this->normalizarMinimoCero($cantidadProducto);
        $factor = $this->normalizarMinimoCero($factorConversion);
        $consumo = $cantidad * $factor;

        return $consumo;
    }

    private function obtenerIdStockConsumo(array $producto): ?int
    {
        $id = null;
        $idStock = $producto['id_stock'] ?? null;
        $idAsociado = $producto['id_asociado'] ?? null;

        if ($idStock !== null && (int) $idStock > 0) {
            $id = (int) $idStock;
        }

        if ($id === null && $idAsociado !== null && (int) $idAsociado > 0) {
            $id = (int) $idAsociado;
        }

        return $id;
    }

    private function construirPayloadFiscal(int $idVenta, string $tipoOperacion, int $tipoComprobante, array $configFiscal): array
    {
        $payload = [];
        $statement = $this->pdo->prepare(
            'SELECT v.id, v.fecha, v.total, c.nombre AS cliente_nombre, c.numero_documento AS cliente_documento,
                    c.tipo_documento, c.condicion_iva, c.email
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.id_cliente
             WHERE v.id = ?
             LIMIT 1'
        );
        $statement->execute([$idVenta]);
        $venta = $statement->fetch();

        if (is_array($venta)) {
            $comprobante = is_array($configFiscal['comprobante_defecto'] ?? null) ? $configFiscal['comprobante_defecto'] : [];
            $comprobante['tipo'] = $tipoComprobante;
            $payload = [
                'tipo_operacion' => $tipoOperacion,
                'venta' => [
                    'id' => (int) $venta['id'],
                    'fecha' => (string) $venta['fecha'],
                    'total' => (string) $venta['total'],
                ],
                'emisor' => $configFiscal['empresa'] ?? [],
                'comprobante' => $comprobante,
                'receptor' => [
                    'nombre' => (string) $venta['cliente_nombre'],
                    'documento' => (string) ($venta['cliente_documento'] ?? ''),
                    'tipo_documento' => (string) ($venta['tipo_documento'] ?? 'DNI'),
                    'condicion_iva' => (string) ($venta['condicion_iva'] ?? ''),
                    'email' => (string) ($venta['email'] ?? ''),
                ],
                'items' => $this->itemsPayloadFiscal($idVenta),
            ];
        }

        return $payload;
    }

    private function itemsPayloadFiscal(int $idVenta): array
    {
        $items = [];
        $detalles = $this->obtenerDetalleComprobante($idVenta);

        foreach ($detalles as $detalle) {
            $items[] = [
                'producto' => (string) $detalle['producto_nombre'],
                'cantidad' => (float) $detalle['cantidad'],
                'precio_unitario' => (string) $detalle['precio_unit'],
                'descuento' => (float) $detalle['descuento'],
                'subtotal' => (string) $detalle['subtotal'],
            ];
        }

        return $items;
    }

    private function obtenerIdComprobantePorVenta(int $idVenta): int
    {
        $id = 0;
        $statement = $this->pdo->prepare('SELECT id FROM fiscal_comprobantes WHERE id_venta = ? LIMIT 1');
        $statement->execute([$idVenta]);
        $fila = $statement->fetch();

        if (is_array($fila)) {
            $id = (int) $fila['id'];
        }

        return $id;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function condicionesConsulta(array $filtros): array
    {
        $condiciones = [];
        $parametros = [];
        $busqueda = trim((string) ($filtros['q'] ?? ''));
        $fechaDesde = trim((string) ($filtros['fecha_desde'] ?? ''));
        $fechaHasta = trim((string) ($filtros['fecha_hasta'] ?? ''));
        $tipoComprobante = (int) ($filtros['tipo_comprobante'] ?? 0);

        if ($busqueda !== '') {
            $valor = Busqueda::patronSql($busqueda);
            $condiciones[] = "(CAST(v.id AS CHAR) LIKE ? OR CONCAT(' ', c.nombre) LIKE ? OR c.numero_documento LIKE ? OR CONCAT(' ', REPLACE(v.plan_pago, '_', ' ')) LIKE ? OR CONCAT(' ', COALESCE(fp.nombre, '')) LIKE ?)";
            array_push($parametros, $busqueda.'%', $valor, $busqueda.'%', $valor, $valor);
        }

        if ($fechaDesde !== '') {
            $condiciones[] = 'DATE(v.fecha) >= ?';
            $parametros[] = $fechaDesde;
        }

        if ($fechaHasta !== '') {
            $condiciones[] = 'DATE(v.fecha) <= ?';
            $parametros[] = $fechaHasta;
        }

        if ($tipoComprobante > 0) {
            $condiciones[] = 'v.tipo_comprobante = ?';
            $parametros[] = $tipoComprobante;
        }

        $where = count($condiciones) > 0 ? ' WHERE '.implode(' AND ', $condiciones) : '';
        $resultado = [$where, $parametros];

        return $resultado;
    }

    private function ordenVentasSql(string $campo, string $direccion): string
    {
        $direccionNormalizada = strtoupper($direccion) === 'ASC' ? 'ASC' : 'DESC';
        $columnas = [
            'id' => 'v.id',
            'fecha' => 'v.fecha',
            'comprobante' => 'v.tipo_comprobante',
            'cliente' => 'c.nombre',
            'nombre' => 'c.nombre',
            'plan' => 'v.plan_pago',
            'forma_pago' => "COALESCE(NULLIF(fp.nombre, ''), 'No aplica')",
            'precio' => 'v.total',
            'total' => 'v.total',
        ];
        $columna = $columnas[$campo] ?? $columnas['fecha'];
        $orden = $columna.' '.$direccionNormalizada;

        return $orden;
    }

    private function normalizarIds(array $ids): array
    {
        $normalizados = [];

        foreach ($ids as $id) {
            $idNormalizado = (int) $id;

            if ($idNormalizado > 0 && ! in_array($idNormalizado, $normalizados, true)) {
                $normalizados[] = $idNormalizado;
            }
        }

        return $normalizados;
    }

    private function placeholders(array $valores): string
    {
        $placeholders = implode(', ', array_fill(0, count($valores), '?'));

        return $placeholders;
    }

    private function normalizarDescuento(float $descuento): float
    {
        $normalizado = $this->normalizarMinimoCero($descuento);

        if ($normalizado > 100) {
            $normalizado = 100;
        }

        return $normalizado;
    }

    private function normalizarMinimoCero(float $valor): float
    {
        $normalizado = $valor;

        if ($normalizado < 0) {
            $normalizado = 0;
        }

        return $normalizado;
    }
}
