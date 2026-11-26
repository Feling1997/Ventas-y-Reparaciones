<?php

declare(strict_types=1);

namespace Ventas\ListasPrecios\Infrastructure;

use InvalidArgumentException;
use PDO;
use Throwable;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;
use Ventas\ListasPrecios\Domain\Repositorios\ListaPrecioRepository;

final class MySQLListaPrecioRepository implements ListaPrecioRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listar(bool $soloActivas = true, string $ordenSql = 'nombre ASC'): array
    {
        $listasPrecios = [];
        $ordenPermitido = $this->normalizarOrden($ordenSql);
        $statement = $this->pdo->prepare(
            'SELECT id, nombre, activo, creado_en
             FROM listas_precios'
             . ($soloActivas ? ' WHERE activo = 1' : '')
             . ' ORDER BY ' . $ordenPermitido . ', id ASC'
        );

        $statement->execute();
        $filas = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($filas as $fila) {
            $listasPrecios[] = new ListaPrecio(
                isset($fila['id']) ? (int) $fila['id'] : null,
                (string) ($fila['nombre'] ?? ''),
                ((int) ($fila['activo'] ?? 0)) === 1,
                isset($fila['creado_en']) ? (string) $fila['creado_en'] : null
            );
        }

        return $listasPrecios;
    }

    public function buscarPorId(int $id): ?ListaPrecio
    {
        $listaPrecio = null;

        if ($id > 0) {
            $statement = $this->pdo->prepare(
                'SELECT id, nombre, activo, creado_en
                 FROM listas_precios
                 WHERE id = :id
                 LIMIT 1'
            );

            $statement->execute(['id' => $id]);
            $fila = $statement->fetch(PDO::FETCH_ASSOC);

            if (is_array($fila)) {
                $listaPrecio = new ListaPrecio(
                    isset($fila['id']) ? (int) $fila['id'] : null,
                    (string) ($fila['nombre'] ?? ''),
                    ((int) ($fila['activo'] ?? 0)) === 1,
                    isset($fila['creado_en']) ? (string) $fila['creado_en'] : null
                );
            }
        }

        return $listaPrecio;
    }

    public function idPredeterminada(): int
    {
        $id = 1;
        $listas = $this->listar();
        $idPublico = 0;
        $idNoCosto = 0;
        $idPrimera = 0;

        foreach ($listas as $lista) {
            $nombre = strtolower(trim($lista->nombre()));

            if ($idPrimera === 0 && $lista->id() !== null) {
                $idPrimera = $lista->id();
            }

            if ($idPublico === 0 && ($nombre === 'publico' || $nombre === 'pÃºblico')) {
                $idPublico = (int) $lista->id();
            }

            if ($idNoCosto === 0 && $nombre !== 'costo') {
                $idNoCosto = (int) $lista->id();
            }
        }

        if ($idPublico > 0) {
            $id = $idPublico;
        } elseif ($idNoCosto > 0) {
            $id = $idNoCosto;
        } elseif ($idPrimera > 0) {
            $id = $idPrimera;
        }

        return $id;
    }

    public function esListaBase(int $id): bool
    {
        $resultado = false;
        $lista = $this->buscarPorId($id);

        if ($lista !== null) {
            $resultado = $this->esNombreCosto($lista->nombre());
        }

        return $resultado;
    }

    public function crear(string $nombre, int $activo): bool
    {
        $statement = $this->pdo->prepare('INSERT INTO listas_precios (nombre, activo) VALUES (?, ?)');
        $resultado = $statement->execute([$nombre, $activo]);

        return $resultado;
    }

    public function actualizar(int $id, string $nombre, int $activo): bool
    {
        $resultado = false;

        if ($id > 0) {
            $statement = $this->pdo->prepare('UPDATE listas_precios SET nombre = ?, activo = ? WHERE id = ?');
            $resultado = $statement->execute([$nombre, $activo, $id]);
        }

        return $resultado;
    }

    public function eliminar(int $id): bool
    {
        $resultado = false;

        if ($id > 0) {
            $statement = $this->pdo->prepare('DELETE FROM listas_precios WHERE id = ?');
            $resultado = $statement->execute([$id]);
        }

        return $resultado;
    }

    public function precioProducto(int $idProducto, int $idLista): ?string
    {
        $resultado = null;
        $precio = $this->precioProductoCargado($idProducto, $idLista);

        if ($precio !== null) {
            $resultado = (string) $precio['precio'];
        }

        return $resultado;
    }

    public function precioProductoCargado(int $idProducto, int $idLista): ?array
    {
        $resultado = null;

        if ($idProducto > 0 && $idLista > 0) {
            try {
                $statement = $this->pdo->prepare(
                    "SELECT pp.id_producto AS precio_configurado, pp.porcentaje, pp.precio
                     FROM productos p
                     LEFT JOIN producto_precios pp ON pp.id_producto = p.id AND pp.id_lista = ?
                     WHERE p.id = ?
                     LIMIT 1"
                );
                $statement->execute([$idLista, $idProducto]);
                $fila = $statement->fetch(PDO::FETCH_ASSOC);

                if (is_array($fila) && $fila['precio_configurado'] !== null) {
                    $resultado = [
                        'porcentaje' => (string) $fila['porcentaje'],
                        'precio' => (string) $fila['precio'],
                    ];
                }
            } catch (Throwable $throwable) {
                $this->registrarError('ListaPrecio::precio_producto_cargado', $throwable);
            }
        }

        return $resultado;
    }

    public function precioProductoCompleto(int $idProducto, int $idLista): ?array
    {
        $resultado = null;

        if ($idProducto > 0 && $idLista > 0) {
            try {
                $statement = $this->pdo->prepare(
                    'SELECT pp.id_producto AS precio_configurado, pp.porcentaje, pp.precio
                     FROM productos p
                     LEFT JOIN producto_precios pp ON pp.id_producto = p.id AND pp.id_lista = ?
                     WHERE p.id = ?
                     LIMIT 1'
                );
                $statement->execute([$idLista, $idProducto]);
                $fila = $statement->fetch(PDO::FETCH_ASSOC);

                if (is_array($fila) && $fila['precio_configurado'] !== null) {
                    $resultado = [
                        'porcentaje' => (string) $fila['porcentaje'],
                        'precio' => (string) $fila['precio'],
                    ];
                }
            } catch (Throwable $throwable) {
                $this->registrarError('ListaPrecio::precio_producto_completo', $throwable);
            }
        }

        return $resultado;
    }

    public function guardarPrecioProducto(
        int $idProducto,
        int $idLista,
        string $porcentaje,
        string $precio,
        array $contextoMonetario
    ): bool {
        $resultado = $this->guardarPrecioProductoOrigen(
            $idProducto,
            $idLista,
            $porcentaje,
            $precio,
            'manual',
            $contextoMonetario
        );

        return $resultado;
    }

    public function guardarPrecioProductoOrigen(
        int $idProducto,
        int $idLista,
        string $porcentaje,
        string $precio,
        string $origen,
        array $contextoMonetario
    ): bool {
        $resultado = false;
        $transaccionPropia = false;
        $savepoint = false;

        if ($idProducto > 0 && $idLista > 0) {
            try {
                $porcentaje = $this->decimalPorcentaje($porcentaje);
                $precio = $this->decimalNoNegativo($precio);
                $transaccionPropia = ! $this->pdo->inTransaction();

                if ($transaccionPropia) {
                    $this->pdo->beginTransaction();
                } else {
                    $this->pdo->exec('SAVEPOINT guardar_precio_lista');
                    $savepoint = true;
                }

                $statementActual = $this->pdo->prepare('SELECT precio FROM producto_precios WHERE id_producto = ? AND id_lista = ? LIMIT 1');
                $statementActual->execute([$idProducto, $idLista]);
                $precioAnterior = $statementActual->fetchColumn();
                $precioAnterior = $precioAnterior === false ? '0' : (string) $precioAnterior;

                $statement = $this->pdo->prepare(
                    'INSERT INTO producto_precios (id_producto, id_lista, porcentaje, precio)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE porcentaje = VALUES(porcentaje), precio = VALUES(precio)'
                );
                $resultado = $statement->execute([$idProducto, $idLista, $porcentaje, $precio]);

                if ($resultado && bccomp($precioAnterior, $precio, 2) !== 0) {
                    $origenHistorial = trim($origen) !== '' ? trim($origen) : 'manual';
                    $origenHistorial = substr($origenHistorial, 0, 40);
                    $statementHistorial = $this->pdo->prepare(
                        'INSERT INTO historial_precios
                            (id_producto, id_lista, precio_anterior, precio_nuevo, origen,
                             moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                             moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $statementHistorial->execute(
                        array_merge(
                            [$idProducto, $idLista, $precioAnterior, $precio, $origenHistorial],
                            $this->valoresContextoMonetario($contextoMonetario)
                        )
                    );
                }

                if ($transaccionPropia) {
                    if ($resultado) {
                        $this->pdo->commit();
                    } else {
                        $this->pdo->rollBack();
                    }
                } elseif ($savepoint) {
                    $this->pdo->exec('RELEASE SAVEPOINT guardar_precio_lista');
                }
            } catch (Throwable $throwable) {
                if ($transaccionPropia && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                } elseif ($savepoint && $this->pdo->inTransaction()) {
                    $this->pdo->exec('ROLLBACK TO SAVEPOINT guardar_precio_lista');
                    $this->pdo->exec('RELEASE SAVEPOINT guardar_precio_lista');
                }

                $this->registrarError('ListaPrecio::guardar_precio_producto', $throwable);
                $resultado = false;
            }
        }

        return $resultado;
    }

    /**
     * @param array<string, int|string|null> $contexto
     * @return array<int, int|string|null>
     */
    private function valoresContextoMonetario(array $contexto): array
    {
        $valores = [
            $contexto['moneda_id'] ?? null,
            $contexto['moneda_codigo'] ?? null,
            $contexto['moneda_nombre'] ?? null,
            $contexto['moneda_simbolo'] ?? null,
            $contexto['moneda_decimales'] ?? null,
            $contexto['moneda_separador_decimal'] ?? null,
            $contexto['moneda_separador_miles'] ?? null,
            $contexto['moneda_posicion_simbolo'] ?? null,
        ];

        return $valores;
    }

    private function decimalNoNegativo(string $valor): string
    {
        $decimal = trim(str_replace(',', '.', $valor));
        $valido = preg_match('/^\d+(?:\.\d+)?$/D', $decimal) === 1
            && bccomp($decimal, '0', 30) >= 0;
        $resultado = $valido ? $decimal : '0';

        return $resultado;
    }

    private function decimalPorcentaje(string $valor): string
    {
        $decimal = trim(str_replace(',', '.', $valor));
        $valido = preg_match('/^-?\d+(?:\.\d+)?$/D', $decimal) === 1
            && bccomp($decimal, '-100', 30) >= 0;

        if (! $valido) {
            throw new InvalidArgumentException(
                'El porcentaje debe ser un decimal mayor o igual que -100.'
            );
        }

        return $decimal;
    }

    public function productosParaExportar(int $idLista = 0): array
    {
        $resultado = [];

        try {
            $join = $idLista > 0 ? 'INNER JOIN listas_precios l ON l.id = ? LEFT JOIN producto_precios pp ON pp.id_producto = p.id AND pp.id_lista = l.id' : '';
            $precioListaSql = $idLista > 0
                ? "CASE
                    WHEN pp.id_producto IS NOT NULL THEN pp.precio
                    ELSE 0
                  END"
                : 'p.precio_final';
            $statement = $this->pdo->prepare(
                "SELECT p.id, p.nombre, p.cod_barras, p.precio_final, COALESCE(s.unidad, '') AS unidad,
                        " . $precioListaSql . " AS precio_lista
                 FROM productos p
                 LEFT JOIN stock s ON s.id = p.id_stock
                 " . $join . "
                 WHERE p.activo = 1
                 ORDER BY p.nombre ASC"
            );

            if ($idLista > 0) {
                $statement->execute([$idLista]);
            } else {
                $statement->execute();
            }

            $filas = $statement->fetchAll(PDO::FETCH_ASSOC);

            if (is_array($filas)) {
                $resultado = $filas;
            }
        } catch (Throwable $throwable) {
            $this->registrarError('ListaPrecio::productos_para_exportar', $throwable);
        }

        return $resultado;
    }

    public function historialPrecios(string $desde = '', string $hasta = '', int $idLista = 0): array
    {
        $resultado = [];

        try {
            $params = [];
            $where = [];

            if ($desde !== '') {
                $where[] = 'h.creado_en >= ?';
                $params[] = $desde . ' 00:00:00';
            }

            if ($hasta !== '') {
                $where[] = 'h.creado_en <= ?';
                $params[] = $hasta . ' 23:59:59';
            }

            if ($idLista > 0) {
                $where[] = 'h.id_lista = ?';
                $params[] = $idLista;
            }

            $sql = 'SELECT h.creado_en, l.nombre AS lista, p.cod_barras AS codigo, p.nombre AS producto,
                           h.precio_anterior, h.precio_nuevo, h.origen
                    FROM historial_precios h
                    INNER JOIN productos p ON p.id = h.id_producto
                    INNER JOIN listas_precios l ON l.id = h.id_lista';

            if (count($where) > 0) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }

            $sql .= ' ORDER BY h.creado_en DESC, l.nombre ASC, p.nombre ASC';
            $statement = $this->pdo->prepare($sql);
            $statement->execute($params);
            $filas = $statement->fetchAll(PDO::FETCH_ASSOC);

            if (is_array($filas)) {
                $resultado = $filas;
            }
        } catch (Throwable $throwable) {
            $this->registrarError('ListaPrecio::historial_precios', $throwable);
        }

        return $resultado;
    }

    public function inicializarEsquema(): void
    {
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS listas_precios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            asegurar_columna_bd($this->pdo, 'listas_precios', 'nombre', "ALTER TABLE listas_precios ADD COLUMN nombre VARCHAR(80) NOT NULL DEFAULT '' AFTER id");
            asegurar_columna_bd($this->pdo, 'listas_precios', 'activo', 'ALTER TABLE listas_precios ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER nombre');
            asegurar_columna_bd($this->pdo, 'listas_precios', 'creado_en', 'ALTER TABLE listas_precios ADD COLUMN creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS producto_precios (
                id_producto INT NOT NULL,
                id_lista INT NOT NULL,
                porcentaje DECIMAL(12,4) NOT NULL DEFAULT 0,
                precio DECIMAL(14,2) NOT NULL DEFAULT 0,
                PRIMARY KEY (id_producto, id_lista)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            asegurar_columna_bd($this->pdo, 'producto_precios', 'porcentaje', 'ALTER TABLE producto_precios ADD COLUMN porcentaje DECIMAL(12,4) NOT NULL DEFAULT 0 AFTER id_lista');
            asegurar_columna_bd($this->pdo, 'producto_precios', 'precio', 'ALTER TABLE producto_precios ADD COLUMN precio DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER porcentaje');
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS historial_precios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_producto INT NOT NULL,
                id_lista INT NOT NULL,
                precio_anterior DECIMAL(14,2) NOT NULL DEFAULT 0,
                precio_nuevo DECIMAL(14,2) NOT NULL DEFAULT 0,
                origen VARCHAR(40) NOT NULL DEFAULT 'manual',
                creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_historial_precios_fecha (creado_en),
                KEY idx_historial_precios_lista (id_lista),
                KEY idx_historial_precios_producto (id_producto)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $this->asegurarListaBase('Costo');
            $this->asegurarColumnaCliente();
        } catch (Throwable $throwable) {
            $this->registrarError('ListaPrecio::asegurar_tablas', $throwable);
        }
    }

    private function asegurarListaBase(string $nombre): void
    {
        $statement = $this->pdo->prepare('SELECT id FROM listas_precios WHERE LOWER(nombre) = LOWER(?) LIMIT 1');
        $statement->execute([$nombre]);
        $fila = $statement->fetch(PDO::FETCH_ASSOC);

        if (is_array($fila)) {
            $this->pdo->prepare('UPDATE listas_precios SET activo = 1 WHERE id = ?')->execute([(int) $fila['id']]);
        } else {
            $this->pdo->prepare('INSERT INTO listas_precios (nombre, activo) VALUES (?, 1)')->execute([$nombre]);
        }
    }

    private function asegurarColumnaCliente(): void
    {
        $statement = $this->pdo->prepare('SHOW COLUMNS FROM clientes LIKE ?');
        $statement->execute(['id_lista_precio']);

        if (!$statement->fetch()) {
            $this->pdo->exec('ALTER TABLE clientes ADD COLUMN id_lista_precio INT NULL AFTER email');
        }
    }

    private function normalizarOrden(string $ordenSql): string
    {
        $permitidos = [
            'nombre ASC',
            'nombre DESC',
            'activo ASC',
            'activo DESC',
            'creado_en ASC',
            'creado_en DESC',
        ];
        $resultado = in_array($ordenSql, $permitidos, true) ? $ordenSql : 'nombre ASC';

        return $resultado;
    }

    private function esNombreCosto(string $nombre): bool
    {
        $resultado = strtolower(trim($nombre)) === 'costo';

        return $resultado;
    }

    private function registrarError(string $contexto, Throwable $throwable): void
    {
        if (function_exists('registrar_log')) {
            \registrar_log($contexto, $throwable->getMessage());
        }
    }
}
