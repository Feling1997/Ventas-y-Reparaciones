<?php

declare(strict_types=1);

namespace Ventas\Usuarios\UI\Livewire;

use Ventas\Core\Domain\Servicios\Busqueda;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Usuarios\Application\CambiarClaveUsuarioCore;
use Ventas\Usuarios\Application\DesactivarUsuarioCore;
use Ventas\Usuarios\Application\EliminarUsuarioCore;
use Ventas\Usuarios\Application\GuardarUsuarioCore;
use Ventas\Usuarios\Application\InicializarRbacSistema;
use Ventas\Usuarios\Application\ListarPanelUsuarios;

/**
 * Usuarios en Livewire (UI-011). Reemplaza a UsuariosController y su vista con JavaScript.
 * Listado paginado (5 a 25 filas, 10 de entrada) (DEC-2026-11-27-02) con búsqueda, filtro por estado y orden; alta y edición con rol
 * existente o nuevo y permisos por módulo (solo los habilitados y delegables, según ListarPanelUsuarios);
 * estado, eliminación con confirmación y cambio de la contraseña propia. Cada acción con el permiso de su ruta anterior.
 */
final class GestionUsuarios extends Component
{
    use ConAvisos;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    private const COLUMNAS = ['usuario', 'nombre', 'rol', 'estado', 'ultimo_acceso'];

    private const VACIO = [
        'nombre' => '', 'usuario' => '', 'email' => '', 'rol_nombre' => '',
        'clave' => '', 'clave_confirmation' => '', 'activo' => true, 'actualizar_permisos_rol' => false,
    ];

    private const CLAVE_VACIA = ['clave_actual' => '', 'clave' => '', 'clave_confirmation' => ''];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(except: 'usuario')]
    public string $sort = 'usuario';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    public bool $panelAbierto = false;

    public ?int $editandoId = null;

    /** @var array<string, string|bool> */
    public array $formulario = self::VACIO;

    /** @var list<string> */
    public array $permisos = [];

    public ?int $confirmandoEliminarId = null;

    public bool $claveAbierta = false;

    /** @var array<string, string> */
    public array $claveForm = self::CLAVE_VACIA;

    /** @var array<string, mixed>|null Panel de la petición actual (no se guarda en el estado del componente). */
    private ?array $panel = null;

    public function mount(): void
    {
        app(InicializarRbacSistema::class)->ejecutar();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    /** Al elegir un rol existente se cargan sus permisos, como en la pantalla anterior. */
    public function updatedFormulario(mixed $valor, string $clave): void
    {
        $rol = $clave === 'rol_nombre' ? $this->rolPorNombre((string) $valor) : null;

        if ($clave === 'rol_nombre') {
            $this->formulario['actualizar_permisos_rol'] = false;
        }

        if ($rol !== null) {
            $this->permisos = array_values(array_map('strval', (array) ($rol['permisos'] ?? [])));
        }
    }

    public function ordenar(string $columna): void
    {
        if (in_array($columna, self::COLUMNAS, true)) {
            $this->direction = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $columna;
        }
    }

    public function limpiar(): void
    {
        $this->q = '';
        $this->estado = '';
        $this->resetPage();
    }

    public function nuevo(): void
    {
        if ($this->exigirPermiso('usuarios.crear')) {
            $this->editandoId = null;
            $this->formulario = self::VACIO;
            $this->permisos = [];
            $this->resetValidation();
            $this->panelAbierto = true;
        }
    }

    public function editar(int $id): void
    {
        $usuario = $this->usuario($id);

        if ($usuario !== null && $this->exigirPermiso('usuarios.editar')) {
            $rol = (array) ($usuario['roles'][0] ?? []);
            $this->editandoId = $id;
            $this->formulario = [
                'nombre' => (string) ($usuario['nombre'] ?? ''),
                'usuario' => (string) ($usuario['usuario'] ?? ''),
                'email' => (string) ($usuario['email'] ?? ''),
                'rol_nombre' => self::nombreVisible((string) ($rol['nombre'] ?? '')),
                'clave' => '',
                'clave_confirmation' => '',
                'activo' => (bool) ($usuario['activo'] ?? false),
                'actualizar_permisos_rol' => false,
            ];
            $this->permisos = array_values(array_map('strval', (array) ($usuario['permisos'] ?? [])));
            $this->resetValidation();
            $this->panelAbierto = true;
        }
    }

    public function cerrar(): void
    {
        $this->panelAbierto = false;
    }

    public function guardar(): void
    {
        $id = $this->editandoId;

        if ($this->exigirPermiso($id === null ? 'usuarios.crear' : 'usuarios.editar')) {
            $this->validate([
                'formulario.usuario' => ['required', 'string', 'max:100'],
                'formulario.rol_nombre' => ['required', 'string', 'max:100'],
                'formulario.email' => ['nullable', 'email'],
            ], [], [
                'formulario.usuario' => 'usuario',
                'formulario.rol_nombre' => 'rol',
                'formulario.email' => 'email',
            ]);
            $rol = $this->rolPorNombre((string) $this->formulario['rol_nombre']);
            $datos = [
                'nombre' => trim((string) $this->formulario['nombre']),
                'apellido' => '',
                'usuario' => trim((string) $this->formulario['usuario']),
                'email' => trim((string) $this->formulario['email']),
                'clave' => (string) $this->formulario['clave'],
                'clave_confirmation' => (string) $this->formulario['clave_confirmation'],
                'activo' => (bool) $this->formulario['activo'],
                'rol_id' => (int) ($rol['id'] ?? 0),
                'rol_nombre' => trim((string) $this->formulario['rol_nombre']),
                'actualizar_permisos_rol' => $rol !== null && (bool) $this->formulario['actualizar_permisos_rol'],
                'permisos' => array_values(array_filter(array_map('strval', $this->permisos))),
            ];

            if ($id !== null) {
                $datos['id'] = $id;
            }

            $guardado = $this->ejecutarConAviso(function () use ($datos): void {
                app(GuardarUsuarioCore::class)->ejecutar($datos, $this->actorId());
            }, $id === null ? 'Usuario creado.' : 'Usuario actualizado.', [RuntimeException::class], campoError: ['confirmacion' => 'formulario.clave_confirmation', 'contrasena' => 'formulario.clave', '*' => 'general']);

            if ($guardado) {
                $this->panelAbierto = false;
                $this->formulario['clave'] = '';
                $this->formulario['clave_confirmation'] = '';
            }
        }
    }

    public function alternarActivo(int $id): void
    {
        $usuario = $this->usuario($id);

        if ($usuario !== null && $this->exigirPermiso('usuarios.editar')) {
            $this->ejecutarConAviso(function () use ($id, $usuario): void {
                if (! app(DesactivarUsuarioCore::class)->ejecutar($id, ! (bool) $usuario['activo'], $this->actorId())) {
                    throw new DomainException('No se puede modificar este usuario.');
                }
            }, 'Estado actualizado.');
        }
    }

    public function pedirEliminar(int $id): void
    {
        $this->confirmandoEliminarId = $id;
    }

    public function cancelarEliminar(): void
    {
        $this->confirmandoEliminarId = null;
    }

    public function eliminar(): void
    {
        $id = (int) $this->confirmandoEliminarId;

        if ($this->exigirPermiso('usuarios.eliminar')) {
            $this->ejecutarConAviso(function () use ($id): void {
                if (! app(EliminarUsuarioCore::class)->ejecutar($id, $this->actorId())) {
                    throw new DomainException('No se puede eliminar este usuario.');
                }
            }, 'Usuario eliminado.');
        }

        $this->confirmandoEliminarId = null;
    }

    public function abrirClave(): void
    {
        $this->claveForm = self::CLAVE_VACIA;
        $this->resetValidation();
        $this->claveAbierta = true;
    }

    public function cerrarClave(): void
    {
        $this->claveAbierta = false;
        $this->claveForm = self::CLAVE_VACIA;
    }

    public function cambiarClave(): void
    {
        $this->validate([
            'claveForm.clave_actual' => ['required', 'string'],
            'claveForm.clave' => ['required', 'string', 'min:8', 'same:claveForm.clave_confirmation'],
            'claveForm.clave_confirmation' => ['required', 'string'],
        ], [], [
            'claveForm.clave_actual' => 'contraseña actual',
            'claveForm.clave' => 'nueva contraseña',
            'claveForm.clave_confirmation' => 'confirmación',
        ]);
        $datos = $this->claveForm;
        $actualizada = $this->ejecutarConAviso(function () use ($datos): void {
            $actorId = $this->actorId();
            $ok = app(CambiarClaveUsuarioCore::class)->ejecutar(
                $actorId,
                $datos['clave_actual'],
                trim($datos['clave']),
                trim($datos['clave_confirmation']),
                $actorId
            );

            if (! $ok) {
                throw new DomainException('La contraseña actual no es correcta.');
            }
        }, 'Contraseña actualizada.', campoError: ['actual' => 'claveForm.clave_actual', 'confirmacion' => 'claveForm.clave_confirmation', '*' => 'general']);

        if ($actualizada) {
            $this->cerrarClave();
        }
    }

    public function render(): View
    {
        $panel = $this->panel();
        $todos = $panel['usuarios'];
        $q = mb_strtolower(trim($this->q));
        $filtrados = array_values(array_filter($todos, function (array $usuario) use ($q): bool {
            $texto = mb_strtolower(implode(' ', [$usuario['usuario'] ?? '', $usuario['nombre'] ?? '', $usuario['email'] ?? '']));
            $coincide = Busqueda::coincide($texto, $q);
            $estadoOk = $this->estado === '' || ((bool) ($usuario['activo'] ?? false) ? '1' : '0') === $this->estado;

            return $coincide && $estadoOk;
        }));
        $ordenados = OrdenamientoListado::ordenar($filtrados, self::criteriosOrden(), $this->sort, $this->direction);
        $this->aplicarLetra($ordenados, static fn (array $usuario): string => (string) ($usuario['nombre'] ?? ''));
        $paginas = max(1, (int) ceil(count($ordenados) / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $activos = count(array_filter($todos, static fn (array $usuario): bool => (bool) ($usuario['activo'] ?? false)));
        $actorId = $this->actorId();
        $rolExistente = $this->panelAbierto ? $this->rolPorNombre((string) $this->formulario['rol_nombre']) : null;
        $vista = view('usuarios::livewire.gestion-usuarios', [
            'usuarios' => array_slice($ordenados, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'resumen' => ['total' => count($todos), 'activos' => $activos, 'inactivos' => count($todos) - $activos],
            'pagina' => $pagina,
            'paginas' => $paginas,
            'actorId' => $actorId,
            'roles' => $this->panelAbierto ? $this->rolesVisibles() : [],
            'permisosPorModulo' => $this->panelAbierto ? $this->permisosPorModulo() : [],
            'rolExistente' => $rolExistente !== null,
            'editandoSistema' => $this->editandoId !== null && (string) $this->formulario['usuario'] === 'sistema',
            'puede' => [
                'crear' => $this->permitido('usuarios.crear'),
                'editar' => $this->permitido('usuarios.editar'),
                'eliminar' => $this->permitido('usuarios.eliminar'),
            ],
        ])->extends('core::layouts.base', ['title' => 'Usuarios', 'tituloPropio' => true])->section('contenido');

        return $vista;
    }

    /** @return array{usuarios: list<array<string, mixed>>, roles: list<array<string, mixed>>, permisos: list<array<string, mixed>>} */
    private function panel(): array
    {
        if ($this->panel === null) {
            $this->panel = app(ListarPanelUsuarios::class)->ejecutar($this->actorId());
        }

        return $this->panel;
    }

    /** @return array<string, mixed>|null */
    private function usuario(int $id): ?array
    {
        $encontrado = null;

        foreach ($this->panel()['usuarios'] as $usuario) {
            if ((int) ($usuario['id'] ?? 0) === $id) {
                $encontrado = $usuario;
            }
        }

        return $encontrado;
    }

    /** Roles que ve el actor, sin los de prueba, con «Dueño» bien escrito. @return list<array<string, mixed>> */
    private function rolesVisibles(): array
    {
        $roles = [];

        foreach ($this->panel()['roles'] as $rol) {
            $nombre = (string) ($rol['nombre'] ?? '');

            if (preg_match('/(^|[\s_-])(test|codex)([\s_-]|$)/iu', $nombre) !== 1) {
                $rol['nombre_visible'] = self::nombreVisible($nombre);
                $roles[] = $rol;
            }
        }

        return $roles;
    }

    /** @return array<string, mixed>|null */
    private function rolPorNombre(string $nombre): ?array
    {
        $clave = mb_strtolower(trim($nombre));
        $encontrado = null;

        foreach ($this->rolesVisibles() as $rol) {
            if ($clave !== '' && mb_strtolower((string) $rol['nombre_visible']) === $clave) {
                $encontrado = $rol;
            }
        }

        return $encontrado;
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function permisosPorModulo(): array
    {
        $grupos = [];

        foreach ($this->panel()['permisos'] as $permiso) {
            $grupos[(string) ($permiso['modulo'] ?? '')][] = $permiso;
        }

        return $grupos;
    }

    /** @return array<string, callable(array<string, mixed>): (int|string)> */
    private static function criteriosOrden(): array
    {
        $criterios = [
            'usuario' => static fn (array $u): string => (string) ($u['usuario'] ?? ''),
            'nombre' => static fn (array $u): string => (string) ($u['nombre'] ?? ''),
            'rol' => static fn (array $u): string => (string) ($u['roles'][0]['nombre'] ?? ''),
            'estado' => static fn (array $u): int => (bool) ($u['activo'] ?? false) ? 1 : 0,
            'ultimo_acceso' => static fn (array $u): string => (string) ($u['ultimo_acceso'] ?? ''),
        ];

        return $criterios;
    }

    private static function nombreVisible(string $nombre): string
    {
        $visible = $nombre === 'Dueno' ? 'Dueño' : $nombre;

        return $visible;
    }

    private function actorId(): int
    {
        $usuario = session('usuario_logueado', []);
        $actorId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return $actorId;
    }
}
