<?php

declare(strict_types=1);

namespace Ventas\Clientes\Infrastructure;

use Ventas\Core\Domain\Servicios\Busqueda;
use PDO;
use RuntimeException;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Clientes\Domain\Repositorios\ClienteRepository;

final class MySQLClienteRepository implements ClienteRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listar(): array
    {
        $statement = $this->pdo->prepare($this->seleccionBase().' ORDER BY c.es_sistema DESC, c.nombre ASC, c.apellido ASC, c.id ASC');
        $statement->execute();
        $clientes = $this->mapearFilas($statement->fetchAll(PDO::FETCH_ASSOC));

        return $clientes;
    }

    public function buscar(string $texto, int $limite = 20): array
    {
        $textoLimpio = trim($texto);
        $limiteSeguro = max(1, min(100, $limite));
        $documento = preg_replace('/\D+/', '', $textoLimpio) ?? '';
        $statement = $this->pdo->prepare(
            $this->seleccionBase().
            ' WHERE (:texto_vacio = 1
                OR CONCAT(\' \', c.nombre) LIKE :texto
                OR CONCAT(\' \', c.apellido) LIKE :texto
                OR CONCAT(\' \', c.razon_social) LIKE :texto
                OR CONCAT(\' \', c.telefono) LIKE :texto
                OR CONCAT(\' \', c.celular) LIKE :texto
                OR CONCAT(\' \', c.email) LIKE :texto
                OR CONCAT(\' \', c.numero_documento) LIKE :texto
                OR (:documento <> \'\' AND c.numero_documento_normalizado LIKE :documento_busqueda))
              ORDER BY c.es_sistema DESC, c.nombre ASC, c.apellido ASC, c.id ASC
              LIMIT '.$limiteSeguro
        );
        $statement->execute([
            'texto_vacio' => $textoLimpio === '' ? 1 : 0,
            'texto' => Busqueda::patronSql($textoLimpio),
            'documento' => $documento,
            'documento_busqueda' => $documento.'%',
        ]);
        $clientes = $this->mapearFilas($statement->fetchAll(PDO::FETCH_ASSOC));

        return $clientes;
    }

    public function buscarPorId(int $id): ?Cliente
    {
        $cliente = null;
        $statement = $this->pdo->prepare($this->seleccionBase().' WHERE c.id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $fila = $statement->fetch(PDO::FETCH_ASSOC);

        if (is_array($fila)) {
            $cliente = $this->mapearCliente($fila);
        }

        return $cliente;
    }

    public function existeDocumento(string $documentoNormalizado, ?int $exceptoId = null): bool
    {
        $existe = false;
        $documento = preg_replace('/\D+/', '', trim($documentoNormalizado)) ?? '';

        if ($documento !== '') {
            $statement = $this->pdo->prepare(
                'SELECT id FROM clientes
                 WHERE numero_documento_normalizado = :documento AND id <> :excepto_id
                 LIMIT 1'
            );
            $statement->execute([
                'documento' => $documento,
                'excepto_id' => $exceptoId ?? 0,
            ]);
            $existe = is_array($statement->fetch(PDO::FETCH_ASSOC));
        }

        return $existe;
    }

    public function guardar(Cliente $cliente): Cliente
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO clientes (
                nombre, apellido, razon_social, tipo_documento, numero_documento,
                numero_documento_normalizado, telefono, celular, email, direccion,
                ciudad, provincia, codigo_postal, observaciones, id_lista_precio,
                condicion_iva, condicion_comercial, limite_credito, activo, es_sistema
             ) VALUES (
                :nombre, :apellido, :razon_social, :tipo_documento, :numero_documento,
                :numero_documento_normalizado, :telefono, :celular, :email, :direccion,
                :ciudad, :provincia, :codigo_postal, :observaciones, :id_lista_precio,
                :condicion_iva, :condicion_comercial, :limite_credito, :activo, 0
             )'
        );
        $statement->execute($this->parametros($cliente));
        $clienteGuardado = $this->buscarPorId((int) $this->pdo->lastInsertId());

        if ($clienteGuardado === null) {
            throw new RuntimeException('No se pudo recuperar el cliente guardado.');
        }

        return $clienteGuardado;
    }

    public function actualizar(Cliente $cliente): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE clientes SET
                nombre = :nombre,
                apellido = :apellido,
                razon_social = :razon_social,
                tipo_documento = :tipo_documento,
                numero_documento = :numero_documento,
                numero_documento_normalizado = :numero_documento_normalizado,
                telefono = :telefono,
                celular = :celular,
                email = :email,
                direccion = :direccion,
                ciudad = :ciudad,
                provincia = :provincia,
                codigo_postal = :codigo_postal,
                observaciones = :observaciones,
                id_lista_precio = :id_lista_precio,
                condicion_iva = :condicion_iva,
                condicion_comercial = :condicion_comercial,
                limite_credito = :limite_credito,
                activo = :activo
             WHERE id = :id AND es_sistema = 0'
        );
        $parametros = $this->parametros($cliente);
        $parametros['id'] = $cliente->id();
        $statement->execute($parametros);
    }

    public function eliminar(int $id): void
    {
        if (! $this->tieneHistorialAsociado($id)) {
            $statement = $this->pdo->prepare('DELETE FROM clientes WHERE id = :id AND es_sistema = 0');
            $statement->execute(['id' => $id]);
        }
    }

    public function tieneHistorialAsociado(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id
             FROM (
                 SELECT id FROM ventas WHERE id_cliente = :ventas_cliente
                 UNION ALL
                 SELECT id FROM presupuestos WHERE id_cliente = :presupuestos_cliente
                 UNION ALL
                 SELECT id FROM cuentas_corrientes WHERE id_cliente = :cuentas_cliente
                 UNION ALL
                 SELECT id FROM cuentas_corrientes_recibos WHERE id_cliente = :recibos_cliente
             ) relaciones
             LIMIT 1'
        );
        $statement->execute([
            'ventas_cliente' => $id,
            'presupuestos_cliente' => $id,
            'cuentas_cliente' => $id,
            'recibos_cliente' => $id,
        ]);
        $tieneHistorial = is_array($statement->fetch(PDO::FETCH_ASSOC));

        return $tieneHistorial;
    }

    public function inicializarEsquemaFiscal(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                apellido VARCHAR(120) NOT NULL DEFAULT '',
                razon_social VARCHAR(180) NULL,
                tipo_documento VARCHAR(10) NOT NULL DEFAULT 'DNI',
                numero_documento VARCHAR(30) NULL,
                numero_documento_normalizado VARCHAR(20) NULL,
                telefono VARCHAR(50) NULL,
                celular VARCHAR(50) NULL,
                email VARCHAR(120) NULL,
                direccion VARCHAR(200) NULL,
                ciudad VARCHAR(100) NULL,
                provincia VARCHAR(100) NULL,
                codigo_postal VARCHAR(20) NULL,
                observaciones TEXT NULL,
                id_lista_precio INT NULL,
                condicion_iva VARCHAR(40) NOT NULL DEFAULT 'Consumidor Final',
                condicion_comercial VARCHAR(40) NOT NULL DEFAULT 'Contado',
                limite_credito DECIMAL(14,2) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                es_sistema TINYINT(1) NOT NULL DEFAULT 0,
                creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_clientes_documento_normalizado (numero_documento_normalizado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $this->pdo->exec(
            "INSERT INTO clientes (id, nombre, tipo_documento, condicion_iva, condicion_comercial, activo, es_sistema)
             SELECT 1, 'Consumidor Final', 'DNI', 'Consumidor Final', 'Contado', 1, 1
             WHERE NOT EXISTS (SELECT 1 FROM clientes WHERE es_sistema = 1 OR id = 1)"
        );
        $this->pdo->exec("UPDATE clientes SET es_sistema = 1 WHERE id = 1 AND LOWER(nombre) = 'consumidor final'");
    }

    private function seleccionBase(): string
    {
        $sql = 'SELECT c.id, c.nombre, c.apellido, c.razon_social, c.tipo_documento,
                       c.numero_documento, c.numero_documento_normalizado, c.condicion_iva,
                       c.email, c.id_lista_precio, lp.nombre AS lista_precio_nombre,
                       c.telefono, c.celular, c.direccion, c.ciudad, c.provincia,
                       c.codigo_postal, c.observaciones, c.condicion_comercial,
                       c.limite_credito, c.activo, c.es_sistema, c.creado_en
                FROM clientes c
                LEFT JOIN listas_precios lp ON lp.id = c.id_lista_precio';

        return $sql;
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     * @return Cliente[]
     */
    private function mapearFilas(array $filas): array
    {
        $clientes = [];

        foreach ($filas as $fila) {
            $clientes[] = $this->mapearCliente($fila);
        }

        return $clientes;
    }

    /**
     * @return array<string, mixed>
     */
    private function parametros(Cliente $cliente): array
    {
        $parametros = [
            'nombre' => trim($cliente->nombre()),
            'apellido' => trim($cliente->apellido()),
            'razon_social' => $this->nullable($cliente->razonSocial()),
            'tipo_documento' => $cliente->tipoDocumento(),
            'numero_documento' => $this->nullable($cliente->documento()),
            'numero_documento_normalizado' => $cliente->numeroDocumentoNormalizado(),
            'telefono' => $this->nullable($cliente->telefono()),
            'celular' => $this->nullable($cliente->celular()),
            'email' => $this->nullable($cliente->email()),
            'direccion' => $this->nullable($cliente->direccion()),
            'ciudad' => $this->nullable($cliente->ciudad()),
            'provincia' => $this->nullable($cliente->provincia()),
            'codigo_postal' => $this->nullable($cliente->codigoPostal()),
            'observaciones' => $this->nullable($cliente->observaciones()),
            'id_lista_precio' => $cliente->idListaPrecio(),
            'condicion_iva' => trim($cliente->condicionIva()),
            'condicion_comercial' => trim($cliente->condicionComercial()),
            'limite_credito' => $cliente->limiteCredito(),
            'activo' => $cliente->activo() ? 1 : 0,
        ];

        return $parametros;
    }

    private function nullable(?string $valor): ?string
    {
        $limpio = trim((string) $valor);
        $resultado = $limpio !== '' ? $limpio : null;

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $fila
     */
    private function mapearCliente(array $fila): Cliente
    {
        $cliente = new Cliente(
            id: (int) $fila['id'],
            nombre: (string) $fila['nombre'],
            numeroDocumento: isset($fila['numero_documento']) ? (string) $fila['numero_documento'] : null,
            tipoDocumento: (string) ($fila['tipo_documento'] ?? 'DNI'),
            condicionIva: (string) ($fila['condicion_iva'] ?? 'Consumidor Final'),
            email: isset($fila['email']) ? (string) $fila['email'] : null,
            telefono: isset($fila['telefono']) ? (string) $fila['telefono'] : null,
            direccion: isset($fila['direccion']) ? (string) $fila['direccion'] : null,
            idListaPrecio: isset($fila['id_lista_precio']) ? (int) $fila['id_lista_precio'] : null,
            listaPrecioNombre: isset($fila['lista_precio_nombre']) ? (string) $fila['lista_precio_nombre'] : null,
            creadoEn: isset($fila['creado_en']) ? (string) $fila['creado_en'] : null,
            apellido: (string) ($fila['apellido'] ?? ''),
            razonSocial: isset($fila['razon_social']) ? (string) $fila['razon_social'] : null,
            celular: isset($fila['celular']) ? (string) $fila['celular'] : null,
            ciudad: isset($fila['ciudad']) ? (string) $fila['ciudad'] : null,
            provincia: isset($fila['provincia']) ? (string) $fila['provincia'] : null,
            codigoPostal: isset($fila['codigo_postal']) ? (string) $fila['codigo_postal'] : null,
            observaciones: isset($fila['observaciones']) ? (string) $fila['observaciones'] : null,
            condicionComercial: (string) ($fila['condicion_comercial'] ?? 'Contado'),
            limiteCredito: (float) ($fila['limite_credito'] ?? 0),
            activo: ((int) ($fila['activo'] ?? 1)) === 1,
            esSistema: ((int) ($fila['es_sistema'] ?? 0)) === 1
        );

        return $cliente;
    }
}
