<?php

declare(strict_types=1);

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Permisos\Application\ActivarPermisoRol;
use Ventas\Core\Permisos\Application\QuitarPermisoRol;
use Ventas\Core\Roles\Application\DesactivarRol;
use Ventas\Core\Roles\Application\GuardarRol;
use Ventas\Core\Usuarios\Application\DesactivarUsuarioCore;
use Ventas\Core\Usuarios\Application\CambiarClaveUsuarioCore;
use Ventas\Core\Usuarios\Application\EliminarUsuarioCore;
use Ventas\Core\Usuarios\Application\GuardarUsuarioCore;
use Ventas\Core\Usuarios\Application\InicializarRbacSistema;
use Ventas\Core\Usuarios\Application\ListarPanelUsuarios;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class UsuariosController extends Controller
{
    public function index(
        Request $request,
        InicializarRbacSistema $inicializarRbac,
        ListarPanelUsuarios $listarPanelUsuarios
    ): View|JsonResponse
    {
        $inicializarRbac->ejecutar();
        $actorId = $this->actorId($request);
        $panel = $listarPanelUsuarios->ejecutar($actorId);
        $ordenUsuarios = OrdenamientoListado::resolver(
            (string) $request->query('usuarios_sort', 'usuario'),
            (string) $request->query('usuarios_direction', 'asc'),
            ['usuario', 'nombre', 'rol', 'estado', 'ultimo_acceso'],
            'usuario',
            'asc'
        );
        $columnasUsuarios = [
            'usuario' => static fn (array $usuario): string => (string) ($usuario['usuario'] ?? ''),
            'nombre' => static fn (array $usuario): string => (string) ($usuario['nombre'] ?? ''),
            'rol' => static fn (array $usuario): string => (string) ($usuario['roles'][0]['nombre'] ?? ''),
            'estado' => static fn (array $usuario): int => (bool) ($usuario['activo'] ?? false) ? 1 : 0,
            'ultimo_acceso' => static fn (array $usuario): string => (string) ($usuario['ultimo_acceso'] ?? ''),
        ];
        $panel['usuarios'] = OrdenamientoListado::ordenar($panel['usuarios'], $columnasUsuarios, $ordenUsuarios['sort'], $ordenUsuarios['direction']);
        $ordenRoles = OrdenamientoListado::resolver(
            (string) $request->query('roles_sort', 'rol'),
            (string) $request->query('roles_direction', 'asc'),
            ['rol', 'descripcion', 'estado', 'usuarios', 'permisos'],
            'rol',
            'asc'
        );
        $usuarios = $panel['usuarios'];
        $columnasRoles = [
            'rol' => static fn (array $rol): string => (string) ($rol['nombre'] ?? ''),
            'descripcion' => static fn (array $rol): string => (string) ($rol['descripcion'] ?? ''),
            'estado' => static fn (array $rol): int => (bool) ($rol['activo'] ?? false) ? 1 : 0,
            'usuarios' => static fn (array $rol): int => count(array_filter($usuarios, static fn (array $usuario): bool => collect($usuario['roles'] ?? [])->contains('id', $rol['id'] ?? 0))),
            'permisos' => static fn (array $rol): int => count($rol['permisos'] ?? []),
        ];
        $panel['roles'] = OrdenamientoListado::ordenar($panel['roles'], $columnasRoles, $ordenRoles['sort'], $ordenRoles['direction']);
        $panel['usuariosSort'] = $ordenUsuarios['sort'];
        $panel['usuariosDirection'] = $ordenUsuarios['direction'];
        $panel['rolesSort'] = $ordenRoles['sort'];
        $panel['rolesDirection'] = $ordenRoles['direction'];
        $panel['actorId'] = $actorId;
        $usuarioId = (int) $request->query('usuario_id', 0);
        $usuarioSeleccionado = collect($panel['usuarios'])->firstWhere('id', $usuarioId);

        if ($request->expectsJson()) {
            $respuesta = response()->json([
                'ok' => $usuarioSeleccionado !== null,
                'usuario' => $usuarioSeleccionado,
                'roles' => $panel['roles'],
            ], $usuarioSeleccionado !== null ? 200 : 404);
        } else {
            $respuesta = view('usuarios.index', $panel);
        }

        return $respuesta;
    }

    public function store(Request $request, GuardarUsuarioCore $guardarUsuario): JsonResponse
    {
        $respuesta = $this->ejecutarJson(
            fn (): array => $guardarUsuario->ejecutar($this->datosUsuario($request), $this->actorId($request)),
            201
        );

        return $respuesta;
    }

    public function update(int $id, Request $request, GuardarUsuarioCore $guardarUsuario): JsonResponse
    {
        $datos = $this->datosUsuario($request);
        $datos['id'] = $id;
        $respuesta = $this->ejecutarJson(
            fn (): array => $guardarUsuario->ejecutar($datos, $this->actorId($request))
        );

        return $respuesta;
    }

    public function estado(int $id, Request $request, DesactivarUsuarioCore $desactivarUsuario): JsonResponse
    {
        $ok = $desactivarUsuario->ejecutar($id, $request->boolean('activo'), $this->actorId($request));
        $respuesta = response()->json(
            ['ok' => $ok, 'message' => $ok ? 'Estado actualizado.' : 'No se puede modificar este usuario.'],
            $ok ? 200 : 422
        );

        return $respuesta;
    }

    public function destroy(int $id, Request $request, EliminarUsuarioCore $eliminarUsuario): JsonResponse
    {
        $ok = $eliminarUsuario->ejecutar($id, $this->actorId($request));
        $respuesta = response()->json(
            ['ok' => $ok, 'message' => $ok ? 'Usuario eliminado.' : 'No se puede eliminar este usuario.'],
            $ok ? 200 : 422
        );

        return $respuesta;
    }

    public function cambiarClave(int $id, Request $request, CambiarClaveUsuarioCore $cambiarClave): JsonResponse
    {
        $ok = $cambiarClave->ejecutar(
            $id,
            (string) $request->input('clave_actual', ''),
            trim((string) $request->input('clave', '')),
            trim((string) $request->input('clave_confirmation', '')),
            $this->actorId($request)
        );
        $respuesta = response()->json(
            ['ok' => $ok, 'message' => $ok ? 'Contraseña actualizada.' : 'La contraseña actual no es correcta.'],
            $ok ? 200 : 422
        );

        return $respuesta;
    }

    public function storeRol(
        Request $request,
        GuardarRol $guardarRol,
        VerificarUsuarioSistema $verificarUsuarioSistema
    ): JsonResponse
    {
        $esSistema = $verificarUsuarioSistema->ejecutar($this->actorId($request));
        $respuesta = $esSistema
            ? response()->json($guardarRol->ejecutar($this->datosRol($request)), 201)
            : response()->json(['ok' => false, 'message' => 'Acción reservada al usuario Sistema.'], 403);

        return $respuesta;
    }

    public function updateRol(
        int $id,
        Request $request,
        GuardarRol $guardarRol,
        VerificarUsuarioSistema $verificarUsuarioSistema
    ): JsonResponse
    {
        $datos = $this->datosRol($request);
        $datos['id'] = $id;
        $esSistema = $verificarUsuarioSistema->ejecutar($this->actorId($request));
        $respuesta = $esSistema
            ? response()->json($guardarRol->ejecutar($datos))
            : response()->json(['ok' => false, 'message' => 'Acción reservada al usuario Sistema.'], 403);

        return $respuesta;
    }

    public function destroyRol(
        int $id,
        Request $request,
        DesactivarRol $desactivarRol,
        VerificarUsuarioSistema $verificarUsuarioSistema
    ): JsonResponse
    {
        $esSistema = $verificarUsuarioSistema->ejecutar($this->actorId($request));
        $ok = $esSistema && $desactivarRol->ejecutar($id);
        $respuesta = response()->json(
            ['ok' => $ok, 'message' => $esSistema ? null : 'Acción reservada al usuario Sistema.'],
            $esSistema ? ($ok ? 200 : 404) : 403
        );

        return $respuesta;
    }

    public function activarPermiso(
        int $rol,
        int $permiso,
        Request $request,
        ActivarPermisoRol $activarPermisoRol,
        VerificarUsuarioSistema $verificarUsuarioSistema
    ): JsonResponse
    {
        $esSistema = $verificarUsuarioSistema->ejecutar($this->actorId($request));
        $ok = $esSistema && $activarPermisoRol->ejecutar($rol, $permiso);
        $respuesta = response()->json(
            ['ok' => $ok, 'message' => $esSistema ? null : 'Acción reservada al usuario Sistema.'],
            $esSistema ? ($ok ? 200 : 404) : 403
        );

        return $respuesta;
    }

    public function quitarPermiso(
        int $rol,
        int $permiso,
        Request $request,
        QuitarPermisoRol $quitarPermisoRol,
        VerificarUsuarioSistema $verificarUsuarioSistema
    ): JsonResponse
    {
        $esSistema = $verificarUsuarioSistema->ejecutar($this->actorId($request));
        $ok = $esSistema && $quitarPermisoRol->ejecutar($rol, $permiso);
        $respuesta = response()->json(
            ['ok' => $ok, 'message' => $esSistema ? null : 'Acción reservada al usuario Sistema.'],
            $esSistema ? ($ok ? 200 : 404) : 403
        );

        return $respuesta;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosUsuario(Request $request): array
    {
        $datos = [
            'nombre' => (string) $request->input('nombre', ''),
            'apellido' => (string) $request->input('apellido', ''),
            'usuario' => (string) $request->input('usuario', ''),
            'email' => (string) $request->input('email', ''),
            'clave' => (string) $request->input('clave', ''),
            'clave_confirmation' => (string) $request->input('clave_confirmation', ''),
            'activo' => (bool) $request->boolean('activo', true),
            'rol_id' => (int) $request->input('rol_id', 0),
            'rol_nombre' => (string) $request->input('rol_nombre', ''),
            'actualizar_permisos_rol' => (bool) $request->boolean('actualizar_permisos_rol'),
            'permisos' => array_values(array_filter(array_map(
                'strval',
                (array) $request->input('permisos', [])
            ))),
        ];

        return $datos;
    }

    private function actorId(Request $request): int
    {
        $usuario = $request->session()->get('usuario_logueado', []);
        $actorId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return $actorId;
    }

    /**
     * @param callable(): array<string, mixed> $accion
     */
    private function ejecutarJson(callable $accion, int $estadoExito = 200): JsonResponse
    {
        try {
            $respuesta = response()->json($accion(), $estadoExito);
        } catch (\Throwable $excepcion) {
            $respuesta = response()->json(
                ['ok' => false, 'message' => $excepcion->getMessage()],
                422
            );
        }

        return $respuesta;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosRol(Request $request): array
    {
        $datos = [
            'nombre' => (string) $request->input('nombre', ''),
            'descripcion' => (string) $request->input('descripcion', ''),
            'activo' => (bool) $request->boolean('activo', true),
        ];

        return $datos;
    }
}
