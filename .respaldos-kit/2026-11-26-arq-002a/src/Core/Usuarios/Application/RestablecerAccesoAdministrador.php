<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Core\Usuarios\Domain\Repositorios\AccesoAdministradorRepository;

final class RestablecerAccesoAdministrador
{
    public const LONGITUD_MINIMA_CLAVE = 8;

    private const USUARIO_TECNICO = 'sistema';

    public function __construct(private readonly AccesoAdministradorRepository $repositorio)
    {
    }

    /**
     * @return array{ok: bool, creado: bool, mensaje: string}
     */
    public function ejecutar(string $usuario, string $clave, string $confirmacion): array
    {
        $usuarioNormalizado = trim($usuario);
        $resultado = ['ok' => false, 'creado' => false, 'mensaje' => ''];

        if ($usuarioNormalizado === '') {
            $resultado['mensaje'] = 'El usuario es obligatorio.';
        } elseif (mb_strtolower($usuarioNormalizado) === self::USUARIO_TECNICO) {
            $resultado['mensaje'] = 'El usuario técnico "sistema" no se restablece con este comando; elegí otro nombre.';
        } elseif (mb_strlen($clave) < self::LONGITUD_MINIMA_CLAVE) {
            $resultado['mensaje'] = 'La contraseña debe tener al menos ' . self::LONGITUD_MINIMA_CLAVE . ' caracteres.';
        } elseif (trim($clave) !== $clave) {
            $resultado['mensaje'] = 'La contraseña no puede empezar ni terminar con espacios.';
        } elseif ($clave !== $confirmacion) {
            $resultado['mensaje'] = 'La confirmación de la contraseña no coincide.';
        } else {
            $guardado = $this->repositorio->restablecer($usuarioNormalizado, $clave);
            $resultado = [
                'ok' => $guardado['ok'],
                'creado' => $guardado['creado'],
                'mensaje' => $guardado['ok']
                    ? ($guardado['creado']
                        ? 'Usuario administrador "' . $usuarioNormalizado . '" creado.'
                        : 'Acceso del usuario "' . $usuarioNormalizado . '" restablecido como administrador.')
                    : $guardado['error'],
            ];
        }

        return $resultado;
    }
}
