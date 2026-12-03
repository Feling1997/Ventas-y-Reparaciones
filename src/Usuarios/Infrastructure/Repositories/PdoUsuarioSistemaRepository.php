<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Infrastructure\Repositories;

use PDO;
use Ventas\Usuarios\Domain\Repositorios\UsuarioSistemaRepository;

/**
 * Usa la conexión PDO compartida para quedar dentro de la transacción de quien lo llama.
 */
final class PdoUsuarioSistemaRepository implements UsuarioSistemaRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function idUsuarioSistema(): int
    {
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

        return $id;
    }
}
