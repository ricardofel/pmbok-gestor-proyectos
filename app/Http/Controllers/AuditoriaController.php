<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccionAuditoria;
use App\Http\Requests\FiltrarAuditoriaRequest;
use App\Models\Usuario;
use App\Services\Auditoria;
use Illuminate\Contracts\View\View;

/**
 * Consulta de la bitácora por el Superadmin (spec 002, historia 5). Solo lectura:
 * no hay acciones para cambiar ni borrar registros (FR-026).
 */
final class AuditoriaController extends Controller
{
    public function __construct(private readonly Auditoria $auditoria) {}

    public function index(FiltrarAuditoriaRequest $request): View
    {
        $filtros = $request->filtros();

        return view('auditoria.index', [
            'registros' => $this->auditoria->consultar($filtros),
            'filtros' => $filtros,
            'autores' => Usuario::orderBy('nombre')->get(['nombre']),
            'acciones' => AccionAuditoria::cases(),
            'entidades' => $this->auditoria->entidadesRegistradas(),
            'autorSistema' => Auditoria::AUTOR_SISTEMA,
        ]);
    }
}
