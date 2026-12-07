<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\GuardarUsuarioRequest;
use App\Models\Usuario;
use App\Services\GestionDeUsuarios;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Gestión de usuarios por el Superadmin (spec 002, historia 3). Los permisos los
 * comprueban las rutas con `can:` (UsuarioPolicy); la lógica está en GestionDeUsuarios.
 */
final class UsuarioController extends Controller
{
    private const USUARIOS_POR_PAGINA = 25;

    public function __construct(private readonly GestionDeUsuarios $gestion) {}

    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => Usuario::orderBy('nombre')->paginate(self::USUARIOS_POR_PAGINA),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.create', ['roles' => Rol::cases()]);
    }

    public function store(GuardarUsuarioRequest $request, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $usuario = $this->gestion->darDeAlta(
            $autor,
            $request->string('nombre')->value(),
            $request->string('correo')->value(),
            $request->rolElegido(),
        );

        return redirect()->route('usuarios.index')
            ->with('aviso', "Has dado de alta a {$usuario->nombre}. Le hemos enviado un enlace para elegir su contraseña.");
    }

    public function edit(Usuario $usuario, #[CurrentUser] Usuario $autor): View
    {
        return view('usuarios.edit', [
            'usuario' => $usuario,
            'roles' => Rol::cases(),
            'puedeCambiarRol' => $autor->can('cambiarRol', $usuario),
        ]);
    }

    public function update(ActualizarUsuarioRequest $request, Usuario $usuario, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $this->gestion->actualizar(
            $autor,
            $usuario,
            $request->string('nombre')->value(),
            $request->string('correo')->value(),
            $request->rolElegido(),
        );

        return redirect()->route('usuarios.index')->with('aviso', "Has guardado los cambios de {$usuario->nombre}.");
    }

    public function desactivar(Usuario $usuario, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $this->gestion->desactivar($autor, $usuario);

        return redirect()->route('usuarios.index')->with('aviso', "Has dado de baja a {$usuario->nombre}. Ya no puede iniciar sesión.");
    }

    public function reactivar(Usuario $usuario, #[CurrentUser] Usuario $autor): RedirectResponse
    {
        $this->gestion->reactivar($autor, $usuario);

        return redirect()->route('usuarios.index')->with('aviso', "Has reactivado a {$usuario->nombre}. Ya puede volver a iniciar sesión.");
    }
}
