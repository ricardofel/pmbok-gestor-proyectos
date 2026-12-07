<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Factory as Autenticacion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bitácora de auditoría (componente `svc-auditoria`, RQ-02): quién hizo qué, sobre
 * qué registro, cuándo, y los valores anterior y nuevo. Lo usan todas las specs.
 */
final class Auditoria
{
    /**
     * Campos que nunca llegan a la bitácora (spec 002, FR-024).
     */
    private const CAMPOS_PROHIBIDOS = ['password', 'password_confirmation', 'remember_token', 'token'];

    /**
     * Valor del filtro de autor para lo que hizo el sistema (consola), sin usuario.
     */
    public const AUTOR_SISTEMA = 'sistema';

    private const REGISTROS_POR_PAGINA = 25;

    public function __construct(private readonly Autenticacion $autenticacion) {}

    /**
     * Sin autor indicado, el autor es el usuario con sesión; sin sesión (consola), el sistema.
     *
     * @param  array<string, mixed>|null  $valorAnterior
     * @param  array<string, mixed>|null  $valorNuevo
     */
    public function registrar(
        AccionAuditoria $accion,
        string $entidad,
        ?string $entidadId,
        ?array $valorAnterior = null,
        ?array $valorNuevo = null,
        ?Usuario $autor = null,
    ): RegistroAuditoria {
        $autor ??= $this->usuarioConSesion();

        return RegistroAuditoria::create([
            'usuario_id' => $autor?->id,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'fecha' => CarbonImmutable::now(),
            'valor_anterior' => $this->sinCamposProhibidos($valorAnterior),
            'valor_nuevo' => $this->sinCamposProhibidos($valorNuevo),
        ]);
    }

    /**
     * Registros de la más reciente a la más antigua, 25 por página, que cumplen todos los
     * filtros a la vez (FR-025). Las fechas del filtro son días completos en la zona
     * horaria de la aplicación; el autor `sistema` busca lo hecho desde la consola.
     *
     * @param  array{autor?: string|null, accion?: string|null, entidad?: string|null, desde?: string|null, hasta?: string|null}  $filtros
     * @return LengthAwarePaginator<int, RegistroAuditoria>
     */
    public function consultar(array $filtros): LengthAwarePaginator
    {
        return RegistroAuditoria::query()
            ->with('autor')
            ->when($filtros['autor'] ?? null, fn (Builder $consulta, string $autor) => $autor === self::AUTOR_SISTEMA
                ? $consulta->whereNull('usuario_id')
                : $consulta->where('usuario_id', $autor))
            ->when($filtros['accion'] ?? null, fn (Builder $consulta, string $accion) => $consulta->where('accion', $accion))
            ->when($filtros['entidad'] ?? null, fn (Builder $consulta, string $entidad) => $consulta->where('entidad', $entidad))
            ->when($filtros['desde'] ?? null, fn (Builder $consulta, string $desde) => $consulta->where('fecha', '>=', CarbonImmutable::parse($desde)->startOfDay()))
            ->when($filtros['hasta'] ?? null, fn (Builder $consulta, string $hasta) => $consulta->where('fecha', '<=', CarbonImmutable::parse($hasta)->endOfDay()))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(self::REGISTROS_POR_PAGINA)
            ->withQueryString();
    }

    /**
     * Tipos de registro que aparecen en la bitácora, para el filtro.
     *
     * @return list<string>
     */
    public function entidadesRegistradas(): array
    {
        // Con un campo, distinct() de MongoDB devuelve los valores, no documentos.
        /** @var array<int, mixed> $valores */
        $valores = RegistroAuditoria::query()->toBase()->distinct('entidad')->get()->all();

        $entidades = array_values(array_filter($valores, is_string(...)));
        sort($entidades);

        return $entidades;
    }

    private function usuarioConSesion(): ?Usuario
    {
        $usuario = $this->autenticacion->guard()->user();

        return $usuario instanceof Usuario ? $usuario : null;
    }

    /**
     * @param  array<string, mixed>|null  $valores
     * @return array<string, mixed>|null
     */
    private function sinCamposProhibidos(?array $valores): ?array
    {
        if ($valores === null) {
            return null;
        }

        return array_diff_key($valores, array_flip(self::CAMPOS_PROHIBIDOS));
    }
}
